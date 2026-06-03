/*
================================================================
   KHAYATI - Login Form Handling (js/login-page.js)
================================================================
*/

document.getElementById('login-form').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const usernameInput = document.getElementById('login-username').value.trim();
    const passwordInput = document.getElementById('login-password').value.trim();

    if (!usernameInput || !passwordInput) {
        showToast("Please fill in all required fields.", "warning");
        return;
    }

    try {
        showLoader();
        await apiConnexion(usernameInput, passwordInput);
        hideLoader();

        showToast("Login successful! Loading your dashboard...", "success");
        
        setTimeout(() => {
            window.location.href = "dashboard.html";
        }, 1200);

    } catch (error) {
        hideLoader();
        showToast(error.message || "Login error. Please verify your credentials.", "danger");
    }
});
