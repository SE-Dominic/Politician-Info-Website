"use strict";

const logoutButton = document.getElementById("logoutButton");
const deleteAccountButton = document.getElementById("deleteAccountButton");
const accountActionMessage = document.getElementById("accountActionMessage");

function enableAccountActions() {
    if (!window.profileCsrfToken) {
        return;
    }
    logoutButton.disabled = false;
    deleteAccountButton.disabled = false;
}

function showAccountActionError(message) {
    accountActionMessage.textContent = message;
}

async function sendAccountAction(action) {
    logoutButton.disabled = true;
    deleteAccountButton.disabled = true;
    accountActionMessage.textContent = "";

    try {
        const response = await fetch("profile.php", {
            method: "POST",
            credentials: "same-origin",
            headers: {
                Accept: "application/json",
                "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
            },
            body: new URLSearchParams({
                action,
                csrf_token: window.profileCsrfToken,
            }),
        });
        const result = await response.json();
        if (!response.ok) {
            throw new Error(result.error || "The account request failed.");
        }
        window.location.replace("access.html");
    } catch (error) {
        showAccountActionError(error.message);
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

window.addEventListener("profile-session-ready", enableAccountActions);
enableAccountActions();
