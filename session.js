// Changes the Login and Sign up links when someone is logged in.
const navLinks = document.querySelectorAll("#navigation a");

fetch("session.php")
    .then((response) => response.json())
    .then((data) => {
        if (!data.loggedIn) return;
        for (const link of navLinks) {
            if (link.getAttribute("href") === "login.html") {
                link.textContent = "Dashboard";
                link.href = "dashboard.php";
            }
            if (link.getAttribute("href") === "signup.html") {
                link.textContent = "Logout";
                link.href = "logout.php";
            }
        }
    })
    // If session.php cannot be reached, just keep the normal Login and Sign up links
    .catch(() => {});
