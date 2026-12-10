<?php
// Collector page: every request still waiting for Accept or Reject.
$needRole = "collector";
$pageTitle = "Pending pickups";
include "header.php";

$company = fetchAll($db, "SELECT company_id FROM collection_companies WHERE user_id = ?", "i", $userId)[0];

$pending = fetchAll($db, "SELECT r.request_id, r.pickup_date, w.waste_name, l.street, l.city, l.address,
        u.full_name AS client, u.phone, p.amount
    FROM pickup_requests r
    JOIN types_of_waste w ON w.waste_type_id = r.waste_type_id
    JOIN location_address l ON l.address_id = r.address_id
    JOIN users u ON u.user_id = r.user_id
    LEFT JOIN payments p ON p.request_id = r.request_id
    WHERE r.company_id = ? AND r.status = 'pending'
    ORDER BY r.pickup_date", "i", $company["company_id"]);
?>
        <h1 class="center">Pending pickups</h1>
        <p class="intro center">Accept the pickups you can do. Rejected ones are taken off your list.</p>

        <div class="narrow">
            <?php if (count($pending) == 0) { ?>
            <p class="center">No requests are waiting right now.</p>
            <?php } ?>

            <?php foreach ($pending as $p) { ?>
            <div class="panel order-card">
                <div>
                    Street: <?= e($p["street"]) ?><br>
                    Town/City: <?= e($p["city"]) ?><br>
                    Date: <?= date("l, jS F Y", strtotime($p["pickup_date"])) ?><br>
                    Waste: <?= e($p["waste_name"]) ?><br>
                    Client: <?= e($p["client"]) ?> (<?= e($p["phone"]) ?>)<br>
                    Fee: GH₵ <?= $p["amount"] === null ? "-" : e($p["amount"]) ?>
                </div>
                <form method="post" action="collector_action.php" class="answer-buttons">
                    <input type="hidden" name="request_id" value="<?= $p["request_id"] ?>">
                    <input type="hidden" name="back" value="collector_pending.php">
                    <button class="button button-small button-accept" name="action" value="accept">Accept</button>
                    <button class="button button-small button-reject" name="action" value="reject">Reject</button>
                </form>
            </div>
            <?php } ?>
        </div>
<?php include "footer.php"; ?>
