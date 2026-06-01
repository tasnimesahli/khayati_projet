/*
================================================================
   KHAYATI - CORE JAVASCRIPT SYSTEM (js/main.js)
   Moroccan Tailoring Management Platform (PFE-Ready)
   Handles Dynamic Glassmorphism Navbar, Themes, and Session Guards
================================================================
*/

document.addEventListener('DOMContentLoaded', async function() {
    // 1. Initialiser le système de thème (Sombre / Clair)
    initialiserTheme();

    // 2. Rendre la Navbar unique sur toutes les pages
    await initialiserNavbarEtSession();
});

// --- 1. LOCAL STORAGE CONTROLS FOR SESSION ---
function lireTailleurLocal() {
    const data = localStorage.getItem('khayati_tailor');
    try {
        return data ? JSON.parse(data) : null;
    } catch (e) {
        return null;
    }
}

function sauvegarderTailleurLocal(tailleur) {
    localStorage.setItem('khayati_tailor', JSON.stringify(tailleur));
}

function supprimerTailleurLocal() {
    localStorage.removeItem('khayati_tailor');
}

// --- 2. THEME ENGINE (DARK / LIGHT MODE) ---
function initialiserTheme() {
    const themeActuel = localStorage.getItem('khayati-theme') || 'light';
    if (themeActuel === 'dark') {
        document.documentElement.classList.add('dark-theme');
    } else {
        document.documentElement.classList.remove('dark-theme');
    }
}

function basculerTheme() {
    const estSombre = document.documentElement.classList.contains('dark-theme');
    if (estSombre) {
        document.documentElement.classList.remove('dark-theme');
        localStorage.setItem('khayati-theme', 'light');
        afficherToast("Mode clair activé !", "info");
    } else {
        document.documentElement.classList.add('dark-theme');
        localStorage.setItem('khayati-theme', 'dark');
        afficherToast("Mode sombre activé !", "info");
    }
    // Mettre à jour l'icône du bouton si présent
    mettreAJourIconeTheme();
}

function mettreAJourIconeTheme() {
    const themeBtnIcon = document.querySelector('#theme-toggle-btn i');
    if (themeBtnIcon) {
        const estSombre = document.documentElement.classList.contains('dark-theme');
        if (estSombre) {
            themeBtnIcon.className = 'fa-solid fa-sun text-warning';
        } else {
            themeBtnIcon.className = 'fa-solid fa-moon text-dark';
        }
    }
}

// --- 3. DYNAMIC GLASSMORPHISM NAVBAR SYSTEM ---
async function initialiserNavbarEtSession() {
    const navbarRoot = document.getElementById('khayati-navbar-root');
    if (!navbarRoot) return;

    const pageActive = navbarRoot.getAttribute('data-page') || '';
    
    // Déterminer les classes "active" pour les liens
    const activeHome = pageActive === 'home' ? 'active' : '';
    const activeExplore = pageActive === 'explore' ? 'active' : '';
    const activeTrack = pageActive === 'track' ? 'active' : '';

    // Structure de base de la Navbar avec les conteneurs dynamiques pour éviter le wrap overflow-x
    navbarRoot.innerHTML = `
        <nav class="navbar navbar-expand-lg navbar-khayati shadow-sm py-2">
            <div class="container-fluid px-lg-4">
                <!-- Logo de marque premium -->
                <a class="navbar-brand d-flex align-items-center" href="home.html">
                    <span class="brand-arabic me-2">خياطي</span>
                    <span class="brand-text">Khayati</span>
                </a>
                
                <!-- Bouton de collapse mobile pour les écrans étroits -->
                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarKhayatiCollapse" aria-controls="navbarKhayatiCollapse" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <!-- Zone de Collapse principale -->
                <div class="collapse navbar-collapse justify-content-between" id="navbarKhayatiCollapse">
                    <!-- Liens de navigation principaux (côté gauche) -->
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0" id="navbar-menu-links">
                        <li class="nav-item">
                            <a class="nav-link ${activeHome}" href="home.html"><i class="fa-solid fa-house me-1"></i> Accueil</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ${activeExplore}" href="explore.html"><i class="fa-solid fa-compass me-1"></i> Découvrir</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ${activeTrack}" href="track_order.html"><i class="fa-solid fa-magnifying-glass me-1"></i> Suivi Client</a>
                        </li>
                        <!-- Liens d'administration injectés ici dynamiquement si connecté -->
                    </ul>

                    <!-- Outils et Profil (côté droit) - Alignement compact flex-nowrap pour éviter les barres de défilement horizontal -->
                    <div class="navbar-tools d-flex align-items-center gap-3 mt-3 mt-lg-0">
                        <!-- Theme Toggle Button -->
                        <button id="theme-toggle-btn" class="btn btn-theme-toggle rounded-circle border-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: rgba(0,0,0,0.05);" onclick="basculerTheme()">
                            <i class="fa-solid fa-moon"></i>
                        </button>
                        
                        <!-- Zone d'authentification dynamique (Bouton Connexion OU Avatar de Profil) -->
                        <div id="navbar-auth-area" class="d-flex align-items-center gap-2">
                            <a href="login.html" class="btn btn-primary btn-khayati px-4 rounded-pill fs-7 fw-medium text-white shadow-sm">
                                <i class="fa-solid fa-user-lock me-1"></i> Espace Artisan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    `;

    mettreAJourIconeTheme();

    // 4. Synchronisation de la session avec le backend PHP
    try {
        const session = await apiVerifierSession();
        
        if (session.logged_in && session.tailor) {
            // Sauvegarder localement les données du tailleur connecté
            sauvegarderTailleurLocal(session.tailor);
            injecterNavbarConnectee(session.tailor, pageActive);
        } else {
            supprimerTailleurLocal();
        }
    } catch (erreur) {
        console.error("Vérification session échouée :", erreur.message);
        // Fallback local en cas de problème de réseau temporaire
        const tailleurLocal = lireTailleurLocal();
        if (tailleurLocal) {
            injecterNavbarConnectee(tailleurLocal, pageActive);
        }
    }
}

/**
 * Modifie dynamiquement la navbar pour injecter le menu d'administration et la photo de profil de l'artisan
 */
function injecterNavbarConnectee(tailleur, pageActive) {
    const menuLinks = document.getElementById('navbar-menu-links');
    const authArea = document.getElementById('navbar-auth-area');
    if (!menuLinks || !authArea) return;

    // Déterminer les classes "active" pour les pages privées
    const activeDash = pageActive === 'dashboard' ? 'active' : '';
    const activeCmd = pageActive === 'commandes' ? 'active' : '';
    const activeCli = pageActive === 'clients' ? 'active' : '';
    const activeReq = pageActive === 'requests' ? 'active' : '';
    const activeSettings = pageActive === 'settings' ? 'active' : '';

    // Injecter les liens privés à gauche (Tableau de Bord, Commandes, Clients, Demandes)
    menuLinks.innerHTML += `
        <li class="nav-item">
            <a class="nav-link ${activeDash}" href="dashboard.html"><i class="fa-solid fa-chart-line me-1"></i> Console</a>
        </li>
        <li class="nav-item">
            <a class="nav-link ${activeCmd}" href="commandes.html"><i class="fa-solid fa-scissors me-1"></i> Commandes</a>
        </li>
        <li class="nav-item">
            <a class="nav-link ${activeCli}" href="clients.html"><i class="fa-solid fa-users me-1"></i> Clients</a>
        </li>
        <li class="nav-item">
            <a class="nav-link ${activeReq}" href="requests.html"><i class="fa-solid fa-bell me-1"></i> Demandes</a>
        </li>
    `;

    // Injecter l'avatar circulaire cliquable à droite
    const avatarSrc = tailleur.avatar ? '../' + tailleur.avatar : '../images/tailor_avatar.jpg';
    
    authArea.innerHTML = `
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle-no-caret" id="navbarProfileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <img id="navbar-avatar-img" class="rounded-circle avatar-nav border border-2 border-primary shadow-sm" src="${avatarSrc}" alt="${echapperTexteHtml(tailleur.fullname)}" width="42" height="42" style="object-fit: cover; flex-shrink: 0; transition: transform 0.2s ease;">
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-2 mt-2" aria-labelledby="navbarProfileDropdown" style="border-radius: 12px; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); min-width: 220px;">
                <li class="px-3 py-2 border-bottom mb-2">
                    <div class="fw-bold text-dark text-truncate fs-6">${echapperTexteHtml(tailleur.fullname)}</div>
                    <div class="text-muted text-truncate fs-7">@${echapperTexteHtml(tailleur.username)}</div>
                </li>
                <li>
                    <a class="dropdown-item fs-7 py-2" href="tailor_profile.html?id=${tailleur.id}">
                        <i class="fa-solid fa-user-tie me-2 text-primary"></i> Mon Profil Public
                    </a>
                </li>
                <li>
                    <a class="dropdown-item fs-7 py-2 ${activeSettings}" href="settings.html">
                        <i class="fa-solid fa-gears me-2 text-primary"></i> Paramètres
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <button class="dropdown-item fs-7 py-2 text-danger" onclick="deconnecterTailleur()">
                        <i class="fa-solid fa-right-from-bracket me-2"></i> Déconnexion
                    </button>
                </li>
            </ul>
        </div>
    `;

    // Ajout d'une micro-animation de rebond sur l'avatar au survol
    const avatarImg = document.getElementById('navbar-avatar-img');
    if (avatarImg) {
        avatarImg.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        avatarImg.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    }
}

// --- 4. SESSION SECURITY GUARD FOR PRIVATE PAGES ---
async function securiserPagePrivee() {
    afficherLoader();
    try {
        const session = await apiVerifierSession();
        masquerLoader();
        
        if (!session.logged_in || !session.tailor) {
            supprimerTailleurLocal();
            afficherToast("Accès réservé aux tailleurs connectés. Redirection vers la page de connexion.", "warning");
            setTimeout(() => {
                window.location.href = "login.html";
            }, 1500);
            return false;
        }
        
        sauvegarderTailleurLocal(session.tailor);
        return true;
    } catch (erreur) {
        masquerLoader();
        // Vérifier localement s'il y a des données de session en cache local (fonctionnement hors ligne)
        const tailleurLocal = lireTailleurLocal();
        if (tailleurLocal) {
            return true;
        }
        
        afficherToast("Authentification obligatoire. Veuillez vous connecter.", "danger");
        setTimeout(() => {
            window.location.href = "login.html";
        }, 1500);
        return false;
    }
}

// --- 5. DISCONNECT UTILITY ---
async function deconnecterTailleur() {
    afficherLoader();
    try {
        await apiDeconnexion();
    } catch (erreur) {
        console.error("Erreur déconnexion serveur :", erreur.message);
    }
    
    supprimerTailleurLocal();
    masquerLoader();
    afficherToast("Déconnexion réussie ! À bientôt.", "success");
    setTimeout(() => {
        window.location.href = "home.html";
    }, 1200);
}

// Rendre la déconnexion accessible globalement pour les événements onclick
window.deconnecterTailleur = deconnecterTailleur;
window.securiserPagePrivee = securiserPagePrivee;
window.lireTailleurLocal = lireTailleurLocal;
window.sauvegarderTailleurLocal = sauvegarderTailleurLocal;
window.supprimerTailleurLocal = supprimerTailleurLocal;
