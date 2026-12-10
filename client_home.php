<?php
// Household home page: next pickup and a list of the client's requests.
$needRole = "client";
$pageTitle = "Home";
include "header.php";

// Next pickup from the plan (e.g. every Mon and Thu)...
$plan = activePlan($db, $userId);
$next = null;
if ($plan) {
    $date = nextPlanPickup($plan["pickup_days"], $plan["pickup_weeks"], $plan["start_date"]);
    if ($date) $next = ["date" => $date, "company" => $plan["company_name"]];
}

// ...or from an extra pickup the client ordered. The earlier one wins.
$extra = fetchAll($db, "SELECT r.pickup_date, c.company_name
    FROM pickup_requests r JOIN collection_companies c ON c.company_id = r.company_id
    WHERE r.user_id = ? AND r.pickup_date >= CURDATE() AND r.status IN ('pending', 'accepted')
    ORDER BY r.pickup_date LIMIT 1", "i", $userId);
if ($extra && (!$next || $extra[0]["pickup_date"] < $next["date"])) {
    $next = ["date" => $extra[0]["pickup_date"], "company" => $extra[0]["company_name"]];
}

$requests = fetchAll($db, "SELECT r.request_id, r.pickup_date, r.status, w.waste_name, comp.company_name,
        p.amount, p.status AS payment_status
    FROM pickup_requests r
    JOIN types_of_waste w ON w.waste_type_id = r.waste_type_id
    JOIN collection_companies comp ON comp.company_id = r.company_id
    LEFT JOIN payments p ON p.request_id = r.request_id
    WHERE r.user_id = ? ORDER BY r.pickup_date DESC", "i", $userId);
?>
        <h1>Welcome back, <?= e($_SESSION["name"]) ?>!</h1>

        <?php if (isset($_GET["ordered"])) { ?>
        <p class="form-message good">Payment confirmed. Your pickup has been requested.</p>
        <?php } ?>

        <section class="panel">
            <h2>Next pick up is</h2>
            <?php if ($next) { ?>
            <p><?= date("l, jS F Y", strtotime($next["date"])) ?><br>By: <?= e($next["company"]) ?></p>
            <?php } else { ?>
            <p>Nothing scheduled yet. Choose a plan or order a pickup.</p>
            <?php } ?>
            <a class="button" href="scheduled.php">Schedule an additional pick up</a>
        </section>

        <h2>Your pickup requests</h2>
        <?php if (count($requests) == 0) { ?>
            <p>No requests yet.</p>
        <?php } else { ?>
        <div class="table-scroll">
        <table>
            <tr><th>#</th><th>Company</th><th>Waste</th><th>Date</th><th>Status</th><th>Payment</th></tr>
            <?php foreach ($requests as $r) { ?>
            <tr>
                <td><?= $r["request_id"] ?></td>
                <td><?= e($r["company_name"]) ?></td>
                <td><?= e($r["waste_name"]) ?></td>
                <td><?= e($r["pickup_date"]) ?></td>
                <td><?= e($r["status"]) ?></td>
                <td><?= $r["amount"] === null ? "-" : "GH₵ " . e($r["amount"]) . " (" . e($r["payment_status"]) . ")" ?></td>
            </tr>
            <?php } ?>
        </table>
        </div>
        <?php } ?>
<?php include "footer.php"; ?>
