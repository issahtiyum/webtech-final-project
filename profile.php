<?php
// Profile: edit details, manage saved locations, change password.
$needRole = "client";
$pageTitle = "Profile";
include "header.php";

$message = "";
$good = false;
$action = $_POST["action"] ?? "";

if ($action === "save_profile") {
    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $taken = fetchAll($db, "SELECT user_id FROM users WHERE email = ? AND user_id != ?", "si", $email, $userId);

    if ($name == "") {
        $message = "Enter your name.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Enter a valid email address.";
    } elseif (!preg_match("/^0\d{9}$/", $phone)) {
        $message = "Phone number must be 10 digits and start with 0, like 0201234567.";
    } elseif ($taken) {
        $message = "That email is used by another account.";
    } else {
        run($db, "UPDATE users SET full_name = ?, email = ?, phone = ? WHERE user_id = ?", "sssi", $name, $email, $phone, $userId);
        $_SESSION["name"] = $name;
        $message = "Profile saved.";
        $good = true;
    }
}

if ($action === "update_location" || $action === "add_location") {
    $house = trim($_POST["house_number"] ?? "");
    $street = trim($_POST["street"] ?? "");
    $city = trim($_POST["city"] ?? "");
    $region = trim($_POST["region"] ?? "");
    $address = $house . " " . $street . ", " . $city . ", " . $region;

    if ($house == "" || $street == "" || $city == "" || $region == "") {
        $message = "Please fill in every address field.";
    } elseif ($action === "update_location") {
        // "AND user_id = ?" stops anyone changing another person's address
        run($db, "UPDATE location_address SET address = ?, area = ?, house_number = ?, street = ?, city = ?, region = ?
            WHERE address_id = ? AND user_id = ?", "ssssssii", $address, $city, $house, $street, $city, $region, (int)$_POST["address_id"], $userId);
        $message = "Location saved.";
        $good = true;
    } else {
        run($db, "INSERT INTO location_address (user_id, address, area, house_number, street, city, region) VALUES (?, ?, ?, ?, ?, ?, ?)",
            "issssss", $userId, $address, $city, $house, $street, $city, $region);
        $message = "Location added.";
        $good = true;
    }
}

if ($action === "change_password") {
    $old = $_POST["old_password"] ?? "";
    $new = $_POST["new_password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";
    $row = fetchAll($db, "SELECT password FROM users WHERE user_id = ?", "i", $userId)[0];

    if (!password_verify($old, $row["password"])) {
        $message = "Your old password is wrong.";
    } elseif (strlen($new) < 8) {
        $message = "New password must be at least 8 characters.";
    } elseif ($new !== $confirm) {
        $message = "The two new passwords do not match.";
    } else {
        run($db, "UPDATE users SET password = ? WHERE user_id = ?", "si", password_hash($new, PASSWORD_DEFAULT), $userId);
        $message = "Password changed.";
        $good = true;
    }
}

// Load after saving so the page shows the new values
$me = fetchAll($db, "SELECT full_name, email, phone FROM users WHERE user_id = ?", "i", $userId)[0];
$locations = fetchAll($db, "SELECT * FROM location_address WHERE user_id = ? ORDER BY address_id", "i", $userId);
?>
        <h1>Profile</h1>
        <?php if ($message != "") { ?>
        <p class="form-message <?= $good ? "good" : "bad" ?>" role="alert"><?= e($message) ?></p>
        <?php } ?>

        <div class="narrow">
        <section class="panel">
            <h2>Your details</h2>
            <form method="post">
                <input type="hidden" name="action" value="save_profile">
                <label for="full_name">Full name</label>
                <input id="full_name" name="full_name" value="<?= e($me["full_name"]) ?>" maxlength="100" required>
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="<?= e($me["email"]) ?>" maxlength="100" required>
                <label for="phone">Phone number</label>
                <input id="phone" name="phone" type="tel" value="<?= e($me["phone"]) ?>" maxlength="10" required>
                <p><button class="button" type="submit">Save details</button></p>
            </form>
        </section>

        <section class="panel">
            <h2>Saved locations</h2>
            <?php foreach ($locations as $i => $l) { ?>
            <form method="post" class="location-form">
                <input type="hidden" name="action" value="update_location">
                <input type="hidden" name="address_id" value="<?= $l["address_id"] ?>">
                <h3><?= $i == 0 ? "Default location" : "Location " . ($i + 1) ?></h3>
                <div class="field-row">
                    <div>
                        <label>House number</label>
                        <input name="house_number" value="<?= e($l["house_number"]) ?>" maxlength="20" required>
                    </div>
                    <div>
                        <label>Street</label>
                        <input name="street" value="<?= e($l["street"]) ?>" maxlength="100" required>
                    </div>
                </div>
                <div class="field-row">
                    <div>
                        <label>Town</label>
                        <input name="city" value="<?= e($l["city"]) ?>" maxlength="60" required>
                    </div>
                    <div>
                        <label>Region</label>
                        <input name="region" value="<?= e($l["region"]) ?>" maxlength="60" required>
                    </div>
                </div>
                <p><button class="button button-small" type="submit">Save location</button></p>
            </form>
            <?php } ?>

            <details class="add-location">
                <summary>+ add another location</summary>
                <form method="post">
                    <input type="hidden" name="action" value="add_location">
                    <div class="field-row">
                        <div>
                            <label for="new_house">House number</label>
                            <input id="new_house" name="house_number" maxlength="20" required>
                        </div>
                        <div>
                            <label for="new_street">Street</label>
                            <input id="new_street" name="street" maxlength="100" required>
                        </div>
                    </div>
                    <div class="field-row">
                        <div>
                            <label for="new_city">Town</label>
                            <input id="new_city" name="city" maxlength="60" required>
                        </div>
                        <div>
                            <label for="new_region">Region</label>
                            <input id="new_region" name="region" maxlength="60" required>
                        </div>
                    </div>
                    <p><button class="button button-small" type="submit">Add location</button></p>
                </form>
            </details>
        </section>

        <section class="panel">
            <h2>Change password</h2>
            <form method="post">
                <input type="hidden" name="action" value="change_password">
                <label for="old_password">Old password</label>
                <input id="old_password" name="old_password" type="password" autocomplete="current-password" required>
                <label for="new_password">New password</label>
                <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" required>
                <label for="confirm_password">Confirm new password</label>
                <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" required>
                <p><button class="button" type="submit">Reset password</button></p>
            </form>
        </section>
        </div>
<?php include "footer.php"; ?>
