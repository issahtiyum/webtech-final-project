<?php
// The "Change password" box. profile.php, collector_profile.php and admin pages include it.
// changePassword() in db.php checks and saves what is typed here.
?>
        <section class="panel">
            <h2>Change password</h2>
            <form method="post">
                <?= tokenField() ?>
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
