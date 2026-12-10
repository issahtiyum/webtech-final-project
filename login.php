<?php
// Checks the email and password against the users table.
include_once "db.php";

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

$stmt = $db->prepare("SELECT user_id, full_name, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

if ($user && password_verify($password, $user["password"])) {
    session_regenerate_id(true);
    $_SESSION["user_id"] = $user["user_id"];
    $_SESSION["name"] = $user["full_name"];
    $_SESSION["role"] = $user["role"];
    header("Location: dashboard.php");
} else {
    header("Location: login.html?error=wrong");
}
