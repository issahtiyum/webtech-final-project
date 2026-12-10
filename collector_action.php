<?php
// The Accept, Reject and Mark completed buttons on the collector pages all send their form here.
// It changes the status of one request, then goes back to the page the button was on.
include_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "collector") {
    header("Location: login.html");
    exit;
}

$company = fetchAll($db, "SELECT company_id FROM collection_companies WHERE user_id = ?", "i", $_SESSION["user_id"])[0];
$requestId = (int)($_POST["request_id"] ?? 0);
$action = $_POST["action"] ?? "";

// Which status each button gives, and which status the request must have before.
// "AND company_id = ?" means a company can only change its own requests.
if ($action === "accept") {
    run($db, "UPDATE pickup_requests SET status = 'accepted' WHERE request_id = ? AND company_id = ? AND status = 'pending'",
        "ii", $requestId, $company["company_id"]);
} elseif ($action === "reject") {
    run($db, "UPDATE pickup_requests SET status = 'rejected' WHERE request_id = ? AND company_id = ? AND status = 'pending'",
        "ii", $requestId, $company["company_id"]);
} elseif ($action === "complete") {
    run($db, "UPDATE pickup_requests SET status = 'completed' WHERE request_id = ? AND company_id = ? AND status = 'accepted'",
        "ii", $requestId, $company["company_id"]);
}

// Only send people back to one of our own pages
$back = $_POST["back"] ?? "";
$allowed = ["collector_home.php", "collector_schedule.php", "collector_pending.php"];
if (!in_array($back, $allowed)) $back = "collector_home.php";
header("Location: " . $back);
