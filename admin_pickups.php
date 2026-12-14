<?php
// Admin page: every pickup request, filtered by date, location and collector.
// Focus: make sure every order that is placed gets completed.
$needRole = "admin";
$pageTitle = "Scheduled pick ups";
include "header.php";

// What the admin picked in the filter boxes ("" means "all")
$date = $_GET["date"] ?? "";
if ($date != "" && !validDate($date)) $date = ""; // ignore anything that is not a real date
$city = $_GET["city"] ?? "";
$companyId = (int)($_GET["company_id"] ?? 0);

// Build the query step by step. Each filter adds one "AND ..." and one value.
$sql = "SELECT r.request_id, r.pickup_date, r.status, r.request_type, w.waste_name,
        l.street, l.city, u.full_name AS client, c.company_name,
        p.amount, p.status AS payment_status
    FROM pickup_requests r
    JOIN types_of_waste w ON w.waste_type_id = r.waste_type_id
    JOIN location_address l ON l.address_id = r.address_id
    JOIN users u ON u.user_id = r.user_id
    JOIN collection_companies c ON c.company_id = r.company_id
    LEFT JOIN payments p ON p.request_id = r.request_id
    WHERE 1 = 1";
$types = "";
$values = [];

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
if ($companyId != 0) {
    $sql .= " AND r.company_id = ?";
    $types .= "i";
    $values[] = $companyId;
}
$sql .= " ORDER BY r.pickup_date DESC";
$pickups = fetchAll($db, $sql, $types, ...$values);

// Choices for the filter boxes
$cities = fetchAll($db, "SELECT DISTINCT city FROM location_address ORDER BY city");
$companies = fetchAll($db, "SELECT company_id, company_name FROM collection_companies ORDER BY company_name");
?>
        <h1 class="center">Scheduled pick ups</h1>
        <p class="intro center">Select a date, location or collector to see their pickups. Leave them empty to see everything.</p>

        <form method="get" class="filter-row">
            <input type="date" name="date" value="<?= e($date) ?>" aria-label="Select date">
            <select name="city" aria-label="Select location">
                <option value="">All locations</option>
                <?php foreach ($cities as $c) { ?>
                <option<?= $c["city"] === $city ? " selected" : "" ?>><?= e($c["city"]) ?></option>
                <?php } ?>
            </select>
            <select name="company_id" aria-label="Select collector">
                <option value="0">All collectors</option>
                <?php foreach ($companies as $c) { ?>
                <option value="<?= $c["company_id"] ?>"<?= $c["company_id"] == $companyId ? " selected" : "" ?>><?= e($c["company_name"]) ?></option>
                <?php } ?>
            </select>
            <button class="button button-small" type="submit">Show</button>
            <a class="text-link" href="admin_pickups.php">Clear</a>
        </form>

        <section class="panel">
            <h2>Scheduled pick ups (<?= count($pickups) ?>)</h2>
            <?php if (count($pickups) == 0) { ?>
            <p>No pickups found.</p>
            <?php } ?>
            <?php foreach ($pickups as $p) { ?>
            <div class="order-card">
                <div>
                    <strong>Order ID: <?= $p["request_id"] ?></strong><br>
                    Collector: <?= e($p["company_name"]) ?><br>
                    Client: <?= e($p["client"]) ?><br>
                    Street: <?= e($p["street"]) ?>, Town/City: <?= e($p["city"]) ?><br>
                    Date: <?= date("l, jS F Y", strtotime($p["pickup_date"])) ?><br>
                    Order type: <?= orderType($p["request_type"]) ?> · <?= e($p["waste_name"]) ?><br>
                    Status: <span class="badge <?= $p["status"] ?>"><?= e(ucfirst($p["status"])) ?></span>
                </div>
                <div class="right">
                    <?php if ($p["amount"] === null) { ?>
                    <?= feeText($p) ?>
                    <?php } else { ?>
                    Payment status: <span class="badge <?= $p["payment_status"] ?>"><?= e(ucfirst($p["payment_status"])) ?></span><br>
                    Total cost: <strong>GH₵ <?= e($p["amount"]) ?></strong>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </section>
<?php include "footer.php"; ?>
