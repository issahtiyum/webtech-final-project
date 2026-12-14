<?php
// Collector page: accepted and completed pickups, filtered by date and location.
$needRole = "collector";
$pageTitle = "Scheduled pickup";
include "header.php";

// $companyId (this collector's company) comes from header.php

// What the collector picked in the filter boxes ("" means "all")
$date = $_GET["date"] ?? "";
if ($date != "" && !validDate($date)) $date = ""; // ignore anything that is not a real date
$city = $_GET["city"] ?? "";

// Build the query step by step. Each filter adds one "AND ..." and one value.
$sql = "SELECT r.request_id, r.pickup_date, r.status, r.request_type, w.waste_name, l.address, l.city,
        u.full_name AS client, u.phone, p.amount
    FROM pickup_requests r
    JOIN types_of_waste w ON w.waste_type_id = r.waste_type_id
    JOIN location_address l ON l.address_id = r.address_id
    JOIN users u ON u.user_id = r.user_id
    LEFT JOIN payments p ON p.request_id = r.request_id
    WHERE r.company_id = ? AND r.status IN ('accepted', 'completed')";
$types = "i";
$values = [$companyId];

if ($date != "") {
    $sql .= " AND r.pickup_date = ?";
    $types .= "s";
    $values[] = $date;
}
if ($city != "") {
    $sql .= " AND l.city = ?";
    $types .= "s";
    $values[] = $city;
}
$sql .= " ORDER BY r.pickup_date";
$pickups = fetchAll($db, $sql, $types, ...$values);

// Towns this company has pickups in, for the location box
$cities = fetchAll($db, "SELECT DISTINCT l.city FROM pickup_requests r
    JOIN location_address l ON l.address_id = r.address_id
    WHERE r.company_id = ? ORDER BY l.city", "i", $companyId);
?>
        <h1 class="center">Scheduled pick up</h1>
        <p class="intro center">Select a date and location, or all locations, to view your pickups for that day.</p>

        <form method="get" class="filter-row">
            <input type="date" name="date" value="<?= e($date) ?>" aria-label="Select date">
            <select name="city" aria-label="Select location">
                <option value="">All locations</option>
                <?php foreach ($cities as $c) { ?>
                <option<?= $c["city"] === $city ? " selected" : "" ?>><?= e($c["city"]) ?></option>
                <?php } ?>
            </select>
            <button class="button button-small" type="submit">Show</button>
            <a class="text-link" href="collector_schedule.php">Clear</a>
        </form>

        <section class="panel">
            <h2>Scheduled pick ups</h2>
            <?php if (count($pickups) == 0) { ?>
            <p>No pickups found.</p>
            <?php } ?>
            <?php foreach ($pickups as $p) { ?>
            <div class="order-card">
                <div>
                    <strong>Location</strong><br>
                    <?= e($p["address"]) ?><br>
                    <?= date("l, jS F Y", strtotime($p["pickup_date"])) ?> · <?= e($p["waste_name"]) ?> · <?= orderType($p["request_type"]) ?><br>
                    Client: <?= e($p["client"]) ?> (<?= e($p["phone"]) ?>)<br>
                    Status: <span class="badge <?= $p["status"] ?>"><?= $p["status"] === "completed" ? "Completed" : "Incomplete" ?></span>
                </div>
                <div class="right">
                    <strong><?= feeText($p) ?></strong>
                    <?php if ($p["status"] === "accepted" && $p["pickup_date"] <= date("Y-m-d")) { ?>
                    <form method="post" action="collector_action.php">
                        <?= tokenField() ?>
                        <input type="hidden" name="request_id" value="<?= $p["request_id"] ?>">
                        <input type="hidden" name="back" value="collector_schedule.php">
                        <button class="button button-small" name="action" value="complete">Mark completed</button>
                    </form>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </section>
<?php include "footer.php"; ?>
