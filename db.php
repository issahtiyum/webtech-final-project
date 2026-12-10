<?php
// Connects to MySQL, starts the session, and holds a few small helper functions.
// Every other PHP file includes this one.
// Change these four values if your MySQL settings are different.
$host = "localhost";
$user = "root";
$pass = "";
$name = "waste_collection";

date_default_timezone_set("Africa/Accra");

// Nyansapo keeps this part of every payment. The company gets the rest.
// 0.20 means 20%. Change it here and every page uses the new value.
$nyansapoShare = 0.20;
ob_start(); // lets us redirect with header() even after the page has started
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($host, $user, $pass, $name);
$db->set_charset("utf8mb4");

session_start();

// Makes text safe to print inside HTML
function e($text) {
    return htmlspecialchars($text ?? "", ENT_QUOTES);
}

// Runs a query with ? placeholders, for example:
// run($db, "UPDATE users SET phone = ? WHERE user_id = ?", "si", $phone, $id);
// "si" means: the first ? is a string, the second is an integer.
function run($db, $sql, $types = "", ...$params) {
    $stmt = $db->prepare($sql);
    if ($types != "") $stmt->bind_param($types, ...$params);
    $stmt->execute();
    return $stmt;
}

// Same as run(), but returns every row found (use it for SELECT)
function fetchAll($db, $sql, $types = "", ...$params) {
    return run($db, $sql, $types, ...$params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

// The plan this user is subscribed to now, or null
function activePlan($db, $userId) {
    $rows = fetchAll($db, "SELECT p.*, c.company_name, s.start_date
        FROM subscriptions s
        JOIN collection_plans p ON p.plan_id = s.plan_id
        JOIN collection_companies c ON c.company_id = p.company_id
        WHERE s.user_id = ? AND s.status = 'active'
        ORDER BY s.subscription_id DESC LIMIT 1", "i", $userId);
    return $rows[0] ?? null;
}

// Puts the user on a plan and cancels the old one
function subscribe($db, $userId, $planId, $startDate) {
    if (!fetchAll($db, "SELECT plan_id FROM collection_plans WHERE plan_id = ?", "i", $planId)) return false;
    run($db, "UPDATE subscriptions SET status = 'cancelled', end_date = CURDATE() WHERE user_id = ? AND status = 'active'", "i", $userId);
    run($db, "INSERT INTO subscriptions (user_id, plan_id, start_date, status) VALUES (?, ?, ?, 'active')", "iis", $userId, $planId, $startDate);
    return true;
}

// Finds the next date that matches a plan, e.g. days "Mon, Thu" and weeks "1, 3"
// (week 1 = days 1-7 of the month, week 2 = days 8-14, and so on)
function nextPlanPickup($days, $weeks, $from) {
    $days = array_map("trim", explode(",", $days));
    $weeks = array_map("trim", explode(",", $weeks));
    $start = max($from, date("Y-m-d"));
    for ($i = 0; $i < 60; $i++) {
        $time = strtotime($start . " +" . $i . " days");
        $weekOfMonth = (string)ceil(date("j", $time) / 7);
        if (in_array(date("D", $time), $days) && in_array($weekOfMonth, $weeks)) {
            return date("Y-m-d", $time);
        }
    }
    return null;
}

// Every area the companies cover, each one only once.
// collection_companies.areas holds text like "Osu, Madina", so we split it at the commas.
function coveredAreas($db) {
    $areas = [];
    foreach (fetchAll($db, "SELECT areas FROM collection_companies") as $row) {
        foreach (explode(",", $row["areas"]) as $area) {
            $area = trim($area);
            if ($area != "" && !in_array($area, $areas)) $areas[] = $area;
        }
    }
    sort($areas);
    return $areas;
}

// The town with the most pickup requests, or "-" when there are none.
// Give a company id to look only at that company's requests.
function popularCity($db, $companyId = 0) {
    $rows = fetchAll($db, "SELECT l.city, COUNT(*) AS total
        FROM pickup_requests r JOIN location_address l ON l.address_id = r.address_id
        WHERE ? = 0 OR r.company_id = ?
        GROUP BY l.city ORDER BY total DESC LIMIT 1", "ii", $companyId, $companyId);
    return $rows ? $rows[0]["city"] : "-";
}

// Words to show for the request type saved in the database
function orderType($type) {
    return $type === "scheduled" ? "Scheduled pickup" : "Additional pickup";
}

// Checks the payment part of a form (payment_form.php).
// Gives back an error message, or "" when everything is fine.
// The details are only checked here. They are NOT saved anywhere.
// A real site would send them to a payment company such as Paystack.
function checkPayment($post) {
    $method = $post["pay_method"] ?? "";

    if ($method === "momo") {
        $networks = ["MTN MoMo", "Telecel Cash", "AirtelTigo Money"];
        if (!in_array($post["momo_network"] ?? "", $networks)) return "Choose your mobile money network.";
        if (!preg_match("/^0\d{9}$/", trim($post["momo_number"] ?? ""))) return "Mobile money number must be 10 digits and start with 0.";
        if (trim($post["momo_name"] ?? "") == "") return "Enter the name on the mobile money account.";
        return "";
    }

    if ($method === "card") {
        $cardNumber = preg_replace("/\s+/", "", $post["card_number"] ?? "");
        if (trim($post["card_name"] ?? "") == "" || !preg_match("/^\d{13,19}$/", $cardNumber)
            || !preg_match("/^\d{2}\s*\/\s*\d{2}$/", trim($post["expiry"] ?? ""))
            || !preg_match("/^\d{3,4}$/", trim($post["cvv"] ?? "")) || trim($post["zip"] ?? "") == "") {
            return "Please check your card details.";
        }
        return "";
    }

    return "Choose how you want to pay.";
}

// The words saved in payments.payment_method, e.g. "Card" or "Mobile money (MTN MoMo)"
function paymentMethodName($post) {
    if (($post["pay_method"] ?? "") === "momo") return "Mobile money (" . $post["momo_network"] . ")";
    return "Card";
}
