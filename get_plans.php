<?php
// Used by the "Check area" form. Sends back JSON.
// A plan is shown when its company works in that area (collection_companies.areas).
include_once "db.php";
header("Content-Type: application/json");

$area = trim($_GET["area"] ?? "");
$plans = [];

if ($area != "") {
    $rows = fetchAll($db, "SELECT p.plan_id, p.plan_name, p.price, p.pickup_days, c.company_name, c.areas
        FROM collection_plans p
        JOIN collection_companies c ON c.company_id = p.company_id
        WHERE p.is_active = 1
        ORDER BY c.company_name");
    // areas is a list like "Osu, East Legon". The area typed must be one of them
    // (so "Os" or "a" does not match everything).
    foreach ($rows as $row) {
        foreach (explode(",", $row["areas"]) as $covered) {
            if (strcasecmp(trim($covered), $area) == 0) {
                unset($row["areas"]);
                $plans[] = $row;
                break;
            }
        }
    }
}

echo json_encode(["plans" => $plans]);
