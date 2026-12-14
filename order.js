// Place order page: "+ add another day" adds a date box and updates the total.
const addDayButton = document.querySelector("#add-day");
const dateList = document.querySelector("#date-list");
const total = document.querySelector("#total");
const fee = Number(total.dataset.fee);
const maxDays = 10; // order.php allows at most 10 dates

// The same date twice is only charged once (order.php skips repeats), so count each date once
function updateTotal() {
    const dates = [];
    for (const input of dateList.querySelectorAll("input")) {
        if (input.value && !dates.includes(input.value)) dates.push(input.value);
    }
    total.textContent = (fee * Math.max(dates.length, 1)).toFixed(2);
}

addDayButton.addEventListener("click", () => {
    const box = dateList.querySelector("input").cloneNode();
    box.value = "";
    box.removeAttribute("id");
    box.required = false;
    dateList.append(box);
    if (dateList.querySelectorAll("input").length >= maxDays) addDayButton.hidden = true;
});

dateList.addEventListener("change", updateTotal);
