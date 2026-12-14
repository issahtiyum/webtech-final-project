<?php
// Top of every page after login. A page sets $needRole and $pageTitle, then includes this file.
// footer.php closes what this file opens.
include_once "db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.html");
    exit;
}
if ($_SESSION["role"] !== $needRole) {
    header("Location: dashboard.php"); // wrong role: send them to their own page
    exit;
}

$userId = $_SESSION["user_id"];
$role = $_SESSION["role"];

// The admin may have removed this account while it was logged in. Then log it out.
// A collector also needs its company, because every collector page uses $companyId.
$stillHere = fetchAll($db, "SELECT user_id FROM users WHERE user_id = ? AND is_active = 1", "i", $userId);
$companyId = $role === "collector" ? companyOf($db, $userId) : 0;
if (!$stillHere || ($role === "collector" && $companyId == 0)) {
    session_destroy();
    header("Location: login.html");
    exit;
}

// Every form on these pages sends the session's secret code (see tokenField in db.php)
if ($_SERVER["REQUEST_METHOD"] === "POST") checkToken();

$links = [
    "client" => ["client_home.php" => "Home", "profile.php" => "Profile", "scheduled.php" => "Scheduled pickup"],
    "collector" => ["collector_home.php" => "Home", "collector_schedule.php" => "Scheduled pickup",
                    "collector_pending.php" => "Pending pickups", "collector_plans.php" => "Plans",
                    "collector_profile.php" => "Profile"],
    "admin" => ["dashboard.php" => "Home", "admin_pickups.php" => "Scheduled pick ups",
                "admin_receipts.php" => "Order receipts", "admin_report.php" => "Business report",
                "add_company.php" => "Add company", "admin_profile.php" => "Profile"]
];
$current = basename($_SERVER["SCRIPT_NAME"]);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Nyansapo</title>
    <link rel="stylesheet" href="style.css">
    <script src="menu.js" defer></script>
    <?php if (isset($script)) { ?><script src="<?= e($script) ?>" defer></script><?php } ?>
</head>
<body>
    <header class="site-header">
        <div class="wrap header-row">
            <a class="brand" href="index.html">
                <span class="brand-mark" aria-hidden="true">♻</span> Nyansapo
            </a>
            <button id="menu-button" class="menu-button" type="button"
                aria-expanded="false" aria-controls="navigation" hidden>Menu</button>
            <nav id="navigation" aria-label="Main navigation">
                <?php foreach ($links[$role] as $file => $label) { ?>
                <a href="<?= $file ?>"<?= $file === $current ? ' class="active"' : "" ?>><?= $label ?></a>
                <?php } ?>
                <a class="button button-small" href="logout.php">Logout</a>
            </nav>
        </div>
    </header>

    <main class="wrap dashboard">
