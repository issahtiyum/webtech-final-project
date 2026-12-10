<?php
// Pay for a plan. The plan only starts after the first month is paid.
// The "Choose" / "Switch" buttons on scheduled.php and the home page send clients here.
$needRole = "client";
$pageTitle = "Pay for plan";
include "header.php";

$planId = (int)($_GET["plan_id"] ?? $_POST["plan_id"] ?? 0);
$found = fetchAll($db, "SELECT p.*, c.company_name
    FROM collection_plans p JOIN collection_companies c ON c.company_id = p.company_id
    WHERE p.plan_id = ?", "i", $planId);
if (!$found) {
    header("Location: scheduled.php");
    exit;
}
$plan = $found[0];
$current = activePlan($db, $userId); // the plan they are on now, or null

$startDate = $_POST["start_date"] ?? $_GET["start_date"] ?? date("Y-m-d");
$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $paymentProblem = checkPayment($_POST);

    if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $startDate) || $startDate < date("Y-m-d")) {
        $message = "Choose a start date that is today or later.";
    } elseif ($paymentProblem != "") {
        $message = $paymentProblem;
    } else {
        // 1. Start the plan (this also cancels the old one)
        subscribe($db, $userId, $planId, $startDate);
        $subscriptionId = $db->insert_id;

        // 2. Save the payment for the first month
        $reference = "TXN" . strtoupper(uniqid());
        run($db, "INSERT INTO payments (subscription_id, amount, payment_method, status, transaction_ref, payment_date)
            VALUES (?, ?, ?, 'paid', ?, NOW())", "idss", $subscriptionId, $plan["price"], paymentMethodName($_POST), $reference);

        header("Location: scheduled.php?paid=1");
        exit;
    }
}
?>
        <h1>Pay for your plan</h1>
        <?php if ($message != "") { ?><p class="form-message bad" role="alert"><?= e($message) ?></p><?php } ?>

        <form method="post" class="two-col">
            <input type="hidden" name="plan_id" value="<?= $plan["plan_id"] ?>">

            <section class="panel">
                <h3><?= e($plan["company_name"]) ?> · <?= e($plan["plan_name"]) ?></h3>
                <p><?= e($plan["description"]) ?><br>
                   Pick up days: <?= e($plan["pickup_days"]) ?><br>
                   Pick up weeks: week <?= e($plan["pickup_weeks"]) ?><br>
                   Immediate pick-up: <?= e($plan["immediate_pickup_days"]) ?></p>

                <?php if ($current) { ?>
                <p class="form-note">You are on <?= e($current["company_name"]) ?> · <?= e($current["plan_name"]) ?> now.
                   It will be cancelled when this payment goes through.</p>
                <?php } ?>

                <label for="start_date">Start date</label>
                <input id="start_date" name="start_date" type="date" min="<?= date("Y-m-d") ?>" value="<?= e($startDate) ?>" required>
            </section>

            <section class="panel">
                <h3>Invoice</h3>
                <p>Payment amount<br>
                   <strong>GH₵ <?= number_format($plan["price"], 2) ?></strong><br>
                   <span class="form-note">First month. The plan is GH₵ <?= number_format($plan["price"], 2) ?> monthly until cancellation.</span></p>

                <?php include "payment_form.php"; ?>

                <p><button class="button" type="submit">Pay GH₵ <?= number_format($plan["price"], 2) ?> and start plan</button>
                   <a class="text-link" href="scheduled.php">Cancel</a></p>
            </section>
        </form>
<?php include "footer.php"; ?>
