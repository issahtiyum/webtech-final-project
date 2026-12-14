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

// If something goes wrong (for example MySQL is not running), show a short message
// instead of PHP's error page, which shows our file paths and SQL to the visitor.
// The full error still goes to the PHP error log, so we can find the problem.
set_exception_handler(function ($error) {
    error_log($error);
    ob_clean();
    http_response_code(500);
    echo "Sorry, something went wrong on our side. Please go back and try again.";
});

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$db = new mysqli($host, $user, $pass, $name);
$db->set_charset("utf8mb4");
// MySQL's CURDATE() and NOW() use the same clock as PHP's date()
$db->query("SET time_zone = '" . date("P") . "'");

session_start();

// A secret code for this visitor's session. Every form after login sends it back
// (see tokenField and checkToken), so another website cannot submit our forms for them.
if (!isset($_SESSION["token"])) $_SESSION["token"] = bin2hex(random_bytes(16));

// The hidden box to put inside every <form method="post">
function tokenField() {
    return '<input type="hidden" name="token" value="' . $_SESSION["token"] . '">';
}

// Stops the page when a form did not send the right code back
function checkToken() {
    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) {
        http_response_code(400);
        exit("This form has expired. Go back, reload the page and try again.");
    }
}

// True when $date is a real date written like 2026-12-31 (2026-13-45 is not)
function validDate($date) {
    $d = DateTime::createFromFormat("Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

// The company_id of a collector login, or 0 when it has no company or the admin removed it
function companyOf($db, $userId) {
    $rows = fetchAll($db, "SELECT c.company_id FROM collection_companies c JOIN users u ON u.user_id = c.user_id
        WHERE c.user_id = ? AND u.is_active = 1", "i", $userId);
    return $rows ? $rows[0]["company_id"] : 0;
}

// The days written in a company's extra pickup times,
// e.g. "Tue 10am-5pm, Fri 10am-4pm" gives ["Tue", "Fri"].
// Gives [] when no day is written, which means any day is fine.
function pickupDays($text) {
    $days = [];
    foreach (["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"] as $day) {
        if (stripos($text ?? "", $day) !== false) $days[] = $day;
    }
    return $days;
}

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
    $rows = fetchAll($db, "SELECT p.*, c.company_name, c.immediate_pickup_days, s.subscription_id, s.start_date, s.end_date, s.address_id
        FROM subscriptions s
        JOIN collection_plans p ON p.plan_id = s.plan_id
        JOIN collection_companies c ON c.company_id = p.company_id
        WHERE s.user_id = ? AND s.status = 'active'
        ORDER BY s.subscription_id DESC LIMIT 1", "i", $userId);
    return $rows[0] ?? null;
}

// The last day of a month that starts on $startDate, e.g. 2026-12-14 gives 2027-01-13
function monthEnd($startDate) {
    return date("Y-m-d", strtotime($startDate . " +1 month -1 day"));
}

// Every date from $from to $to that matches a plan, e.g. days "Mon, Thu" and weeks "1, 3"
// (week 1 = days 1-7 of the month, week 2 = days 8-14, and so on).
// Days 29-31 are "week 5". A plan with weeks 1, 2, 3 and 4 runs every week, so it gets them too.
function planDates($days, $weeks, $from, $to) {
    $days = array_map("trim", explode(",", $days));
    $weeks = array_map("trim", explode(",", $weeks));
    if (count(array_intersect(["1", "2", "3", "4"], $weeks)) == 4) $weeks[] = "5";

    $dates = [];
    for ($time = strtotime($from); $time <= strtotime($to); $time = strtotime("+1 day", $time)) {
        $weekOfMonth = (string)ceil(date("j", $time) / 7);
        if (in_array(date("D", $time), $days) && in_array($weekOfMonth, $weeks)) {
            $dates[] = date("Y-m-d", $time);
        }
    }
    return $dates;
}

// Makes the regular pickups of a plan from $from to $to.
// They go straight to the company as "accepted": by offering the plan, the company already agreed.
function addPlanPickups($db, $subscriptionId, $from, $to) {
    $sub = fetchAll($db, "SELECT s.user_id, s.address_id, p.company_id, p.waste_type_id, p.pickup_days, p.pickup_weeks
        FROM subscriptions s JOIN collection_plans p ON p.plan_id = s.plan_id
        WHERE s.subscription_id = ?", "i", $subscriptionId)[0];

    foreach (planDates($sub["pickup_days"], $sub["pickup_weeks"], $from, $to) as $date) {
        run($db, "INSERT INTO pickup_requests (user_id, address_id, waste_type_id, company_id, subscription_id, status, request_type, pickup_date, date_requested)
            VALUES (?, ?, ?, ?, ?, 'accepted', 'scheduled', ?, CURDATE())",
            "iiiiis", $sub["user_id"], $sub["address_id"], $sub["waste_type_id"], $sub["company_id"], $subscriptionId, $date);
    }
}

// Stops the user's regular pickups from $fromDate on.
// Every plan pickup on or after that day is cancelled (also ones left from an older plan
// the user switched away from), and the active plan's last day becomes the day before.
function cancelPlan($db, $userId, $fromDate) {
    run($db, "UPDATE pickup_requests SET status = 'cancelled'
        WHERE user_id = ? AND request_type = 'scheduled' AND status = 'accepted' AND pickup_date >= ?", "is", $userId, $fromDate);

    $plan = activePlan($db, $userId);
    if (!$plan) return;
    run($db, "UPDATE subscriptions SET status = 'cancelled', end_date = ? WHERE subscription_id = ?",
        "si", date("Y-m-d", strtotime($fromDate . " -1 day")), $plan["subscription_id"]);

    // Give back the money for months that had not started yet.
    // Payment number 0 is the first month (from start_date), payment 1 the month after, and so on.
    // A month that has already started is not refunded.
    $payments = fetchAll($db, "SELECT payment_id FROM payments WHERE subscription_id = ? AND status = 'paid'
        ORDER BY payment_id", "i", $plan["subscription_id"]);
    foreach ($payments as $i => $p) {
        $monthStart = date("Y-m-d", strtotime($plan["start_date"] . " +" . $i . " month"));
        if ($monthStart >= $fromDate) {
            run($db, "UPDATE payments SET status = 'refunded' WHERE payment_id = ?", "i", $p["payment_id"]);
        }
    }
}

// Puts the user on a plan for one month and makes its pickups.
// The old plan keeps its pickups until the day before the new one starts.
// Gives back the new subscription_id, or 0 when the plan does not exist.
function subscribe($db, $userId, $planId, $addressId, $startDate) {
    if (!fetchAll($db, "SELECT plan_id FROM collection_plans WHERE plan_id = ? AND is_active = 1", "i", $planId)) return 0;
    cancelPlan($db, $userId, $startDate);

    $endDate = monthEnd($startDate);
    run($db, "INSERT INTO subscriptions (user_id, plan_id, address_id, start_date, end_date, status) VALUES (?, ?, ?, ?, ?, 'active')",
        "iiiss", $userId, $planId, $addressId, $startDate, $endDate);
    $subscriptionId = $db->insert_id;

    addPlanPickups($db, $subscriptionId, $startDate, $endDate);
    return $subscriptionId;
}

// Adds one more paid month to a running plan and makes the pickups for that month
function renewPlan($db, $subscriptionId) {
    $sub = fetchAll($db, "SELECT end_date FROM subscriptions WHERE subscription_id = ?", "i", $subscriptionId)[0];
    $from = date("Y-m-d", strtotime($sub["end_date"] . " +1 day"));
    $to = monthEnd($from);

    run($db, "UPDATE subscriptions SET end_date = ? WHERE subscription_id = ?", "si", $to, $subscriptionId);
    addPlanPickups($db, $subscriptionId, $from, $to);
}

// A plan only runs for the months that were paid for.
// When the last paid day has passed, the plan becomes "expired".
// We have no timer that runs at night, so this check runs on every page load instead.
function expirePlans($db) {
    run($db, "UPDATE subscriptions SET status = 'expired' WHERE status = 'active' AND end_date < CURDATE()");
}

// An extra pickup the company never accepted or rejected, and whose day has passed,
// counts as rejected, and the client gets their money back.
// Like expirePlans, this runs on every page load because we have no nightly timer.
function rejectUnanswered($db) {
    $db->begin_transaction();
    // The refund first, while the pickups are still "pending" and easy to find
    run($db, "UPDATE payments SET status = 'refunded' WHERE status = 'paid' AND request_id IN
        (SELECT request_id FROM pickup_requests WHERE status = 'pending' AND pickup_date < CURDATE())");
    run($db, "UPDATE pickup_requests SET status = 'rejected' WHERE status = 'pending' AND pickup_date < CURDATE()");
    $db->commit();
}

// The admin's "Remove" button. The account is switched off, not deleted,
// so the old pickups and payments stay for the receipts and the report.
// - A client: their plan stops like "Cancel my plan" (months not started are refunded).
// - A company: its clients' plans stop today, and every month that is not over yet is
//   refunded in full, because the client did nothing wrong. Its plans are hidden.
// In both cases, pickups from today on are cancelled and paid extra pickups are refunded.
function removeUser($db, $userId) {
    $today = date("Y-m-d");
    $companyId = companyOf($db, $userId); // 0 for a client

    if ($companyId == 0) {
        cancelPlan($db, $userId, $today);
    } else {
        // Every plan with this company that still has days left, also one the client
        // is switching away from (cancelled, but running until the new plan starts)
        $subs = fetchAll($db, "SELECT s.subscription_id, s.start_date
            FROM subscriptions s JOIN collection_plans p ON p.plan_id = s.plan_id
            WHERE p.company_id = ? AND s.status IN ('active', 'cancelled') AND s.end_date >= ?", "is", $companyId, $today);
        foreach ($subs as $s) {
            // Payment number 0 is the first month, payment 1 the month after, and so on
            $payments = fetchAll($db, "SELECT payment_id FROM payments WHERE subscription_id = ? AND status = 'paid'
                ORDER BY payment_id", "i", $s["subscription_id"]);
            foreach ($payments as $i => $p) {
                $monthStart = date("Y-m-d", strtotime($s["start_date"] . " +" . $i . " month"));
                if (monthEnd($monthStart) >= $today) {
                    run($db, "UPDATE payments SET status = 'refunded' WHERE payment_id = ?", "i", $p["payment_id"]);
                }
            }
            run($db, "UPDATE subscriptions SET status = 'cancelled', end_date = ? WHERE subscription_id = ?",
                "si", date("Y-m-d", strtotime($today . " -1 day")), $s["subscription_id"]);
        }
        run($db, "UPDATE collection_plans SET is_active = 0 WHERE company_id = ?", "i", $companyId);
    }

    // Pickups from today on, made by this client or sent to this company.
    // The refund first, while the pickups are still easy to find.
    run($db, "UPDATE payments SET status = 'refunded' WHERE status = 'paid' AND request_id IN
        (SELECT request_id FROM pickup_requests
         WHERE (user_id = ? OR company_id = ?) AND status IN ('pending', 'accepted') AND pickup_date >= ?)",
        "iis", $userId, $companyId, $today);
    run($db, "UPDATE pickup_requests SET status = 'cancelled'
        WHERE (user_id = ? OR company_id = ?) AND status IN ('pending', 'accepted') AND pickup_date >= ?",
        "iis", $userId, $companyId, $today);

    run($db, "UPDATE users SET is_active = 0 WHERE user_id = ?", "i", $userId);
}

// Every area the companies cover, each one only once.
// collection_companies.areas holds text like "Osu, Madina", so we split it at the commas.
function coveredAreas($db) {
    $areas = [];
    // Removed companies do not cover anything any more
    foreach (fetchAll($db, "SELECT c.areas FROM collection_companies c
        JOIN users u ON u.user_id = c.user_id WHERE u.is_active = 1") as $row) {
        foreach (explode(",", $row["areas"]) as $area) {
            $area = trim($area);
            if ($area != "" && !in_array($area, $areas)) $areas[] = $area;
        }
    }
    sort($areas);
    return $areas;
}

// The town with the most pickups, or "-" when there are none.
// Rejected and cancelled pickups do not count, because nobody went there.
// Give a company id to look only at that company's requests.
function popularCity($db, $companyId = 0) {
    $rows = fetchAll($db, "SELECT l.city, COUNT(*) AS total
        FROM pickup_requests r JOIN location_address l ON l.address_id = r.address_id
        WHERE r.status IN ('pending', 'accepted', 'completed') AND (? = 0 OR r.company_id = ?)
        GROUP BY l.city ORDER BY total DESC LIMIT 1", "ii", $companyId, $companyId);
    return $rows ? $rows[0]["city"] : "-";
}

// Words to show for the request type saved in the database
function orderType($type) {
    return $type === "scheduled" ? "Scheduled pickup" : "Additional pickup";
}

// What a pickup costs, for the pickup lists. Scheduled pickups are paid for by the monthly plan.
function feeText($pickup) {
    if ($pickup["request_type"] === "scheduled") return "Included in plan";
    return $pickup["amount"] === null ? "-" : "GH₵ " . e($pickup["amount"]);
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

// Checks the "Change password" form (password_form.php) and saves the new password.
// Gives back an error message, or "" when the password was changed.
function changePassword($db, $userId, $post) {
    $old = $post["old_password"] ?? "";
    $new = $post["new_password"] ?? "";
    $row = fetchAll($db, "SELECT password FROM users WHERE user_id = ?", "i", $userId)[0];

    if (!password_verify($old, $row["password"])) return "Your old password is wrong.";
    if (strlen($new) < 8) return "New password must be at least 8 characters.";
    if ($new !== ($post["confirm_password"] ?? "")) return "The two new passwords do not match.";

    run($db, "UPDATE users SET password = ? WHERE user_id = ?", "si", password_hash($new, PASSWORD_DEFAULT), $userId);
    return "";
}

// Run on every page (see expirePlans and rejectUnanswered above)
expirePlans($db);
rejectUnanswered($db);
