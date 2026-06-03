/*
================================================================
   KHAYATI - Register Form Handling (js/register-page.js)
================================================================
*/

document.getElementById('register-form').addEventListener('submit', async function(e) {
    e.preventDefault();

    const username = document.getElementById('reg-username').value.trim();
    const fullname = document.getElementById('reg-fullname').value.trim();
    const email = document.getElementById('reg-email').value.trim();
    const phone = document.getElementById('reg-phone').value.trim();
    const shop = document.getElementById('reg-shop').value.trim();
    const city = document.getElementById('reg-city').value;
    const specialty = document.getElementById('reg-specialty').value.trim();
    const password = document.getElementById('reg-password').value.trim();
    const description = document.getElementById('reg-description').value.trim();

    // Client validations using global validation helpers
    if (!validerEmail(email)) {
        showToast("Please enter a valid email address.", "warning");
        return;
    }

    if (!validerMotDePasse(password)) {
        showToast("Password must be at least 6 characters long.", "warning");
        return;
    }

    if (!validerTelephone(phone)) {
        showToast("Please enter a valid phone number.", "warning");
        return;
    }

    try {
        showLoader();
        await apiInscription({
            username: username,
            fullname: fullname,
            email: email,
            phone: phone,
            shop: shop,
            city: city,
            specialty: specialty,
            password: password,
            description: description
        });
        hideLoader();

        showToast("Registration successful! Loading your workspace...", "success");
        
        setTimeout(() => {
            window.location.href = "dashboard.html";
        }, 1200);

    } catch (error) {
        hideLoader();
        showToast(error.message || "Account creation failed.", "danger");
    }
});
