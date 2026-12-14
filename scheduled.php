<?php
// The client's plan, other plans to switch to, and immediate pickups.
$needRole = "client";
$pageTitle = "Scheduled pickup";
include "header.php";

// "Cancel my plan" button
if (($_POST["action"] ?? "") === "cancel") {
    // Same as when switching plans: pickups from today on are cancelled and the plan ends yesterday
    $db->begin_transaction();
    cancelPlan($db, $userId, date("Y-m-d"));
    $db->commit();
    header("Location: scheduled.php?cancelled=1");
    exit;
}


$plan = activePlan($db, $userId);
// When there is no plan, the last plan, to say why it stopped:
// $expired = a month was not paid, $companyLeft = the admin removed the company
$expired = null;
$companyLeft = null;
if (!$plan) {
    $rows = fetchAll($db, "SELECT s.subscription_id, s.status, s.end_date, p.plan_id, p.plan_name, p.is_active,
            c.company_name, u.is_active AS company_active
        FROM subscriptions s
        JOIN collection_plans p ON p.plan_id = s.plan_id
        JOIN collection_companies c ON c.company_id = p.company_id
        JOIN users u ON u.user_id = c.user_id
        WHERE s.user_id = ? ORDER BY s.subscription_id DESC LIMIT 1", "i", $userId);
    if ($rows && !$rows[0]["company_active"]) {
        $companyLeft = $rows[0];
        // SUM() gives null when nothing was refunded, so "?? 0" turns that into 0
        $companyLeft["refunded"] = fetchAll($db, "SELECT SUM(amount) AS n FROM payments
            WHERE subscription_id = ? AND status = 'refunded'", "i", $companyLeft["subscription_id"])[0]["n"] ?? 0;
    } elseif ($rows && $rows[0]["status"] === "expired") {
        $expired = $rows[0];
    }
}
$allPlans = fetchAll($db, "SELECT p.*, c.company_name, c.immediate_pickup_days
    FROM collection_plans p JOIN collection_companies c ON c.company_id = p.company_id
    WHERE p.is_active = 1
    ORDER BY c.company_name");
// Extra pickups can be ordered from any company, with or without a plan
// (companies the admin removed are left out)
$companies = fetchAll($db, "SELECT c.company_id, c.company_name, c.immediate_pickup_days
    FROM collection_companies c JOIN users u ON u.user_id = c.user_id
    WHERE u.is_active = 1 ORDER BY c.company_name");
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
               Bill: GH₵ <?= e($plan["price"]) ?> monthly<br>
               Paid until: <?= date("l, jS F Y", strtotime($plan["end_date"])) ?></p>
            <?php if ($plan["is_active"]) { ?>
            <p><a class="button" href="pay_plan.php?plan_id=<?= $plan["plan_id"] ?>">Pay for next month</a>
               <a class="button button-light" href="order.php?company_id=<?= $plan["company_id"] ?>">Schedule an additional pick up</a></p>
            <?php } else { ?>
            <p class="form-note">The company no longer offers this plan. It stops after the last paid day. Choose another plan below.</p>
            <p><a class="button button-light" href="order.php?company_id=<?= $plan["company_id"] ?>">Schedule an additional pick up</a></p>
            <?php } ?>

            <!-- confirm() shows an "Are you sure?" box. Clicking Cancel stops the form. -->
            <form method="post" onsubmit="return confirm('Cancel your plan? Your regular pickups will stop.');">
                <?= tokenField() ?>
                <input type="hidden" name="action" value="cancel">
                <button class="button button-danger" type="submit">Cancel my plan</button>
            </form>
        </section>
        <?php } elseif ($companyLeft) { ?>
        <p class="form-message bad">Your plan <?= e($companyLeft["company_name"]) ?> · <?= e($companyLeft["plan_name"]) ?> ended on
           <?= date("l, jS F Y", strtotime($companyLeft["end_date"])) ?> because <?= e($companyLeft["company_name"]) ?> has left Nyansapo.
           <?php if ($companyLeft["refunded"] > 0) { ?>GH₵ <?= number_format($companyLeft["refunded"], 2) ?> was refunded to you.<?php } ?>
           Choose a new plan below.</p>
        <?php } elseif ($expired) { ?>
        <p>Your plan <?= e($expired["company_name"]) ?> · <?= e($expired["plan_name"]) ?> stopped on
           <?= date("l, jS F Y", strtotime($expired["end_date"])) ?> because the next month was not paid.</p>
        <?php if ($expired["is_active"]) { ?>
        <p><a class="button" href="pay_plan.php?plan_id=<?= $expired["plan_id"] ?>">Start it again</a></p>
        <?php } ?>
        <?php } else { ?>
        <p>You do not have a plan yet. Choose one below.</p>
        <?php } ?>

        <h2>Other plans</h2>
        <div class="plan-grid">
            <?php foreach ($allPlans as $p) {
                if ($plan && $p["plan_id"] == $plan["plan_id"]) continue; ?>
            <article class="plan">
                <h3><?= e($p["company_name"]) ?> · <?= e($p["plan_name"]) ?></h3>
                <p><?= e($p["description"]) ?></p>
                <p>Pick up days: <?= e($p["pickup_days"]) ?><br>
                   Pick up weeks: week <?= e($p["pickup_weeks"]) ?><br>
                   Immediate pick-up: <?= e($p["immediate_pickup_days"]) ?></p>
                <p><strong>GH₵ <?= e($p["price"]) ?></strong> per month, paid each month</p>
                <!-- Goes to the payment page first. The plan starts after paying. -->
                <a class="button" href="pay_plan.php?plan_id=<?= $p["plan_id"] ?>"><?= $plan ? "Switch to " : "Choose " ?><?= e($p["plan_name"]) ?></a>
            </article>
            <?php } ?>
        </div>

        <h2 class="spaced">Immediate pickup</h2>
        <div class="plan-grid">
            <?php foreach ($companies as $c) { ?>
            <article class="plan">
                <h3><?= e($c["company_name"]) ?></h3>
                <p>Available: <?= e($c["immediate_pickup_days"]) ?></p>
                <a class="button" href="order.php?company_id=<?= $c["company_id"] ?>">Order pick up</a>
            </article>
            <?php } ?>
        </div>
<?php include "footer.php"; ?>
