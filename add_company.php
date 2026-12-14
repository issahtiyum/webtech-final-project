<?php
// Admin page: add a new collection company.
// A company is two rows: a login in "users" (role = collector) and a profile in "collection_companies".
$needRole = "admin";
$pageTitle = "Add company";
include "header.php";

$message = "";

// Start with empty boxes. If the form has an error, they keep what the admin typed.
$companyName  = trim($_POST["company_name"] ?? "");
$email        = trim($_POST["email"] ?? "");
$phone        = trim($_POST["phone"] ?? "");
$contactEmail = trim($_POST["contact_email"] ?? "");
$areas        = trim($_POST["areas"] ?? "");
$immediate    = trim($_POST["immediate_pickup_days"] ?? "");
$description  = trim($_POST["description"] ?? "");
$password     = $_POST["password"] ?? "";
$confirm      = $_POST["confirm_password"] ?? "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Is the login email already used?
    $taken = fetchAll($db, "SELECT user_id FROM users WHERE email = ?", "s", $email);

    if ($companyName == "" || $areas == "") {
        $message = "Please fill in the company name and the areas it covers.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid login email address.";
    } elseif ($contactEmail != "" && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid contact email address, or leave it empty.";
    } elseif (!preg_match("/^0\d{9}$/", $phone)) {
        $message = "Phone number must be 10 digits and start with 0, like 0302000001.";
    } elseif ($taken) {
        $message = "That login email is already used by another account.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } elseif ($password !== $confirm) {
        $message = "The two passwords do not match.";
    } else {
        // No contact email given? Use the login email.
        if ($contactEmail == "") $contactEmail = $email;

        // 1. The login, so the company can sign in on login.html
        // (the login and the profile are saved together: if one fails, neither is kept)
        $db->begin_transaction();
        $hash = password_hash($password, PASSWORD_DEFAULT);
        run($db, "INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, 'collector')",
            "ssss", $companyName, $email, $phone, $hash);
        $newUserId = $db->insert_id;

        // 2. The company profile, linked to that login
        run($db, "INSERT INTO collection_companies (user_id, company_name, contact_phone, email, description, areas, immediate_pickup_days)
            VALUES (?, ?, ?, ?, ?, ?, ?)", "issssss", $newUserId, $companyName, $phone, $contactEmail, $description, $areas, $immediate);
        $db->commit();

        header("Location: dashboard.php?added=1");
        exit;
    }
}
?>
        <div class="narrow">
            <h1>Add a company</h1>
            <p class="intro">Fill in the details of the collection company. It will be able to log in with the email and password below.</p>

            <?php if ($message != "") { ?>
            <p class="form-message bad"><?= e($message) ?></p>
            <?php } ?>

            <form method="post" class="panel">
                <?= tokenField() ?>
                <h2>Company details</h2>

                <label for="company_name">Company name</label>
                <input id="company_name" name="company_name" maxlength="100" value="<?= e($companyName) ?>" required>

                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" placeholder="0302000001" maxlength="10" value="<?= e($phone) ?>" required>

                <label for="contact_email">Contact email (shown to clients, optional)</label>
                <input id="contact_email" name="contact_email" type="email" placeholder="hello@company.com" maxlength="100" value="<?= e($contactEmail) ?>">

                <label for="areas">Areas covered (separate with commas)</label>
                <input id="areas" name="areas" placeholder="Osu, Madina, East Legon" maxlength="255" value="<?= e($areas) ?>" required>

                <label for="immediate_pickup_days">Days for extra pickups (optional, the company can change it later)</label>
                <input id="immediate_pickup_days" name="immediate_pickup_days" placeholder="Tue 10am-5pm, Fri 10am-4pm" maxlength="255" value="<?= e($immediate) ?>">

                <label for="description">Short description</label>
                <textarea id="description" name="description" rows="3" placeholder="What does this company do?"><?= e($description) ?></textarea>

                <h2 class="spaced">Login details</h2>

                <label for="email">Login email</label>
                <input id="email" name="email" type="email" placeholder="company@nyansapo.com" maxlength="100" value="<?= e($email) ?>" required>

                <label for="password">Password</label>
                <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" required>

                <label for="confirm_password">Confirm password</label>
                <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>

                <p>
                    <button class="button" type="submit">Add company</button>
                    <a class="text-link" href="dashboard.php">Cancel</a>
                </p>
            </form>
        </div>
<?php include "footer.php"; ?>
