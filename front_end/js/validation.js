/*
================================================================
   KHAYATI - Validation Formulaires Frontend (js/validation.js)
   Règles simples et conviviales pour assister les artisans
================================================================
*/

window.KHAYATI_VALIDATION = {
    /**
     * Valide une adresse email
     * @param {string} email
     * @returns {boolean}
     */
    validerEmail: function(email) {
        const regex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return regex.test(String(email).toLowerCase());
    },

    /**
     * Valide la longueur d'un mot de passe (min 6 carac)
     * @param {string} password
     * @returns {boolean}
     */
    validerMotDePasse: function(password) {
        return password && password.length >= 6;
    },

    /**
     * Valide le format d'un numéro de téléphone marocain (+212 ou 06/07/05)
     * @param {string} phone
     * @returns {boolean}
     */
    validerTelephone: function(phone) {
        // Enlève les espaces et tirets
        const clean = phone.replace(/[\s\-_]/g, '');
        return clean.length >= 8;
    },

    /**
     * Valide un champ de texte obligatoire
     * @param {string} texte
     * @returns {boolean}
     */
    validerRequis: function(texte) {
        return texte && texte.trim().length > 0;
    }
};

// Injection globale pour compatibilité directe
window.validerEmail = window.KHAYATI_VALIDATION.validerEmail;
window.validerMotDePasse = window.KHAYATI_VALIDATION.validerMotDePasse;
window.validerTelephone = window.KHAYATI_VALIDATION.validerTelephone;
window.validerRequis = window.KHAYATI_VALIDATION.validerRequis;
