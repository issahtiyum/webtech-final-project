<?php
// Admin page: payment receipts with the money split between the company and Nyansapo.
$needRole = "admin";
$pageTitle = "Order receipts";
include "header.php";

// What the admin picked in the filter boxes ("" or 0 means "all")
$date = $_GET["date"] ?? "";
if ($date != "" && !validDate($date)) $date = ""; // ignore anything that is not a real date
$city = $_GET["city"] ?? "";
$clientId = (int)($_GET["client_id"] ?? 0);
$companyId = (int)($_GET["company_id"] ?? 0);

// Build the query step by step. Each filter adds one "AND ..." and one value.
// A payment is either for an extra pickup (request) or for a plan (subscription).
// LEFT JOIN keeps the payment even when one of the two is empty,
// and COALESCE(a, b) uses "a", or "b" when "a" is empty.
$sql = "SELECT p.payment_id, p.amount, p.status AS payment_status, p.payment_method, p.transaction_ref, p.payment_date,
        r.request_id, pl.plan_name, l.city, u.full_name AS client, u.email, c.company_name
    FROM payments p
    LEFT JOIN pickup_requests r ON r.request_id = p.request_id
    LEFT JOIN subscriptions s ON s.subscription_id = p.subscription_id
    LEFT JOIN collection_plans pl ON pl.plan_id = s.plan_id
    LEFT JOIN location_address l ON l.address_id = COALESCE(r.address_id, s.address_id)
    JOIN users u ON u.user_id = COALESCE(r.user_id, s.user_id)
    JOIN collection_companies c ON c.company_id = COALESCE(r.company_id, pl.company_id)
    WHERE 1 = 1";
$types = "";
$values = [];

if ($date != "") {
    $sql .= " AND DATE(p.payment_date) = ?";
    $types .= "s";
    $values[] = $date;
}
if ($city != "") {
    $sql .= " AND l.city = ?";
    $types .= "s";
    $values[] = $city;
}
if ($clientId != 0) {
    $sql .= " AND u.user_id = ?";
    $types .= "i";
    $values[] = $clientId;
}
if ($companyId != 0) {
    $sql .= " AND c.company_id = ?";
    $types .= "i";
    $values[] = $companyId;
}
$sql .= " ORDER BY p.payment_date DESC";
$receipts = fetchAll($db, $sql, $types, ...$values);

// Choices for the filter boxes
$cities = fetchAll($db, "SELECT DISTINCT city FROM location_address ORDER BY city");
$clients = fetchAll($db, "SELECT user_id, full_name FROM users WHERE role = 'client' ORDER BY full_name");
$companies = fetchAll($db, "SELECT company_id, company_name FROM collection_companies ORDER BY company_name");

// Totals for the receipts on screen. Refunded money went back to the client, so it is not counted.
$total = 0;
$refunded = 0;
foreach ($receipts as $r) {
    if ($r["payment_status"] === "paid") $total += $r["amount"];
    if ($r["payment_status"] === "refunded") $refunded += $r["amount"];
}
?>
        <h1 class="center">Order receipts</h1>
        <p class="intro center">Select a date, location, customer or collector to view their receipts.</p>

        <form method="get" class="filter-row">
            <input type="date" name="date" value="<?= e($date) ?>" aria-label="Select date">
            <select name="city" aria-label="Select location">
                <option value="">All locations</option>
                <?php foreach ($cities as $c) { ?>
                <option<?= $c["city"] === $city ? " selected" : "" ?>><?= e($c["city"]) ?></option>
                <?php } ?>
            </select>
            <select name="client_id" aria-label="Select customer">
                <option value="0">All customers</option>
                <?php foreach ($clients as $c) { ?>
                <option value="<?= $c["user_id"] ?>"<?= $c["user_id"] == $clientId ? " selected" : "" ?>><?= e($c["full_name"]) ?></option>
                <?php } ?>
            </select>
            <select name="company_id" aria-label="Select collector">
                <option value="0">All collectors</option>
                <?php foreach ($companies as $c) { ?>
                <option value="<?= $c["company_id"] ?>"<?= $c["company_id"] == $companyId ? " selected" : "" ?>><?= e($c["company_name"]) ?></option>
                <?php } ?>
            </select>
            <button class="button button-small" type="submit">Show</button>
            <a class="text-link" href="admin_receipts.php">Clear</a>
        </form>

        <section class="panel">
            <h2>Payment receipts (<?= count($receipts) ?>)</h2>
            <p>Total: <strong>GH₵ <?= number_format($total, 2) ?></strong> ·
               Collectors earn GH₵ <?= number_format($total * (1 - $nyansapoShare), 2) ?> ·
               Nyansapo earns GH₵ <?= number_format($total * $nyansapoShare, 2) ?> (<?= $nyansapoShare * 100 ?>%)<br>
               Refunded to clients: GH₵ <?= number_format($refunded, 2) ?> (not counted above)</p>

            <?php if (count($receipts) == 0) { ?>
            <p>No receipts found.</p>
            <?php } ?>
            <?php foreach ($receipts as $r) { ?>
            <div class="order-card">
                <div>
                    <?php if ($r["request_id"]) { ?>
                    <strong>Order ID: <?= $r["request_id"] ?></strong> (extra pickup)<br>
                    <?php } else { ?>
                    <strong>Plan payment: <?= e($r["plan_name"]) ?></strong><br>
                    <?php } ?>
                    Customer: <?= e($r["client"]) ?><br>
                    Email: <?= e($r["email"]) ?><br>
                    Collector: <?= e($r["company_name"]) ?><br>
                    Location: <?= $r["city"] ? e($r["city"]) : "-" ?><br>
                    Date: <?= $r["payment_date"] ? date("d/m/Y", strtotime($r["payment_date"])) : "-" ?><br>
                    Reference: <?= e($r["transaction_ref"]) ?> (<?= e($r["payment_method"]) ?>)
                </div>
                <div class="right">
                    Payment status: <span class="badge <?= $r["payment_status"] ?>"><?= e(ucfirst($r["payment_status"])) ?></span><br>
                    <strong>Cost breakdown</strong><br>
                    Customer fee: GH₵ <?= number_format($r["amount"], 2) ?><br>
                    <?php if ($r["payment_status"] === "paid") { ?>
                    Collector earning: GH₵ <?= number_format($r["amount"] * (1 - $nyansapoShare), 2) ?><br>
                    Nyansapo earning: GH₵ <?= number_format($r["amount"] * $nyansapoShare, 2) ?>
                    <?php } else { ?>
                    No earnings: the money was <?= $r["payment_status"] === "refunded" ? "given back to the client" : "not paid yet" ?>
                    <?php } ?>
                </div>
            </div>
            <?php } ?>
        </section>
<?php include "footer.php"; ?>
