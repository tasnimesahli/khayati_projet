/*
================================================================
   KHAYATI - Frontend Form Validation Helpers (js/validation.js)
================================================================
*/

window.KHAYATI_VALIDATION = {
    /**
     * Validates an email address format
     * @param {string} email
     * @returns {boolean}
     */
    validerEmail: function(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(String(email).toLowerCase());
    },

    /**
     * Validates password length (minimum 6 characters)
     * @param {string} password
     * @returns {boolean}
     */
    validerMotDePasse: function(password) {
        return password && password.length >= 6;
    },

    /**
     * Validates phone format length
     * @param {string} phone
     * @returns {boolean}
     */
    validerTelephone: function(phone) {
        const clean = phone.replace(/[\s\-_]/g, '');
        return clean.length >= 8;
    },

    /**
     * Validates a required field
     * @param {string} text
     * @returns {boolean}
     */
    validerRequis: function(text) {
        return text && text.trim().length > 0;
    }
};

// Global bindings for validation callbacks
window.validerEmail = window.KHAYATI_VALIDATION.validerEmail;
window.validerMotDePasse = window.KHAYATI_VALIDATION.validerMotDePasse;
window.validerTelephone = window.KHAYATI_VALIDATION.validerTelephone;
window.validerRequis = window.KHAYATI_VALIDATION.validerRequis;
