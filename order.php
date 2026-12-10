<?php
// Place an order for an extra pickup and pay for it.
$needRole = "client";
$pageTitle = "Place order";
$script = "order.js";
include "header.php";

$pickupFee = 25; // GH₵ per pickup date. Change it here.

$planId = (int)($_GET["plan_id"] ?? $_POST["plan_id"] ?? 0);
$found = fetchAll($db, "SELECT p.*, c.company_name
    FROM collection_plans p JOIN collection_companies c ON c.company_id = p.company_id
    WHERE p.plan_id = ?", "i", $planId);
if (!$found) {
    header("Location: scheduled.php");
    exit;
}
$plan = $found[0];

$locations = fetchAll($db, "SELECT address_id, address FROM location_address WHERE user_id = ? ORDER BY address_id", "i", $userId);
$wasteTypes = fetchAll($db, "SELECT waste_type_id, waste_name FROM types_of_waste");
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $dates = array_unique(array_filter($_POST["dates"] ?? []));
    $addressId = (int)($_POST["address_id"] ?? 0);
    $wasteId = (int)($_POST["waste_type_id"] ?? 0);
    $paymentProblem = checkPayment($_POST);

    $dateProblem = count($dates) == 0 || count($dates) > 10;
    foreach ($dates as $d) {
        if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $d) || $d < date("Y-m-d")) $dateProblem = true;
    }
    $ownLocation = fetchAll($db, "SELECT address_id FROM location_address WHERE address_id = ? AND user_id = ?", "ii", $addressId, $userId);
    $validWaste = fetchAll($db, "SELECT waste_type_id FROM types_of_waste WHERE waste_type_id = ?", "i", $wasteId);

    if ($dateProblem) {
        $message = "Choose between 1 and 10 dates, each today or later.";
    } elseif (!$ownLocation || !$validWaste) {
        $message = "Choose a location and a waste type.";
    } elseif ($paymentProblem != "") {
        $message = $paymentProblem;
    } else {
        foreach ($dates as $d) {
            // The request goes straight to the company the client chose.
            // The company decides who collects the waste.
            run($db, "INSERT INTO pickup_requests (user_id, address_id, waste_type_id, company_id, status, request_type, pickup_date, date_requested)
                VALUES (?, ?, ?, ?, 'pending', 'immediate', ?, CURDATE())", "iiiis", $userId, $addressId, $wasteId, $plan["company_id"], $d);
            $requestId = $db->insert_id;
            $reference = "TXN" . strtoupper(uniqid());
            run($db, "INSERT INTO payments (request_id, amount, payment_method, status, transaction_ref, payment_date)
                VALUES (?, ?, ?, 'paid', ?, NOW())", "idss", $requestId, $pickupFee, paymentMethodName($_POST), $reference);
        }
        header("Location: client_home.php?ordered=1");
        exit;
    }
}
?>
        <h1>Place order</h1>
        <?php if ($message != "") { ?><p class="form-message bad" role="alert"><?= e($message) ?></p><?php } ?>

        <form method="post" class="two-col">
            <input type="hidden" name="plan_id" value="<?= $plan["plan_id"] ?>">

            <div>
                <section class="panel">
                    <h3><?= e($plan["company_name"]) ?></h3>
                    <p><?= e($plan["description"]) ?><br>
                       Pick up weeks: week <?= e($plan["pickup_weeks"]) ?><br>
                       Immediate pick-up: <?= e($plan["immediate_pickup_days"]) ?></p>
                </section>

                <section class="panel">
                    <label for="first-date">Select date</label>
                    <div id="date-list">
                        <input id="first-date" name="dates[]" type="date" min="<?= date("Y-m-d") ?>" required>
                    </div>
                    <p><button id="add-day" class="button button-small" type="button">+ add another day</button></p>

                    <label for="address_id">Select location</label>
                    <select id="address_id" name="address_id" required>
                        <?php foreach ($locations as $l) { ?>
                        <option value="<?= $l["address_id"] ?>"><?= e($l["address"]) ?></option>
                        <?php } ?>
                    </select>

                    <label for="waste_type_id">Type of waste</label>
                    <select id="waste_type_id" name="waste_type_id" required>
                        <?php foreach ($wasteTypes as $w) { ?>
                        <option value="<?= $w["waste_type_id"] ?>"><?= e($w["waste_name"]) ?></option>
                        <?php } ?>
                    </select>
                </section>
            </div>

            <section class="panel">
                <h3>Invoice</h3>
                <p>Payment amount<br>
                   <strong>GH₵ <span id="total" data-fee="<?= $pickupFee ?>"><?= number_format($pickupFee, 2) ?></span></strong><br>
                   <span class="form-note">One time payment. GH₵ <?= number_format($pickupFee, 2) ?> per pickup date.</span></p>

                <?php include "payment_form.php"; ?>

                <p><button class="button" type="submit">Confirm payment</button></p>
            </section>
        </form>
<?php include "footer.php"; ?>
