<?php
// Where login sends everyone. Clients and collectors are passed on to their own home page.
// Admins stay here and can see a summary of the whole site.
include_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
if ($_SESSION["role"] === "client") {
    header("Location: client_home.php");
    exit;
}
if ($_SESSION["role"] === "collector") {
    header("Location: collector_home.php");
    exit;
}

$needRole = "admin";
$pageTitle = "Dashboard";
include "header.php";

// ---------- "Remove" and "Restore" buttons ----------
// Removing switches the account off instead of deleting it (see removeUser in db.php),
// so the receipts and the report keep every old pickup and payment.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $targetId = (int)($_POST["user_id"] ?? 0);
    $action = $_POST["action"] ?? "";

    // Only clients and collectors can be removed or restored, never an admin
    $target = fetchAll($db, "SELECT user_id, is_active FROM users WHERE user_id = ? AND role != 'admin'", "i", $targetId);
    if (!$target) {
        header("Location: dashboard.php");
        exit;
    }

    if ($action === "remove" && $target[0]["is_active"]) {
        // The plans, pickups and refunds change together: if one fails, nothing changes
        $db->begin_transaction();
        removeUser($db, $targetId);
        $db->commit();
        header("Location: dashboard.php?removed=1");
        exit;
    }
    if ($action === "restore") {
        // The account can log in again. A company's old plans stay hidden: it adds them again itself.
        run($db, "UPDATE users SET is_active = 1 WHERE user_id = ?", "i", $targetId);
        header("Location: dashboard.php?restored=1");
        exit;
    }
    header("Location: dashboard.php");
    exit;
}

// ---------- Numbers for the "User statistics" boxes ----------
// Removed accounts are not counted
$totalClients   = fetchAll($db, "SELECT COUNT(*) AS n FROM users WHERE role = 'client' AND is_active = 1")[0]["n"];
$totalCompanies = fetchAll($db, "SELECT COUNT(*) AS n FROM users WHERE role = 'collector' AND is_active = 1")[0]["n"];
$activeUsers    = fetchAll($db, "SELECT COUNT(DISTINCT user_id) AS n FROM subscriptions WHERE status = 'active' AND start_date <= CURDATE()")[0]["n"];
$pendingCount   = fetchAll($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'pending'")[0]["n"];
$completedCount = fetchAll($db, "SELECT COUNT(*) AS n FROM pickup_requests WHERE status = 'completed'")[0]["n"];
// Extra pickups ordered since the 1st of this month
$extraThisMonth = fetchAll($db, "SELECT COUNT(*) AS n FROM pickup_requests
    WHERE request_type = 'immediate' AND date_requested >= ?", "s", date("Y-m-01"))[0]["n"];
// SUM() gives null when there are no rows, so "?? 0" turns that into 0
$moneyPaid      = fetchAll($db, "SELECT SUM(amount) AS n FROM payments WHERE status = 'paid'")[0]["n"] ?? 0;
$areas          = coveredAreas($db);
$popular        = popularCity($db);

// ---------- Companies, with how many requests each one has (removed ones are left out) ----------
$companies = fetchAll($db, "SELECT c.company_name, c.email, c.contact_phone, c.areas,
        COUNT(r.request_id) AS total_requests
    FROM collection_companies c
    JOIN users u ON u.user_id = c.user_id
    LEFT JOIN pickup_requests r ON r.company_id = c.company_id
    WHERE u.is_active = 1
    GROUP BY c.company_id
    ORDER BY c.company_name");

// ---------- Plans, with how many people are on each one ----------
$plans = fetchAll($db, "SELECT p.plan_name, p.price, p.pickup_days, c.company_name,
        COUNT(s.subscription_id) AS subscribers
    FROM collection_plans p
    JOIN collection_companies c ON c.company_id = p.company_id
    LEFT JOIN subscriptions s ON s.plan_id = p.plan_id AND s.status = 'active'
    WHERE p.is_active = 1
    GROUP BY p.plan_id
    ORDER BY c.company_name");

// ---------- Every user account ----------
$users = fetchAll($db, "SELECT user_id, full_name, email, phone, role, is_active FROM users ORDER BY role, full_name");
?>
        <h1 class="center">Hello Admin!</h1>
        <p class="intro center">Welcome, <?= e($_SESSION["name"]) ?>. Here is what is happening on Nyansapo.</p>

        <?php if (isset($_GET["removed"])) { ?>
        <p class="form-message good">The user has been removed. Their old pickups and payments are kept, and anything they had paid for ahead was refunded.</p>
        <?php } ?>
        <?php if (isset($_GET["restored"])) { ?>
        <p class="form-message good">The user has been restored and can log in again.</p>
        <?php } ?>
        <?php if (isset($_GET["added"])) { ?>
        <p class="form-message good">The company has been added. It can now log in.</p>
        <?php } ?>

        <!-- User statistics -->
        <section class="panel">
            <h2>User statistics</h2>
            <div class="stat-grid">
                <div class="stat"><span class="stat-number"><?= $totalClients ?></span> Households signed up</div>
                <div class="stat"><span class="stat-number"><?= $totalCompanies ?></span> Collectors</div>
                <div class="stat"><span class="stat-number"><?= count($areas) ?></span> Locations covered</div>
                <div class="stat"><span class="stat-number"><?= $activeUsers ?></span> Active users (on a plan)</div>
                <div class="stat"><span class="stat-number"><?= $extraThisMonth ?></span> Additional pickups this month</div>
                <div class="stat"><span class="stat-number"><?= e($popular) ?></span> Most popular location</div>
                <div class="stat"><span class="stat-number"><?= $pendingCount ?></span> Pending pickups</div>
                <div class="stat"><span class="stat-number"><?= $completedCount ?></span> Completed pickups</div>
                <div class="stat"><span class="stat-number">GH₵ <?= number_format($moneyPaid, 2) ?></span> Money paid</div>
            </div>
            <p class="center"><a class="button button-light" href="admin_report.php">View full statistics</a></p>
        </section>

        <!-- Manage other factors -->
        <section class="panel manage-box">
            <h2 class="center">Manage other factors</h2>
            <div class="manage-grid">
                <div>
                    <h3>Collector pick up schedule</h3>
                    <a class="button button-light" href="admin_pickups.php">View scheduled pick ups</a>
                </div>
                <div>
                    <h3>Finances</h3>
                    <a class="button button-light" href="admin_receipts.php">View order receipts</a>
                </div>
                <div>
                    <h3>Companies</h3>
                    <a class="button button-light" href="add_company.php">Add a company</a>
                </div>
            </div>
        </section>

        <!-- Companies -->
        <h2 class="spaced">Collection companies</h2>
        <p><a class="button button-small" href="add_company.php">+ Add a company</a></p>
        <div class="table-scroll">
        <table>
            <tr><th>Company</th><th>Email</th><th>Phone</th><th>Areas</th><th>Requests</th></tr>
            <?php foreach ($companies as $c) { ?>
            <tr>
                <td><?= e($c["company_name"]) ?></td>
                <td><?= e($c["email"]) ?></td>
                <td><?= e($c["contact_phone"]) ?></td>
                <td><?= e($c["areas"]) ?></td>
                <td><?= $c["total_requests"] ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>

        <!-- Plans -->
        <h2 class="spaced">Plans</h2>
        <div class="table-scroll">
        <table>
            <tr><th>Plan</th><th>Company</th><th>Pickup days</th><th>Price</th><th>Subscribers</th></tr>
            <?php foreach ($plans as $p) { ?>
            <tr>
                <td><?= e($p["plan_name"]) ?></td>
                <td><?= e($p["company_name"]) ?></td>
                <td><?= e($p["pickup_days"]) ?></td>
                <td>GH₵ <?= e($p["price"]) ?></td>
                <td><?= $p["subscribers"] ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>

        <!-- Users -->
        <h2 class="spaced">All users</h2>
        <div class="table-scroll">
        <table>
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Status</th><th>Action</th></tr>
            <?php foreach ($users as $u) { ?>
            <tr>
                <td><?= e($u["full_name"]) ?></td>
                <td><?= e($u["email"]) ?></td>
                <td><?= e($u["phone"]) ?></td>
                <td><?= e($u["role"]) ?></td>
                <td><?= $u["is_active"] ? "Active" : "Removed" ?></td>
                <td>
                    <?php if ($u["role"] !== "admin" && $u["is_active"]) { ?>
                    <!-- confirm() shows an "Are you sure?" box. Clicking Cancel stops the form. -->
                    <form method="post" class="inline-form"
                        onsubmit="return confirm('Remove this user? They can no longer log in<?= $u["role"] === "collector" ? ", their plans are hidden and their clients\' plans stop with a refund" : " and their plan stops" ?>.');">
                        <?= tokenField() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="user_id" value="<?= $u["user_id"] ?>">
                        <button class="button button-small button-danger" type="submit">Remove</button>
                    </form>
                    <?php } elseif ($u["role"] !== "admin") { ?>
                    <form method="post" class="inline-form">
                        <?= tokenField() ?>
                        <input type="hidden" name="action" value="restore">
                        <input type="hidden" name="user_id" value="<?= $u["user_id"] ?>">
                        <button class="button button-small" type="submit">Restore</button>
                    </form>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>
<?php include "footer.php"; ?>
