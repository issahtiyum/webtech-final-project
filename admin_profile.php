<?php
// Admin page: change the admin's own password.
$needRole = "admin";
$pageTitle = "Profile";
include "header.php";

$message = "";
$good = false;

if (($_POST["action"] ?? "") === "change_password") {
    $message = changePassword($db, $userId, $_POST);
    if ($message == "") {
        $message = "Password changed.";
        $good = true;
    }
}
?>
        <h1>Profile</h1>
        <?php if ($message != "") { ?>
        <p class="form-message <?= $good ? "good" : "bad" ?>" role="alert"><?= e($message) ?></p>
        <?php } ?>

        <div class="narrow">
        <?php include "password_form.php"; ?>
        </div>
<?php include "footer.php"; ?>
