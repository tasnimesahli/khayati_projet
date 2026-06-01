/*
================================================================
   KHAYATI - Connexion Frontend <-> Backend PHP (js/api.js)
   Appels fetch() asynchrones avec cookies de session inclus
================================================================
*/

window.KHAYATI_API = true;

const KHAYATI_API_BASE = '../backend';

/**
 * Fonction générique pour effectuer un appel HTTP fetch vers le backend
 * 
 * @param {string} chemin - L'endpoint ciblé (ex: '/auth/login.php')
 * @param {Object} options - Les options de requête (method, body, headers...)
 * @returns {Promise<Object>} - Les données 'data' renvoyées par le backend
 */
async function appelerApi(chemin, options = {}) {
    const methode = options.method || 'GET';
    const parametresFetch = {
        method: methode,
        credentials: 'include', // Essentiel pour transmettre les cookies de session PHP
        headers: {}
    };

    // Si le corps est du FormData (utilisé pour les chargements d'images)
    if (options.body && options.body instanceof FormData) {
        parametresFetch.body = options.body;
        // Fetch configure lui-même le bon boundary multipart/form-data
    } else if (options.body) {
        parametresFetch.headers['Content-Type'] = 'application/json';
        parametresFetch.body = JSON.stringify(options.body);
    }

    try {
        const reponse = await fetch(KHAYATI_API_BASE + chemin, parametresFetch);
        let resultat;
        
        try {
            resultat = await reponse.json();
        } catch (e) {
            throw new Error("La réponse du serveur n'est pas au format JSON.");
        }

        if (!resultat.success) {
            const erreur = new Error(resultat.message || 'Une erreur serveur est survenue.');
            erreur.httpStatus = reponse.status;
            erreur.data = resultat.data;
            throw erreur;
        }

        return resultat.data;
    } catch (erreur) {
        console.error(`[API ERROR] ${chemin}:`, erreur.message);
        throw erreur;
    }
}

// ================================================================
// 1. SECTION AUTHENTIFICATION & COMPTE
// ================================================================

async function apiConnexion(username, password) {
    return appelerApi('/auth/login.php', {
        method: 'POST',
        body: { username: username, password: password }
    });
}

async function apiInscription(formulaireData) {
    return appelerApi('/auth/register.php', {
        method: 'POST',
        body: formulaireData
    });
}

async function apiDeconnexion() {
    return appelerApi('/auth/logout.php', { method: 'POST' });
}

async function apiVerifierSession() {
    return appelerApi('/auth/check.php', { method: 'GET' });
}

async function apiMettreAJourProfil(donnees) {
    return appelerApi('/auth/update_profile.php', {
        method: 'POST',
        body: donnees
    });
}

async function apiMettreAJourAvatar(formData) {
    return appelerApi('/auth/update_avatar.php', {
        method: 'POST',
        body: formData
    });
}

async function apiSupprimerCompteTailleur(password) {
    return appelerApi('/auth/delete_account.php', {
        method: 'POST',
        body: { password: password }
    });
}

// ================================================================
// 2. SECTION GALERIE PORTFOLIO
// ================================================================

async function apiPortfolioTailleur(tailorId) {
    const data = await appelerApi('/public/portfolio.php?tailor_id=' + tailorId, { method: 'GET' });
    return data.portfolio || [];
}

async function apiAjouterPost(formData) {
    return appelerApi('/portfolio/add_post.php', {
        method: 'POST',
        body: formData
    });
}

async function apiModifierPost(postId, caption) {
    return appelerApi('/portfolio/update_post.php', {
        method: 'POST',
        body: { id: postId, caption: caption }
    });
}

async function apiSupprimerPost(postId) {
    return appelerApi('/portfolio/delete_post.php', {
        method: 'POST',
        body: { id: postId }
    });
}

// ================================================================
// 3. SECTION CLIENTS DE L'ARTISAN
// ================================================================

async function apiClientsListe() {
    const data = await appelerApi('/clients/list.php', { method: 'GET' });
    return data.clients || [];
}

async function apiClientCreer(donnees) {
    return appelerApi('/clients/create.php', {
        method: 'POST',
        body: donnees
    });
}

async function apiClientModifier(donnees) {
    return appelerApi('/clients/update.php', {
        method: 'POST',
        body: donnees
    });
}

async function apiClientSupprimer(clientId) {
    return appelerApi('/clients/delete.php', {
        method: 'POST',
        body: { id: clientId }
    });
}

// ================================================================
// 4. SECTION COMMANDES (SUIVI DE COUTURE)
// ================================================================

async function apiCommandesListe() {
    const data = await appelerApi('/commandes/list.php', { method: 'GET' });
    return data.commandes || [];
}

async function apiCommandeCreer(donnees) {
    return appelerApi('/commandes/create.php', {
        method: 'POST',
        body: donnees
    });
}

async function apiCommandeModifier(donnees) {
    return appelerApi('/commandes/update.php', {
        method: 'POST',
        body: donnees
    });
}

async function apiCommandeSupprimer(commandeId) {
    return appelerApi('/commandes/delete.php', {
        method: 'POST',
        body: { id: commandeId }
    });
}

async function apiCommandeProchainsCodes() {
    return appelerApi('/commandes/next_codes.php', { method: 'GET' });
}

// ================================================================
// 5. SECTION RECHERCHES PUBLIQUES (SUIVI DE COMMANDE CLIENT)
// ================================================================

async function apiListeTailleursPublic() {
    const data = await appelerApi('/public/tailors_list.php', { method: 'GET' });
    return data.tailors || [];
}

async function apiRechercherParTracking(code) {
    try {
        const data = await appelerApi('/public/track_search.php?code=' + encodeURIComponent(code), { method: 'GET' });
        return data;
    } catch (erreur) {
        if (erreur.httpStatus === 404) {
            return { found: false };
        }
        throw erreur;
    }
}

// Fonction utilitaire XSS frontend
function echapperTexteHtml(texte) {
    const div = document.createElement('div');
    div.textContent = texte == null ? '' : String(texte);
    return div.innerHTML;
}
