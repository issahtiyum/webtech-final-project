<?php
// Tells the JavaScript whether someone is logged in (used by session.js).
include_once "db.php";
header("Content-Type: application/json");
echo json_encode(["loggedIn" => isset($_SESSION["user_id"])]);
