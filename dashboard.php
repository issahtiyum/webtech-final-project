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

// ---------- "Remove" button ----------
// A user is linked to other tables (addresses, requests, plans...), and MySQL will not
// delete the user while those rows still point at them. So we delete those rows first.
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $removeId = (int)($_POST["user_id"] ?? 0);

    // Only clients and collectors can be removed, never an admin
    $target = fetchAll($db, "SELECT user_id FROM users WHERE user_id = ? AND role != 'admin'", "i", $removeId);
    if (!$target) {
        header("Location: dashboard.php");
        exit;
    }

    // If the user is a collector, find their company (clients have none)
    $company = fetchAll($db, "SELECT company_id FROM collection_companies WHERE user_id = ?", "i", $removeId);

    // All the deletes below happen together: if one fails, nothing is deleted
    $db->begin_transaction();
    if ($company) {
        $companyId = $company[0]["company_id"];
        // Payments and requests made to this company
        run($db, "DELETE FROM payments WHERE request_id IN
            (SELECT request_id FROM pickup_requests WHERE company_id = ?)", "i", $companyId);
        run($db, "DELETE FROM pickup_requests WHERE company_id = ?", "i", $companyId);
        // Clients subscribed to this company's plans, then the plans and the company
        run($db, "DELETE FROM payments WHERE subscription_id IN (SELECT subscription_id FROM subscriptions WHERE plan_id IN
            (SELECT plan_id FROM collection_plans WHERE company_id = ?))", "i", $companyId);
        run($db, "DELETE FROM subscriptions WHERE plan_id IN
            (SELECT plan_id FROM collection_plans WHERE company_id = ?)", "i", $companyId);
        run($db, "DELETE FROM collection_plans WHERE company_id = ?", "i", $companyId);
        run($db, "DELETE FROM collection_companies WHERE company_id = ?", "i", $companyId);
    }

    // Things the user made themselves (for clients)
    run($db, "DELETE FROM payments WHERE request_id IN
        (SELECT request_id FROM pickup_requests WHERE user_id = ?)", "i", $removeId);
    run($db, "DELETE FROM pickup_requests WHERE user_id = ?", "i", $removeId);
    run($db, "DELETE FROM payments WHERE subscription_id IN
        (SELECT subscription_id FROM subscriptions WHERE user_id = ?)", "i", $removeId);
    run($db, "DELETE FROM subscriptions WHERE user_id = ?", "i", $removeId);
    run($db, "DELETE FROM location_address WHERE user_id = ?", "i", $removeId);

    // Finally the user
    run($db, "DELETE FROM users WHERE user_id = ?", "i", $removeId);
    $db->commit();

    header("Location: dashboard.php?removed=1");
    exit;
}

// ---------- Numbers for the "User statistics" boxes ----------
$totalClients   = fetchAll($db, "SELECT COUNT(*) AS n FROM users WHERE role = 'client'")[0]["n"];
$totalCompanies = fetchAll($db, "SELECT COUNT(*) AS n FROM collection_companies")[0]["n"];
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

// ---------- Companies, with how many requests each one has ----------
$companies = fetchAll($db, "SELECT c.company_name, c.email, c.contact_phone, c.areas,
        COUNT(r.request_id) AS total_requests
    FROM collection_companies c
    LEFT JOIN pickup_requests r ON r.company_id = c.company_id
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
$users = fetchAll($db, "SELECT user_id, full_name, email, phone, role FROM users ORDER BY role, full_name");
?>
        <h1 class="center">Hello Admin!</h1>
        <p class="intro center">Welcome, <?= e($_SESSION["name"]) ?>. Here is what is happening on Nyansapo.</p>

        <?php if (isset($_GET["removed"])) { ?>
        <p class="form-message good">The user has been removed.</p>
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
            <tr><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Action</th></tr>
            <?php foreach ($users as $u) { ?>
            <tr>
                <td><?= e($u["full_name"]) ?></td>
                <td><?= e($u["email"]) ?></td>
                <td><?= e($u["phone"]) ?></td>
                <td><?= e($u["role"]) ?></td>
                <td>
                    <?php if ($u["role"] !== "admin") { ?>
                    <!-- confirm() shows an "Are you sure?" box. Clicking Cancel stops the form. -->
                    <form method="post" class="inline-form"
                        onsubmit="return confirm('Remove this user? This also deletes their requests<?= $u["role"] === "collector" ? ", company and plans" : "" ?>.');">
                        <?= tokenField() ?>
                        <input type="hidden" name="user_id" value="<?= $u["user_id"] ?>">
                        <button class="button button-small button-danger" type="submit">Remove</button>
                    </form>
                    <?php } ?>
                </td>
            </tr>
            <?php } ?>
        </table>
        </div>
<?php include "footer.php"; ?>
