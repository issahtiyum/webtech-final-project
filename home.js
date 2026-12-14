// The plans now come from MySQL through get_plans.php.

const areaForm = document.querySelector("#availability");
const areaInput = document.querySelector("#area");
const results = document.querySelector("#results");
const resultStatus = document.querySelector("#result-status");
const planList = document.querySelector("#plan-list");
const pickupForm = document.querySelector("#pickup-form");
const pickupTitle = document.querySelector("#pickup-title");
const pickupDate = document.querySelector("#pickup-date");
let selectedPlan = null;

// Use today's local date so users can only pick today or a future date.
const today = new Date();
const month = String(today.getMonth() + 1).padStart(2, "0");
const day = String(today.getDate()).padStart(2, "0");
pickupDate.min = `${today.getFullYear()}-${month}-${day}`;

function createPlanCard(plan) {
    const card = document.createElement("article");
    card.className = "plan";

    const title = document.createElement("h3");
    title.textContent = plan.plan_name;

    const details = document.createElement("p");
    details.textContent = `${plan.company_name} · Pickup: ${plan.pickup_days} · GH₵ ${plan.price} / month`;

    const button = document.createElement("button");
    button.type = "button";
    button.className = "button";
    button.textContent = "Choose plan";
    button.setAttribute("aria-label", `Choose ${plan.plan_name}`);
    button.addEventListener("click", () => {
        selectedPlan = plan;
        pickupForm.reset();
        pickupTitle.textContent = `Start ${plan.plan_name}`;
        pickupForm.hidden = false;
        pickupTitle.focus();
    });

    card.append(title, details, button);
    return card;
}

areaInput.addEventListener("input", () => areaInput.setCustomValidity(""));

areaForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    const area = areaInput.value.trim().replace(/\s+/g, " ");

    if (!area) {
        areaInput.setCustomValidity("Enter your neighbourhood.");
        areaInput.reportValidity();
        return;
    }

    // If the server cannot be reached or sends back an error, say so instead of doing nothing
    let matches;
    try {
        const response = await fetch("get_plans.php?area=" + encodeURIComponent(area));
        if (!response.ok) throw new Error("Server error");
        const data = await response.json();
        matches = data.plans;
    } catch (error) {
        results.hidden = false;
        planList.replaceChildren();
        resultStatus.textContent = "Sorry, we could not load the plans. Please try again.";
        return;
    }
    pickupForm.hidden = true;
    selectedPlan = null;
    planList.replaceChildren(...matches.map(createPlanCard));
    results.hidden = false;

    if (matches.length) {
        resultStatus.textContent = `${matches.length} plan(s) available in ${area}.`;
    } else {
        resultStatus.textContent = `No plans in ${area} yet. Try Osu, East Legon, or Madina.`;
    }

    results.scrollIntoView();
});

pickupForm.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (!selectedPlan) return;

    // Send the choice to subscribe.php, which checks it and tells us where to pay.
    const formData = new FormData();
    formData.append("plan_id", selectedPlan.plan_id);
    formData.append("start_date", pickupDate.value);
    let data;
    try {
        const response = await fetch("subscribe.php", { method: "POST", body: formData });
        if (!response.ok) throw new Error("Server error");
        data = await response.json();
    } catch (error) {
        resultStatus.textContent = "Sorry, something went wrong. Please try again.";
        return;
    }

    resultStatus.textContent = data.message;
    resultStatus.scrollIntoView();

    // The choice is fine: go to the payment page. The plan starts after paying.
    if (data.ok) window.location.href = data.goTo;
});
