<?php
// Collector page: the company's details (areas, extra pickup days...) and its password.
$needRole = "collector";
$pageTitle = "Profile";
include "header.php";

$message = "";
$good = false;
$action = $_POST["action"] ?? "";

if ($action === "save_company") {
    $companyName  = trim($_POST["company_name"] ?? "");
    $phone        = trim($_POST["contact_phone"] ?? "");
    $contactEmail = trim($_POST["email"] ?? "");
    $areas        = trim($_POST["areas"] ?? "");
    $immediate    = trim($_POST["immediate_pickup_days"] ?? "");
    $description  = trim($_POST["description"] ?? "");

    if ($companyName == "" || $areas == "") {
        $message = "Please fill in the company name and the areas it covers.";
    } elseif (!preg_match("/^0\d{9}$/", $phone)) {
        $message = "Phone number must be 10 digits and start with 0, like 0302000001.";
    } elseif (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid contact email address.";
    } else {
        run($db, "UPDATE collection_companies SET company_name = ?, contact_phone = ?, email = ?, areas = ?, immediate_pickup_days = ?, description = ?
            WHERE user_id = ?", "ssssssi", $companyName, $phone, $contactEmail, $areas, $immediate, $description, $userId);
        // The login has the company name too (it is shown as "Hello ...!")
        run($db, "UPDATE users SET full_name = ? WHERE user_id = ?", "si", $companyName, $userId);
        $_SESSION["name"] = $companyName;
        $message = "Company details saved.";
        $good = true;
    }
}

if ($action === "change_password") {
    $message = changePassword($db, $userId, $_POST);
    if ($message == "") {
        $message = "Password changed.";
        $good = true;
    }
}

// Load after saving so the page shows the new values
$company = fetchAll($db, "SELECT * FROM collection_companies WHERE user_id = ?", "i", $userId)[0];
?>
        <h1>Profile</h1>
        <?php if ($message != "") { ?>
        <p class="form-message <?= $good ? "good" : "bad" ?>" role="alert"><?= e($message) ?></p>
        <?php } ?>

        <div class="narrow">
        <section class="panel">
            <h2>Company details</h2>
            <form method="post">
                <?= tokenField() ?>
                <input type="hidden" name="action" value="save_company">
                <label for="company_name">Company name</label>
                <input id="company_name" name="company_name" value="<?= e($company["company_name"]) ?>" maxlength="100" required>
                <label for="contact_phone">Phone number</label>
                <input id="contact_phone" name="contact_phone" type="tel" value="<?= e($company["contact_phone"]) ?>" maxlength="10" required>
                <label for="email">Contact email (shown to clients)</label>
                <input id="email" name="email" type="email" value="<?= e($company["email"]) ?>" maxlength="100" required>
                <label for="areas">Areas covered (separate with commas)</label>
                <input id="areas" name="areas" value="<?= e($company["areas"]) ?>" placeholder="Osu, Madina, East Legon" maxlength="255" required>
                <label for="immediate_pickup_days">Days for extra pickups</label>
                <input id="immediate_pickup_days" name="immediate_pickup_days" value="<?= e($company["immediate_pickup_days"]) ?>"
                    placeholder="Tue 10am-5pm, Fri 10am-4pm" maxlength="255">
                <p class="form-note">Clients can only order extra pickups on the days written here.</p>
                <label for="description">Short description</label>
                <textarea id="description" name="description" rows="3"><?= e($company["description"]) ?></textarea>
                <p><button class="button" type="submit">Save details</button></p>
            </form>
        </section>

        <?php include "password_form.php"; ?>
        </div>
<?php include "footer.php"; ?>
