<?php
// Collector (company) home page: today's schedule and the requests waiting for an answer.
// The company decides who collects the waste, so a collector here is the company itself.
$needRole = "collector";
$pageTitle = "Home";
include "header.php";

// $companyId (this collector's company) comes from header.php

// Accepted and completed pickups for today
$today = fetchAll($db, "SELECT r.request_id, r.pickup_date, r.status, r.request_type, l.address, p.amount
    FROM pickup_requests r
    JOIN location_address l ON l.address_id = r.address_id
    LEFT JOIN payments p ON p.request_id = r.request_id
    WHERE r.company_id = ? AND r.pickup_date = CURDATE() AND r.status IN ('accepted', 'completed')
    ORDER BY r.request_id", "i", $companyId);

// Requests still waiting for Accept or Reject (only the first 3 here)
$pending = fetchAll($db, "SELECT r.request_id, r.pickup_date, l.address, p.amount
    FROM pickup_requests r
    JOIN location_address l ON l.address_id = r.address_id
    LEFT JOIN payments p ON p.request_id = r.request_id
    WHERE r.company_id = ? AND r.status = 'pending'
    ORDER BY r.pickup_date LIMIT 3", "i", $companyId);

// The next accepted pickup from today on
$next = fetchAll($db, "SELECT r.pickup_date, w.waste_name, l.address, u.full_name AS client, u.phone
    FROM pickup_requests r
    JOIN types_of_waste w ON w.waste_type_id = r.waste_type_id
    JOIN location_address l ON l.address_id = r.address_id
    JOIN users u ON u.user_id = r.user_id
    WHERE r.company_id = ? AND r.status = 'accepted' AND r.pickup_date >= CURDATE()
    ORDER BY r.pickup_date LIMIT 1", "i", $companyId);
?>
        <h1 class="center">Hello <?= e($_SESSION["name"]) ?>!</h1>

        <p class="intro center">
            <?php if ($next) { $n = $next[0]; ?>
            Next pick up: <strong><?= date("l, jS F Y", strtotime($n["pickup_date"])) ?></strong> ·
            <?= e($n["waste_name"]) ?> at <?= e($n["address"]) ?> · <?= e($n["client"]) ?> (<?= e($n["phone"]) ?>)
            <?php } else { ?>
            No accepted pickups coming up.
            <?php } ?>
        </p>

        <div class="two-col">
            <!-- Left card: today's schedule -->
            <section class="panel">
                <h2>Today's schedule</h2>
                <?php if (count($today) == 0) { ?>
                <p>Nothing to collect today.</p>
                <?php } ?>
                <?php foreach ($today as $t) { ?>
                <div class="order-card">
                    <div>
                        <strong>Location</strong><br>
                        <?= e($t["address"]) ?><br>
                        <?= date("l, jS F Y", strtotime($t["pickup_date"])) ?> · <?= orderType($t["request_type"]) ?><br>
                        Status: <span class="badge <?= $t["status"] ?>"><?= $t["status"] === "completed" ? "Completed" : "Incomplete" ?></span>
                    </div>
                    <?php if ($t["status"] === "accepted") { ?>
                    <form method="post" action="collector_action.php">
                        <?= tokenField() ?>
                        <input type="hidden" name="request_id" value="<?= $t["request_id"] ?>">
                        <input type="hidden" name="back" value="collector_home.php">
                        <button class="button button-small" name="action" value="complete">Mark completed</button>
                    </form>
                    <?php } ?>
                </div>
                <?php } ?>
                <p class="center"><a class="button button-light" href="collector_schedule.php">View later dates</a></p>
            </section>

            <!-- Right card: pending pickups -->
            <section class="panel">
                <h2>Pending pickups</h2>
                <?php if (count($pending) == 0) { ?>
                <p>No new requests.</p>
                <?php } ?>
                <?php foreach ($pending as $p) { ?>
                <div class="order-card">
                    <div>
                        <strong>Location</strong><br>
                        <?= e($p["address"]) ?><br>
                        <?= date("l, jS F Y", strtotime($p["pickup_date"])) ?><br>
                        Fee: GH₵ <?= $p["amount"] === null ? "-" : e($p["amount"]) ?>
                    </div>
                    <form method="post" action="collector_action.php" class="answer-buttons">
                        <?= tokenField() ?>
                        <input type="hidden" name="request_id" value="<?= $p["request_id"] ?>">
                        <input type="hidden" name="back" value="collector_home.php">
                        <button class="button button-small button-accept" name="action" value="accept">Accept</button>
                        <button class="button button-small button-reject" name="action" value="reject">Reject</button>
                    </form>
                </div>
                <?php } ?>
                <p class="center"><a class="button button-light" href="collector_pending.php">View later dates</a></p>
            </section>
        </div>
<?php include "footer.php"; ?>
