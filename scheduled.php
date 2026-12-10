<?php
// The client's plan, other plans to switch to, and immediate pickups.
$needRole = "client";
$pageTitle = "Scheduled pickup";
include "header.php";

// "Cancel my plan" button
if (($_POST["action"] ?? "") === "cancel") {
    // Same as when switching plans: the plan is marked cancelled and gets today as its end date
    run($db, "UPDATE subscriptions SET status = 'cancelled', end_date = CURDATE() WHERE user_id = ? AND status = 'active'", "i", $userId);
    header("Location: scheduled.php?cancelled=1");
    exit;
}


$plan = activePlan($db, $userId);
$allPlans = fetchAll($db, "SELECT p.*, c.company_name
    FROM collection_plans p JOIN collection_companies c ON c.company_id = p.company_id
    ORDER BY c.company_name");
?>
        <h1>Scheduled pick up</h1>

        <?php if (isset($_GET["paid"])) { ?>
        <p class="form-message good">Payment confirmed. Your plan is now active.</p>
        <?php } ?>
        <?php if (isset($_GET["cancelled"])) { ?>
        <p class="form-message good">Your plan has been cancelled. You can choose a new one below at any time.</p>
        <?php } ?>

        <h2>Your plan</h2>
        <?php if ($plan) { ?>
        <section class="panel">
            <h3><?= e($plan["company_name"]) ?> · <?= e($plan["plan_name"]) ?></h3>
            <p>Pick up days: <?= e($plan["pickup_days"]) ?><br>
               Pick up weeks: week <?= e($plan["pickup_weeks"]) ?><br>
               Days for immediate pick-up: <?= e($plan["immediate_pickup_days"]) ?><br>
               Bill: GH₵ <?= e($plan["price"]) ?> monthly</p>
            <p><a class="button" href="order.php?plan_id=<?= $plan["plan_id"] ?>">Schedule an additional pick up</a></p>

            <!-- confirm() shows an "Are you sure?" box. Clicking Cancel stops the form. -->
            <form method="post" onsubmit="return confirm('Cancel your plan? Your regular pickups will stop.');">
                <input type="hidden" name="action" value="cancel">
                <button class="button button-danger" type="submit">Cancel my plan</button>
            </form>
        </section>
        <?php } else { ?>
        <p>You do not have a plan yet. Choose one below.</p>
        <?php } ?>

        <h2>Other plans</h2>
        <div class="plan-grid">
            <?php foreach ($allPlans as $p) {
                if ($plan && $p["plan_id"] == $plan["plan_id"]) continue; ?>
            <article class="plan">
                <h3><?= e($p["company_name"]) ?></h3>
                <p><?= e($p["description"]) ?></p>
                <p>Pick up days: <?= e($p["pickup_days"]) ?><br>
                   Pick up weeks: week <?= e($p["pickup_weeks"]) ?><br>
                   Immediate pick-up: <?= e($p["immediate_pickup_days"]) ?></p>
                <p><strong>GH₵ <?= e($p["price"]) ?></strong> monthly until cancellation</p>
                <!-- Goes to the payment page first. The plan starts after paying. -->
                <a class="button" href="pay_plan.php?plan_id=<?= $p["plan_id"] ?>"><?= $plan ? "Switch to " : "Choose " ?><?= e($p["company_name"]) ?></a>
            </article>
            <?php } ?>
        </div>

        <h2 class="spaced">Immediate pickup</h2>
        <div class="plan-grid">
            <?php foreach ($allPlans as $p) { ?>
            <article class="plan">
                <h3><?= e($p["company_name"]) ?></h3>
                <p>Available: <?= e($p["immediate_pickup_days"]) ?></p>
                <a class="button" href="order.php?plan_id=<?= $p["plan_id"] ?>">Order pick up</a>
            </article>
            <?php } ?>
        </div>
<?php include "footer.php"; ?>
