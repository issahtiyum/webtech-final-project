<?php
// Used by the "Check area" form. Sends back JSON.
// A plan is shown when its company works in that area (collection_companies.areas).
include_once "db.php";
header("Content-Type: application/json");

$area = trim($_GET["area"] ?? "");
$plans = [];

if ($area != "") {
    $plans = fetchAll($db, "SELECT p.plan_id, p.plan_name, p.price, p.pickup_days, c.company_name
        FROM collection_plans p
        JOIN collection_companies c ON c.company_id = p.company_id
        WHERE c.areas LIKE ?", "s", "%" . $area . "%");
}

echo json_encode(["plans" => $plans]);
