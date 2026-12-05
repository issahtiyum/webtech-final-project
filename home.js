// Sample data for the static site. Later, PHP can load these plans from MySQL.
const plans = [
    { name: "Sample Weekly Plan", areas: ["osu", "east legon"], frequency: "Weekly", waste: "Household waste", price: "GH₵ 120 / month" },
    { name: "Sample Recycling Plan", areas: ["osu", "madina"], frequency: "Every two weeks", waste: "Sorted recyclables", price: "GH₵ 60 / month" },
    { name: "Sample Single Pickup", areas: ["east legon", "madina"], frequency: "One-time", waste: "Household waste", price: "GH₵ 45 / pickup" }
];

const areaForm = document.querySelector("#availability");
const areaInput = document.querySelector("#area");
const results = document.querySelector("#results");
const resultStatus = document.querySelector("#result-status");
const planList = document.querySelector("#plan-list");
const pickupForm = document.querySelector("#pickup-form");
const pickupTitle = document.querySelector("#pickup-title");
const pickupDate = document.querySelector("#pickup-date");
let selectedPlan = null;

// Use today's local date so users can only preview today or a future date.
const today = new Date();
const month = String(today.getMonth() + 1).padStart(2, "0");
const day = String(today.getDate()).padStart(2, "0");
pickupDate.min = `${today.getFullYear()}-${month}-${day}`;

function createPlanCard(plan) {
    const card = document.createElement("article");
    card.className = "plan";

    const title = document.createElement("h3");
    title.textContent = plan.name;

    const details = document.createElement("p");
    details.textContent = `${plan.frequency} · ${plan.waste} · ${plan.price}`;

    const button = document.createElement("button");
    button.type = "button";
    button.className = "button";
    button.textContent = "Choose plan";
    button.setAttribute("aria-label", `Choose ${plan.name}`);
    button.addEventListener("click", () => {
        selectedPlan = plan;
        pickupForm.reset();
        pickupTitle.textContent = `Preview a pickup for ${plan.name}`;
        pickupForm.hidden = false;
        pickupTitle.focus();
    });

    card.append(title, details, button);
    return card;
}

areaInput.addEventListener("input", () => areaInput.setCustomValidity(""));

areaForm.addEventListener("submit", (event) => {
    event.preventDefault();
    const area = areaInput.value.trim().replace(/\s+/g, " ");

    if (!area) {
        areaInput.setCustomValidity("Enter your neighbourhood.");
        areaInput.reportValidity();
        return;
    }

    const matches = plans.filter((plan) => plan.areas.includes(area.toLowerCase()));
    pickupForm.hidden = true;
    selectedPlan = null;
    planList.replaceChildren(...matches.map(createPlanCard));
    results.hidden = false;

    if (matches.length) {
        resultStatus.textContent = `Sample plans for ${area}. Prices and coverage are illustrative.`;
    } else {
        resultStatus.textContent = `No sample plans for ${area}. Try Osu, East Legon, or Madina.`;
    }

    results.scrollIntoView();
});

pickupForm.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!selectedPlan) return;

    const [year, month, day] = pickupDate.value.split("-").map(Number);
    const date = new Date(year, month - 1, day);
    const dateLabel = date.toLocaleDateString("en-GH", { dateStyle: "long" });

    resultStatus.textContent =
        `Preview only. ${selectedPlan.name} for ${dateLabel}. No booking was placed.`;
    resultStatus.scrollIntoView();
});
