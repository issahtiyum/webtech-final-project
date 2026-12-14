<?php
// The Accept, Reject and Mark completed buttons on the collector pages all send their form here.
// It changes the status of one request, then goes back to the page the button was on.
include_once "db.php";

if (!isset($_SESSION["user_id"]) || $_SESSION["role"] !== "collector") {
    header("Location: login.html");
    exit;
}
checkToken();

$companyId = companyOf($db, $_SESSION["user_id"]);
$requestId = (int)($_POST["request_id"] ?? 0);
$action = $_POST["action"] ?? "";

// Both changes below happen together or not at all
$db->begin_transaction();

if ($action === "accept") {
    run($db, "UPDATE pickup_requests SET status = 'accepted' WHERE request_id = ? AND company_id = ? AND status = 'pending'",
        "ii", $requestId, $companyId);
} elseif ($action === "reject") {
    $result = run($db, "UPDATE pickup_requests SET status = 'rejected' WHERE request_id = ? AND company_id = ? AND status = 'pending'",
        "ii", $requestId, $companyId);
    // The client paid for this pickup, so the money goes back to them
    if ($result->affected_rows == 1) {
        run($db, "UPDATE payments SET status = 'refunded' WHERE request_id = ?", "i", $requestId);
    }
} elseif ($action === "complete") {
    // A pickup can only be completed on its day or after it, not before
    run($db, "UPDATE pickup_requests SET status = 'completed'
        WHERE request_id = ? AND company_id = ? AND status = 'accepted' AND pickup_date <= CURDATE()",
        "ii", $requestId, $companyId);
}

$db->commit();

// Only send people back to one of our own pages
$back = $_POST["back"] ?? "";
$allowed = ["collector_home.php", "collector_schedule.php", "collector_pending.php"];
if (!in_array($back, $allowed)) $back = "collector_home.php";
header("Location: " . $back);
