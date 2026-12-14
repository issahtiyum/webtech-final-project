<?php
// Pay for a plan, one month at a time.
// - A new plan (or a switch to another plan) starts after its first month is paid.
// - Paying for the plan you are already on adds one more month to it.
// The "Choose" / "Switch" / "Pay for next month" buttons on scheduled.php and the home page send clients here.
$needRole = "client";
$pageTitle = "Pay for plan";
include "header.php";

$planId = (int)($_GET["plan_id"] ?? $_POST["plan_id"] ?? 0);
$found = fetchAll($db, "SELECT p.*, c.company_name, c.immediate_pickup_days
    FROM collection_plans p JOIN collection_companies c ON c.company_id = p.company_id
    WHERE p.plan_id = ? AND p.is_active = 1", "i", $planId);
if (!$found) {
    header("Location: scheduled.php");
    exit;
}
$plan = $found[0];
$currentPlan = activePlan($db, $userId); // the plan they are on now, or null
$renewing = $currentPlan && $currentPlan["plan_id"] == $planId;
$locations = fetchAll($db, "SELECT address_id, address FROM location_address WHERE user_id = ? ORDER BY address_id", "i", $userId);

$startDate = $_POST["start_date"] ?? $_GET["start_date"] ?? date("Y-m-d");
$addressId = (int)($_POST["address_id"] ?? 0);
$message = "";

if ($renewing) {
    // The next month starts the day after the last paid day
    $nextStart = date("Y-m-d", strtotime($currentPlan["end_date"] . " +1 day"));
    $nextEnd = monthEnd($nextStart);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $paymentProblem = checkPayment($_POST);
    $ownLocation = fetchAll($db, "SELECT address_id FROM location_address WHERE address_id = ? AND user_id = ?", "ii", $addressId, $userId);

    if ($paymentProblem != "") {
        $message = $paymentProblem;
    } elseif (!$renewing && (!validDate($startDate) || $startDate < date("Y-m-d"))) {
        $message = "Choose a start date that is today or later.";
    } elseif (!$renewing && !$ownLocation) {
        $message = "Choose where the pickups should happen.";
    } else {
        // The plan, its pickups and the payment are saved together: if one fails, nothing is kept
        $db->begin_transaction();

        if ($renewing) {
            // 1. Add one month to the plan and make that month's pickups
            renewPlan($db, $currentPlan["subscription_id"]);
            $subscriptionId = $currentPlan["subscription_id"];
        } else {
            // 1. Start the plan for one month and make its pickups (this also stops the old plan)
            $subscriptionId = subscribe($db, $userId, $planId, $addressId, $startDate);
        }

        // 2. Save the payment for this month
        $reference = "TXN" . strtoupper(uniqid());
        run($db, "INSERT INTO payments (subscription_id, amount, payment_method, status, transaction_ref, payment_date)
            VALUES (?, ?, ?, 'paid', ?, NOW())", "idss", $subscriptionId, $plan["price"], paymentMethodName($_POST), $reference);
        $db->commit();

        header("Location: scheduled.php?paid=1");
        exit;
    }
}
?>
        <h1><?= $renewing ? "Pay for next month" : "Pay for your plan" ?></h1>
        <?php if ($message != "") { ?><p class="form-message bad" role="alert"><?= e($message) ?></p><?php } ?>

        <form method="post" class="two-col">
            <?= tokenField() ?>
            <input type="hidden" name="plan_id" value="<?= $plan["plan_id"] ?>">

            <section class="panel">
                <h3><?= e($plan["company_name"]) ?> · <?= e($plan["plan_name"]) ?></h3>
                <p><?= e($plan["description"]) ?><br>
                   Pick up days: <?= e($plan["pickup_days"]) ?><br>
                   Pick up weeks: week <?= e($plan["pickup_weeks"]) ?><br>
                   Immediate pick-up: <?= e($plan["immediate_pickup_days"]) ?></p>

                <?php if ($renewing) { ?>
                <p>Your plan is paid until <strong><?= date("l, jS F Y", strtotime($currentPlan["end_date"])) ?></strong>.<br>
                   This payment covers <?= date("jS F Y", strtotime($nextStart)) ?> to <?= date("jS F Y", strtotime($nextEnd)) ?>.</p>
                <?php } else { ?>
                <?php if ($currentPlan) { ?>
                <p class="form-note">You are on <?= e($currentPlan["company_name"]) ?> · <?= e($currentPlan["plan_name"]) ?> now.
                   It stops the day before the new plan starts.</p>
                <?php } ?>

                <label for="start_date">Start date</label>
                <input id="start_date" name="start_date" type="date" min="<?= date("Y-m-d") ?>" value="<?= e($startDate) ?>" required>

                <label for="address_id">Pickup location</label>
                <select id="address_id" name="address_id" required>
                    <?php foreach ($locations as $l) { ?>
                    <option value="<?= $l["address_id"] ?>"<?= $l["address_id"] == $addressId ? " selected" : "" ?>><?= e($l["address"]) ?></option>
                    <?php } ?>
                </select>
                <?php } ?>
            </section>

            <section class="panel">
                <h3>Invoice</h3>
                <p>Payment amount<br>
                   <strong>GH₵ <?= number_format($plan["price"], 2) ?></strong><br>
                   <span class="form-note">One month. Pay each month to keep the plan running. If a month is not paid, the plan stops.</span></p>

                <?php include "payment_form.php"; ?>

                <p><button class="button" type="submit">Pay GH₵ <?= number_format($plan["price"], 2) ?><?= $renewing ? "" : " and start plan" ?></button>
                   <a class="text-link" href="scheduled.php">Cancel</a></p>
            </section>
        </form>
<?php include "footer.php"; ?>
