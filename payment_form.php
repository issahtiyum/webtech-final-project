<?php
// The "how do you want to pay?" part of a form. order.php and pay_plan.php include it
// inside their own <form>. checkPayment() in db.php checks what is typed here.
// payment.js shows only the boxes for the method that is chosen.
// The boxes are not "required" in the HTML: without JavaScript both groups show, and the
// browser would block the form until both were filled. checkPayment() checks them instead.
$chosen = $_POST["pay_method"] ?? "momo";
?>
<h3>How do you want to pay?</h3>
<div class="pay-choices">
    <label class="pay-choice">
        <input type="radio" name="pay_method" value="momo"<?= $chosen === "momo" ? " checked" : "" ?>> Mobile money
    </label>
    <label class="pay-choice">
        <input type="radio" name="pay_method" value="card"<?= $chosen === "card" ? " checked" : "" ?>> Card
    </label>
</div>

<!-- Mobile money boxes -->
<fieldset id="momo-fields" class="pay-fields">
    <label for="momo_network">Network</label>
    <select id="momo_network" name="momo_network">
        <?php foreach (["MTN MoMo", "Telecel Cash", "AirtelTigo Money"] as $network) { ?>
        <option<?= ($_POST["momo_network"] ?? "") === $network ? " selected" : "" ?>><?= $network ?></option>
        <?php } ?>
    </select>

    <label for="momo_number">Mobile money number</label>
    <input id="momo_number" name="momo_number" type="tel" placeholder="0241234567" maxlength="10"
        value="<?= e($_POST["momo_number"] ?? "") ?>">

    <label for="momo_name">Name on the account</label>
    <input id="momo_name" name="momo_name" value="<?= e($_POST["momo_name"] ?? "") ?>">
    <p class="form-note">You will get a prompt on your phone to approve the payment.</p>
</fieldset>

<!-- Card boxes -->
<fieldset id="card-fields" class="pay-fields">
    <label for="card_name">Name on card</label>
    <input id="card_name" name="card_name" autocomplete="cc-name">

    <label for="card_number">Card number</label>
    <input id="card_number" name="card_number" inputmode="numeric" autocomplete="cc-number" maxlength="23">

    <div class="field-row">
        <div>
            <label for="expiry">Expiry date</label>
            <input id="expiry" name="expiry" placeholder="MM / YY" autocomplete="cc-exp" maxlength="7">
        </div>
        <div>
            <label for="cvv">Security code</label>
            <input id="cvv" name="cvv" type="password" inputmode="numeric" autocomplete="cc-csc" maxlength="4">
        </div>
    </div>

    <label for="zip">Zip / Postal code</label>
    <input id="zip" name="zip" autocomplete="postal-code">
</fieldset>

<script src="payment.js" defer></script>
