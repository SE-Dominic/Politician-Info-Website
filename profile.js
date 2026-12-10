"use strict";

const logoutButton = document.getElementById("logoutButton");
const deleteAccountButton = document.getElementById("deleteAccountButton");
const accountActionMessage = document.getElementById("accountActionMessage");
let csrfToken = "";

function showAccountMessage(message) {
    accountActionMessage.textContent = message;
}

async function readAccountResponse(response) {
    const result = await response.json();
    if (!response.ok) {
        throw new Error(result.error || "The account request failed.");
    }
    return result;
}

async function sendAccountAction(action) {
    logoutButton.disabled = true;
    deleteAccountButton.disabled = true;
    showAccountMessage("");

    try {
        const response = await fetch("profile.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
            },
            body: new URLSearchParams({ action, csrf_token: csrfToken }),
        });
        await readAccountResponse(response);
        window.location.replace("access.html");
    } catch (error) {
        showAccountMessage(error.message);
        logoutButton.disabled = false;
        deleteAccountButton.disabled = false;
    }
}

logoutButton.addEventListener("click", () => sendAccountAction("logout"));

deleteAccountButton.addEventListener("click", () => {
    const confirmed = window.confirm(
        "Permanently delete your account? This action cannot be undone."
    );
    if (confirmed) {
        sendAccountAction("delete_account");
    }
});

fetch("profile.php", {
    credentials: "same-origin",
    headers: { Accept: "application/json" },
})
    .then(readAccountResponse)
    .then((result) => {
        if (typeof result.csrf_token !== "string" || result.csrf_token === "") {
            throw new Error("Unable to initialize account actions. Reload the page and try again.");
        }
        csrfToken = result.csrf_token;
        logoutButton.disabled = false;
        deleteAccountButton.disabled = false;
    })
    .catch((error) => showAccountMessage(error.message));
