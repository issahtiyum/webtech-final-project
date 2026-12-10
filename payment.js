// Payment form: show the mobile money boxes OR the card boxes, never both.
// A disabled <fieldset> is skipped by the browser, so its "required" boxes do not block the form.
const momoFields = document.querySelector("#momo-fields");
const cardFields = document.querySelector("#card-fields");
const methodChoices = document.querySelectorAll("input[name=pay_method]");

function showChosenMethod() {
    const chosen = document.querySelector("input[name=pay_method]:checked").value;

    momoFields.hidden = chosen !== "momo";
    momoFields.disabled = chosen !== "momo";

    cardFields.hidden = chosen !== "card";
    cardFields.disabled = chosen !== "card";
}

for (const choice of methodChoices) {
    choice.addEventListener("change", showChosenMethod);
}
showChosenMethod();
