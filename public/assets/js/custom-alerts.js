/**
 * Custom Alert System
 * An aesthetic replacement for standard browser alerts.
 * Centered on screen with smooth animations.
 */

// Create the overlay container dynamically on load
document.addEventListener("DOMContentLoaded", () => {
    if (!document.getElementById("custom-alert-overlay")) {
        const overlay = document.createElement("div");
        overlay.id = "custom-alert-overlay";
        overlay.innerHTML = `
            <div class="custom-alert-box">
                <div class="custom-alert-icon info"><i class="bi bi-info-circle"></i></div>
                <h3 class="custom-alert-title">Alert</h3>
                <p class="custom-alert-message"></p>
                <button class="custom-alert-btn" id="custom-alert-ok-btn">OK</button>
            </div>
        `;
        document.body.appendChild(overlay);

        // Bind click event
        document.getElementById("custom-alert-ok-btn").addEventListener("click", () => {
            closeCustomAlert();
        });

        // Close on escape key
        document.addEventListener('keydown', function (event) {
            if (event.key === "Escape") {
                closeCustomAlert();
            }
        });
    }
});

let alertQueue = [];
let isAlertOpen = false;

window.showCustomAlert = function (title, message, type = 'info', callback = null) {
    if (isAlertOpen) {
        alertQueue.push({ title, message, type, callback });
        return;
    }

    const overlay = document.getElementById("custom-alert-overlay");
    const iconEl = overlay.querySelector(".custom-alert-icon");
    const titleEl = overlay.querySelector(".custom-alert-title");
    const msgEl = overlay.querySelector(".custom-alert-message");
    const btnEl = overlay.querySelector(".custom-alert-btn");

    // Set Content
    titleEl.textContent = title || 'Alert';
    msgEl.textContent = message;

    // Set Icon
    iconEl.className = "custom-alert-icon " + type;
    let iconClass = "bi-info-circle";
    if (type === 'success') iconClass = "bi-check-circle-fill";
    if (type === 'error') iconClass = "bi-x-circle-fill";
    if (type === 'warning') iconClass = "bi-exclamation-triangle-fill";

    iconEl.innerHTML = `<i class="bi ${iconClass}"></i>`;

    // Show
    overlay.classList.add("show");
    overlay.style.visibility = "visible"; // Ensure visibility
    overlay.style.opacity = "1";
    isAlertOpen = true;

    // We store the callback in a global variable to be executed when the alert closes
    window.currentAlertCallback = callback;

};

window.closeCustomAlert = function () {
    const overlay = document.getElementById("custom-alert-overlay");
    overlay.classList.remove("show");

    // Wait for animation to finish before hiding completely
    setTimeout(() => {
        overlay.style.visibility = "hidden";
        overlay.style.opacity = "0";
        isAlertOpen = false;

        // Execute callback if exists
        if (window.currentAlertCallback) {
            const cb = window.currentAlertCallback;
            window.currentAlertCallback = null;
            cb();
        }

        // Process Queue
        if (alertQueue.length > 0) {
            const next = alertQueue.shift();
            showCustomAlert(next.title, next.message, next.type, next.callback);
        }
    }, 300);
};

// Override native alert
// Store original just in case
window.originalAlert = window.alert;

window.alert = function (message) {
    // Determine type based on message content keywords (simple heuristic)
    let type = 'info';
    let title = 'Alert';

    const lowerMsg = String(message).toLowerCase();

    if (lowerMsg.includes('error') || lowerMsg.includes('fail') || lowerMsg.includes('denied')) {
        type = 'error';
        title = 'Error';
    } else if (lowerMsg.includes('success') || lowerMsg.includes('saved') || lowerMsg.includes('done')) {
        type = 'success';
        title = 'Success';
    } else if (lowerMsg.includes('warning') || lowerMsg.includes('caution') || lowerMsg.includes('confirm')) {
        type = 'warning';
        title = 'Warning';
    }

    showCustomAlert(title, message, type);
};
