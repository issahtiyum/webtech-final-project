<?php
// Place an order for an extra pickup and pay for it.
$needRole = "client";
$pageTitle = "Place order";
$script = "order.js";
include "header.php";

$pickupFee = 25; // GH₵ per pickup date, the same for every company. Change it here.

// Extra pickups can be ordered from any company, with or without a plan
$companyId = (int)($_GET["company_id"] ?? $_POST["company_id"] ?? 0);
// "is_active = 1": a company the admin removed takes no new orders
$found = fetchAll($db, "SELECT c.company_id, c.company_name, c.description, c.immediate_pickup_days
    FROM collection_companies c JOIN users u ON u.user_id = c.user_id
    WHERE c.company_id = ? AND u.is_active = 1", "i", $companyId);
if (!$found) {
    header("Location: scheduled.php");
    exit;
}
$company = $found[0];

$locations = fetchAll($db, "SELECT address_id, address FROM location_address WHERE user_id = ? ORDER BY address_id", "i", $userId);
$wasteTypes = fetchAll($db, "SELECT waste_type_id, waste_name FROM types_of_waste");
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $dates = array_unique(array_filter((array)($_POST["dates"] ?? [])));
    $addressId = (int)($_POST["address_id"] ?? 0);
    $wasteId = (int)($_POST["waste_type_id"] ?? 0);
    $paymentProblem = checkPayment($_POST);
    $openDays = pickupDays($company["immediate_pickup_days"]); // e.g. ["Tue", "Fri"], or [] for any day

    $dateProblem = count($dates) == 0 || count($dates) > 10;
    $dayProblem = false;
    foreach ($dates as $d) {
        if (!validDate($d) || $d < date("Y-m-d")) $dateProblem = true;
        elseif ($openDays && !in_array(date("D", strtotime($d)), $openDays)) $dayProblem = true;
    }
    $ownLocation = fetchAll($db, "SELECT address_id FROM location_address WHERE address_id = ? AND user_id = ?", "ii", $addressId, $userId);
    $validWaste = fetchAll($db, "SELECT waste_type_id FROM types_of_waste WHERE waste_type_id = ?", "i", $wasteId);

    if ($dateProblem) {
        $message = "Choose between 1 and 10 dates, each today or later.";
    } elseif ($dayProblem) {
        $message = $company["company_name"] . " only does extra pickups on " . implode(", ", $openDays) . ". Please change your dates.";
    } elseif (!$ownLocation || !$validWaste) {
        $message = "Choose a location and a waste type.";
    } elseif ($paymentProblem != "") {
        $message = $paymentProblem;
    } else {
        // Each pickup and its payment are saved together: if one fails, none of the order is kept
        $db->begin_transaction();
        foreach ($dates as $d) {
            // The request goes straight to the company the client chose.
            // The company decides who collects the waste.
            run($db, "INSERT INTO pickup_requests (user_id, address_id, waste_type_id, company_id, status, request_type, pickup_date, date_requested)
                VALUES (?, ?, ?, ?, 'pending', 'immediate', ?, CURDATE())", "iiiis", $userId, $addressId, $wasteId, $companyId, $d);
            $requestId = $db->insert_id;
            $reference = "TXN" . strtoupper(uniqid());
            run($db, "INSERT INTO payments (request_id, amount, payment_method, status, transaction_ref, payment_date)
                VALUES (?, ?, ?, 'paid', ?, NOW())", "idss", $requestId, $pickupFee, paymentMethodName($_POST), $reference);
        }
        $db->commit();
        header("Location: client_home.php?ordered=1");
        exit;
    }
}
?>
        <h1>Place order</h1>
        <?php if ($message != "") { ?><p class="form-message bad" role="alert"><?= e($message) ?></p><?php } ?>

        <form method="post" class="two-col">
            <?= tokenField() ?>
            <input type="hidden" name="company_id" value="<?= $companyId ?>">

            <div>
                <section class="panel">
                    <h3><?= e($company["company_name"]) ?></h3>
                    <p><?= e($company["description"]) ?><br>
                       Immediate pick-up: <?= e($company["immediate_pickup_days"]) ?></p>
                </section>

                <section class="panel">
                    <label for="first-date">Select date</label>
                    <div id="date-list">
                        <input id="first-date" name="dates[]" type="date" min="<?= date("Y-m-d") ?>" required>
                    </div>
                    <p><button id="add-day" class="button button-small" type="button">+ add another day</button></p>
                    <?php if (pickupDays($company["immediate_pickup_days"])) { ?>
                    <p class="form-note">Choose dates on: <?= implode(", ", pickupDays($company["immediate_pickup_days"])) ?>.</p>
                    <?php } ?>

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
