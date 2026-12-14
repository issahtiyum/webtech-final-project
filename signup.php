<?php
// Receives the sign up form, saves the user and their address, then logs them in.
include_once "db.php";

function fail($code) {
    header("Location: signup.html?error=" . $code);
    exit;
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") fail("missing");

$first   = trim($_POST["first_name"] ?? "");
$surname = trim($_POST["surname"] ?? "");
$phone   = trim($_POST["phone"] ?? "");
$email   = trim($_POST["email"] ?? "");
$house   = trim($_POST["house_number"] ?? "");
$street  = trim($_POST["street"] ?? "");
$town    = trim($_POST["town"] ?? "");
$region  = trim($_POST["region"] ?? "");
$password = $_POST["password"] ?? "";
$confirm  = $_POST["confirm_password"] ?? "";

// Same checks as auth.js, because the browser checks can be skipped
if ($first == "" || $surname == "" || $house == "" || $street == "" || $town == "" || $region == "") fail("empty");
if (!preg_match("/^0\d{9}$/", $phone)) fail("phone");
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) fail("email");
if (strlen($password) < 8) fail("short");
if ($password !== $confirm) fail("match");

// Is the email already used?
$check = $db->prepare("SELECT user_id FROM users WHERE email = ?");
$check->bind_param("s", $email);
$check->execute();
if ($check->get_result()->num_rows > 0) fail("taken");

// Save the user. Everyone who signs up here is a client.
// The user and the address are saved together: if one fails, neither is kept.
$db->begin_transaction();
$fullName = $first . " " . $surname;
$hash = password_hash($password, PASSWORD_DEFAULT);
$insert = $db->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'client')");
$insert->bind_param("ssss", $fullName, $email, $phone, $hash);
$insert->execute();
$userId = $db->insert_id;

// Save the address. The town is stored as the city and as the area.
$address = $house . " " . $street . ", " . $town . ", " . $region;
$place = $db->prepare("INSERT INTO location_address (user_id, address, area, house_number, street, city, region) VALUES (?, ?, ?, ?, ?, ?, ?)");
$place->bind_param("issssss", $userId, $address, $town, $house, $street, $town, $region);
$place->execute();
$db->commit();

// A new session id after logging in, so an old (maybe stolen) id stops working
session_regenerate_id(true);
$_SESSION["user_id"] = $userId;
$_SESSION["name"] = $fullName;
$_SESSION["role"] = "client";
header("Location: dashboard.php");
