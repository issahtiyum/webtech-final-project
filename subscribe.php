<?php
// Used by the home page when a visitor chooses a plan. Sends back JSON.
// It only checks the choice. The plan starts on pay_plan.php, after the client pays.
include_once "db.php";
header("Content-Type: application/json");

function reply($ok, $message, $goTo = "") {
    echo json_encode(["ok" => $ok, "message" => $message, "goTo" => $goTo]);
    exit;
}

if (!isset($_SESSION["user_id"])) reply(false, "Please login or sign up first.");
if ($_SESSION["role"] !== "client") reply(false, "Only client accounts can choose a plan.");

$planId = (int)($_POST["plan_id"] ?? 0);
$startDate = $_POST["start_date"] ?? "";

if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $startDate) || $startDate < date("Y-m-d")) {
    reply(false, "Choose a start date that is today or later.");
}
if (!fetchAll($db, "SELECT plan_id FROM collection_plans WHERE plan_id = ?", "i", $planId)) reply(false, "That plan was not found.");

reply(true, "Taking you to payment...", "pay_plan.php?plan_id=" . $planId . "&start_date=" . $startDate);
