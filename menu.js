// Mobile menu. Used on every page.
const menuButton = document.querySelector("#menu-button");
const navigation = document.querySelector("#navigation");
const smallScreen = window.matchMedia("(max-width: 640px)");

function showNavigation(isOpen) {
    navigation.hidden = !isOpen;
    menuButton.setAttribute("aria-expanded", String(isOpen));
}

function updateMenu() {
    menuButton.hidden = !smallScreen.matches;
    showNavigation(!smallScreen.matches);
}

menuButton.addEventListener("click", () => showNavigation(navigation.hidden));
navigation.addEventListener("click", (event) => {
    if (smallScreen.matches && event.target.closest("a")) {
        showNavigation(false);
        menuButton.focus();
    }
});
smallScreen.addEventListener("change", updateMenu);
updateMenu();
