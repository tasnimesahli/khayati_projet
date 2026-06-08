/*
================================================================
   KHAYATI - Frontend API Connector (js/api.js)
   Asynchronous fetch() calls to the PHP backend
   All comments and messages in English
================================================================
*/

window.KHAYATI_API = true;

// Endpoint base pointing to our restructured back_end directory
const KHAYATI_API_BASE = '../back_end';

/**
 * Generic HTTP fetch wrapper for API queries
 * 
 * @param {string} path - Target backend endpoint (e.g. '/auth/login.php')
 * @param {Object} options - Request configuration (method, body, etc.)
 * @returns {Promise<Object>} - Backend response data payload
 */
async function appelerApi(path, options = {}) {
    const method = options.method || 'GET';
    const fetchParams = {
        method: method,
        credentials: 'include', // Transmits PHP session cookies
        headers: {}
    };

    // Handle FormData uploads or JSON body encoding
    if (options.body && options.body instanceof FormData) {
        fetchParams.body = options.body;
    } else if (options.body) {
        fetchParams.headers['Content-Type'] = 'application/json';
        fetchParams.body = JSON.stringify(options.body);
    }

    try {
        const response = await fetch(KHAYATI_API_BASE + path, fetchParams);
        let result;
        
        try {
            result = await response.json();
        } catch (e) {
            throw new Error("Server response was not valid JSON.");
        }

        if (!result.success) {
            const error = new Error(result.message || 'A server error occurred.');
            error.httpStatus = response.status;
            error.data = result.data;
            throw error;
        }

        return result.data;
    } catch (error) {
        console.error(`[API ERROR] ${path}:`, error.message);
        throw error;
    }
}

// ================================================================
// 1. AUTHENTICATION & ACCOUNT ENDPOINTS
// ================================================================

async function apiConnexion(username, password) {
    return appelerApi('/auth/login.php', {
        method: 'POST',
        body: { username: username, password: password }
    });
}

async function apiInscription(formData) {
    return appelerApi('/auth/register.php', {
        method: 'POST',
        body: formData
    });
}

async function apiDeconnexion() {
    return appelerApi('/auth/logout.php', { method: 'POST' });
}

async function apiVerifierSession() {
    return appelerApi('/auth/check.php', { method: 'GET' });
}

async function apiMettreAJourProfil(data) {
    return appelerApi('/auth/update_profile.php', {
        method: 'POST',
        body: data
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
// 2. PORTFOLIO ENDPOINTS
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
// 3. CUSTOMER MANAGEMENT ENDPOINTS
// ================================================================

async function apiClientsListe() {
    const data = await appelerApi('/clients/list.php', { method: 'GET' });
    return data.clients || [];
}

async function apiClientCreer(data) {
    return appelerApi('/clients/create.php', {
        method: 'POST',
        body: data
    });
}

async function apiClientModifier(data) {
    return appelerApi('/clients/update.php', {
        method: 'POST',
        body: data
    });
}

async function apiClientSupprimer(clientId) {
    return appelerApi('/clients/delete.php', {
        method: 'POST',
        body: { id: clientId }
    });
}

// ================================================================
// 4. SEWING ORDERS ENDPOINTS
// ================================================================

async function apiCommandesListe() {
    const data = await appelerApi('/commandes/list.php', { method: 'GET' });
    return data.commandes || [];
}

async function apiCommandeCreer(data) {
    return appelerApi('/commandes/create.php', {
        method: 'POST',
        body: data
    });
}

async function apiCommandeModifier(data) {
    return appelerApi('/commandes/update.php', {
        method: 'POST',
        body: data
    });
}

async function apiCommandeSupprimer(orderId) {
    return appelerApi('/commandes/delete.php', {
        method: 'POST',
        body: { id: orderId }
    });
}

async function apiCommandeProchainsCodes() {
    return appelerApi('/commandes/next_codes.php', { method: 'GET' });
}

// ================================================================
// 5. PUBLIC DISCOVERY & CLIENT GARMENT TRACKING
// ================================================================

async function apiListeTailleursPublic() {
    const data = await appelerApi('/public/tailors_list.php', { method: 'GET' });
    return data.tailors || [];
}

async function apiRechercherParTracking(code) {
    try {
        const data = await appelerApi('/public/track_search.php?code=' + encodeURIComponent(code), { method: 'GET' });
        return data;
    } catch (error) {
        if (error.httpStatus === 404) {
            return { found: false };
        }
        throw error;
    }
}

// Prevent cross-site scripting by escaping HTML inputs
function echapperTexteHtml(text) {
    const div = document.createElement('div');
    div.textContent = text == null ? '' : String(text);
    return div.innerHTML;
}

function getImageUrl(imagePath, defaultPath = 'images/tailor_avatar.jpg') {
    if (!imagePath) {
        return defaultPath;
    }

    const path = String(imagePath).replace(/\\/g, '/');

    if (path.startsWith('http') || path.startsWith('data:') || path.startsWith('/')) {
        return path;
    }

    if (path.startsWith('front_end/')) {
        return path.replace('front_end/', '');
    }

    if (path.startsWith('back_end/')) {
        return '../' + path;
    }

    return path;
}
