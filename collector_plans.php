<?php
// Collector page: the company's monthly plans. Add a plan, change one, or remove one.
$needRole = "collector";
$pageTitle = "Plans";
include "header.php";

// $companyId (this collector's company) comes from header.php

$allDays = ["Mon", "Tue", "Wed", "Thu", "Fri", "Sat", "Sun"];
$allWeeks = ["1", "2", "3", "4"];
$wasteTypes = fetchAll($db, "SELECT waste_type_id, waste_name FROM types_of_waste");
$message = "";
$good = false;
$action = $_POST["action"] ?? "";

// ---------- "Remove" button ----------
// The plan is hidden, not deleted: clients on it keep the month they paid for,
// but nobody can choose it or pay for another month.
if ($action === "remove") {
    run($db, "UPDATE collection_plans SET is_active = 0 WHERE plan_id = ? AND company_id = ?", "ii", (int)$_POST["plan_id"], $companyId);
    header("Location: collector_plans.php?removed=1");
    exit;
}

// ---------- The plan form (add or change) ----------
// plan_id 0 means a new plan
$editId = (int)($_POST["plan_id"] ?? $_GET["edit"] ?? 0);
$form = ["plan_name" => "", "description" => "", "price" => "", "pickup_days" => "", "pickup_weeks" => "", "waste_type_id" => 0];
if ($editId != 0) {
    // "AND company_id = ?" stops a company changing another company's plan
    $found = fetchAll($db, "SELECT * FROM collection_plans WHERE plan_id = ? AND company_id = ? AND is_active = 1", "ii", $editId, $companyId);
    if (!$found) {
        header("Location: collector_plans.php");
        exit;
    }
    $form = $found[0];
}

if ($action === "save") {
    // The ticked boxes come as lists, e.g. pickup_days[] = Mon, Thu. Keep only real days and weeks.
    $days = array_intersect($allDays, $_POST["pickup_days"] ?? []);
    $weeks = array_intersect($allWeeks, $_POST["pickup_weeks"] ?? []);
    $form = [
        "plan_name" => trim($_POST["plan_name"] ?? ""),
        "description" => trim($_POST["description"] ?? ""),
        "price" => trim($_POST["price"] ?? ""),
        "pickup_days" => implode(", ", $days),
        "pickup_weeks" => implode(", ", $weeks),
        "waste_type_id" => (int)($_POST["waste_type_id"] ?? 0)
    ];
    $validWaste = fetchAll($db, "SELECT waste_type_id FROM types_of_waste WHERE waste_type_id = ?", "i", $form["waste_type_id"]);

    if ($form["plan_name"] == "") {
        $message = "Enter a name for the plan.";
    } elseif (!is_numeric($form["price"]) || $form["price"] <= 0) {
        $message = "Enter a monthly price above 0.";
    } elseif (count($days) == 0 || count($weeks) == 0) {
        $message = "Tick at least one pickup day and one week.";
    } elseif (!$validWaste) {
        $message = "Choose the type of waste the plan collects.";
    } elseif ($editId == 0) {
        run($db, "INSERT INTO collection_plans (company_id, plan_name, description, price, pickup_days, pickup_weeks, waste_type_id)
            VALUES (?, ?, ?, ?, ?, ?, ?)", "issdssi", $companyId, $form["plan_name"], $form["description"], $form["price"],
            $form["pickup_days"], $form["pickup_weeks"], $form["waste_type_id"]);
        header("Location: collector_plans.php?saved=1");
        exit;
    } else {
        run($db, "UPDATE collection_plans SET plan_name = ?, description = ?, price = ?, pickup_days = ?, pickup_weeks = ?, waste_type_id = ?
            WHERE plan_id = ? AND company_id = ?", "ssdssiii", $form["plan_name"], $form["description"], $form["price"],
            $form["pickup_days"], $form["pickup_weeks"], $form["waste_type_id"], $editId, $companyId);
        header("Location: collector_plans.php?saved=1");
        exit;
    }
}

// The company's plans, with how many clients are on each one
$plans = fetchAll($db, "SELECT p.*, w.waste_name, COUNT(s.subscription_id) AS subscribers
    FROM collection_plans p
    JOIN types_of_waste w ON w.waste_type_id = p.waste_type_id
    LEFT JOIN subscriptions s ON s.plan_id = p.plan_id AND s.status = 'active'
    WHERE p.company_id = ? AND p.is_active = 1
    GROUP BY p.plan_id
    ORDER BY p.plan_name", "i", $companyId);

// Turn "Mon, Thu" back into a list, to tick the right boxes in the form
$tickedDays = array_map("trim", explode(",", $form["pickup_days"]));
$tickedWeeks = array_map("trim", explode(",", $form["pickup_weeks"]));
?>
        <h1 class="center">Your plans</h1>
        <p class="intro center">Clients choose one of these plans and pay monthly. Their regular pickups then appear in your schedule.</p>

        <?php if (isset($_GET["saved"])) { ?>
        <p class="form-message good">The plan has been saved.</p>
        <?php } ?>
        <?php if (isset($_GET["removed"])) { ?>
        <p class="form-message good">The plan has been removed. Clients already on it keep the month they paid for.</p>
        <?php } ?>

        <div class="plan-grid">
            <?php if (count($plans) == 0) { ?>
            <p>You have no plans yet. Add one below so clients can find you.</p>
            <?php } ?>
            <?php foreach ($plans as $p) { ?>
            <article class="plan">
                <h3><?= e($p["plan_name"]) ?></h3>
                <p><?= e($p["description"]) ?></p>
                <p>Pick up days: <?= e($p["pickup_days"]) ?><br>
                   Pick up weeks: week <?= e($p["pickup_weeks"]) ?><br>
                   Waste: <?= e($p["waste_name"]) ?><br>
                   Clients on this plan: <?= $p["subscribers"] ?></p>
                <p><strong>GH₵ <?= e($p["price"]) ?></strong> monthly</p>
                <!-- confirm() shows an "Are you sure?" box. Clicking Cancel stops the form. -->
                <form method="post" class="inline-form" onsubmit="return confirm('Remove this plan? Nobody new can choose it.');">
                    <?= tokenField() ?>
                    <a class="button button-small" href="collector_plans.php?edit=<?= $p["plan_id"] ?>">Change</a>
                    <input type="hidden" name="action" value="remove">
                    <input type="hidden" name="plan_id" value="<?= $p["plan_id"] ?>">
                    <button class="button button-small button-danger" type="submit">Remove</button>
                </form>
            </article>
            <?php } ?>
        </div>

        <div class="narrow">
            <form method="post" class="panel spaced">
                <?= tokenField() ?>
                <h2><?= $editId == 0 ? "Add a plan" : "Change " . e($form["plan_name"]) ?></h2>
                <?php if ($message != "") { ?>
                <p class="form-message bad" role="alert"><?= e($message) ?></p>
                <?php } ?>
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="plan_id" value="<?= $editId ?>">

                <label for="plan_name">Plan name</label>
                <input id="plan_name" name="plan_name" maxlength="100" value="<?= e($form["plan_name"]) ?>" required>

                <label for="description">Short description</label>
                <textarea id="description" name="description" rows="3"><?= e($form["description"]) ?></textarea>

                <label for="price">Monthly price (GH₵)</label>
                <input id="price" name="price" type="number" min="1" step="0.01" value="<?= e($form["price"]) ?>" required>

                <label for="waste_type_id">Type of waste</label>
                <select id="waste_type_id" name="waste_type_id" required>
                    <?php foreach ($wasteTypes as $w) { ?>
                    <option value="<?= $w["waste_type_id"] ?>"<?= $w["waste_type_id"] == $form["waste_type_id"] ? " selected" : "" ?>><?= e($w["waste_name"]) ?></option>
                    <?php } ?>
                </select>

                <p><strong>Pickup days</strong></p>
                <div class="check-row">
                    <?php foreach ($allDays as $d) { ?>
                    <label class="pay-choice"><input type="checkbox" name="pickup_days[]" value="<?= $d ?>"<?= in_array($d, $tickedDays) ? " checked" : "" ?>> <?= $d ?></label>
                    <?php } ?>
                </div>

                <p><strong>Weeks of the month</strong> (week 1 = days 1-7, week 2 = days 8-14...). Tick all four for every week.</p>
                <div class="check-row">
                    <?php foreach ($allWeeks as $w) { ?>
                    <label class="pay-choice"><input type="checkbox" name="pickup_weeks[]" value="<?= $w ?>"<?= in_array($w, $tickedWeeks) ? " checked" : "" ?>> Week <?= $w ?></label>
                    <?php } ?>
                </div>

                <?php if ($editId != 0) { ?>
                <p class="form-note">Changes apply from each client's next paid month. Pickups already planned stay as they are.</p>
                <?php } ?>
                <p>
                    <button class="button" type="submit"><?= $editId == 0 ? "Add plan" : "Save changes" ?></button>
                    <?php if ($editId != 0) { ?><a class="text-link" href="collector_plans.php">Cancel</a><?php } ?>
                </p>
            </form>
        </div>
<?php include "footer.php"; ?>
