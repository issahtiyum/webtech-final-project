// Place order page: "+ add another day" adds a date box and updates the total.
const addDayButton = document.querySelector("#add-day");
const dateList = document.querySelector("#date-list");
const total = document.querySelector("#total");
const fee = Number(total.dataset.fee);

function updateTotal() {
    let days = 0;
    for (const input of dateList.querySelectorAll("input")) {
        if (input.value) days++;
    }
    total.textContent = (fee * Math.max(days, 1)).toFixed(2);
}

addDayButton.addEventListener("click", () => {
    const box = dateList.querySelector("input").cloneNode();
    box.value = "";
    box.removeAttribute("id");
    box.required = false;
    dateList.append(box);
});

dateList.addEventListener("change", updateTotal);
