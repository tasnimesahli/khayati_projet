/*
================================================================
   KHAYATI - Settings Handling (js/settings-page.js)
================================================================
*/

document.addEventListener('DOMContentLoaded', async function() {
    const connected = await securePrivatePage();
    if (!connected) return;

    // 1. Initialize dark mode switch state
    const isDark = document.documentElement.classList.contains('dark-theme');
    document.getElementById('dark-mode-toggle-switch').checked = isDark;

    // Dark mode switch listener
    document.getElementById('dark-mode-toggle-switch').addEventListener('change', function() {
        toggleTheme();
    });

    // Delete account form submit listener
    document.getElementById('delete-account-form').addEventListener('submit', deleteAccountSubmit);
});

async function deleteAccountSubmit(e) {
    e.preventDefault();

    const password = document.getElementById('delete-password-input').value.trim();

    if (!password) {
        showToast("Please enter your password to validate.", "warning");
        return;
    }

    if (!confirm("⚠️ This action is IRREVERSIBLE. Are you absolutely sure you want to close your workshop account?")) {
        return;
    }

    try {
        showLoader();
        const response = await apiSupprimerCompteTailleur(password);
        hideLoader();

        // Clear local session data
        deleteLocalTailor();
        
        // Hide delete account confirmation modal
        const modalEl = document.getElementById('deleteAccountModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        showToast(response.message || "Your account has been successfully deleted.", "success");
        
        setTimeout(() => {
            window.location.href = "home.html";
        }, 1500);

    } catch (error) {
        hideLoader();
        showToast(error.message || "Error during account deletion.", "danger");
    }
}

window.deleteAccountSubmit = deleteAccountSubmit;
