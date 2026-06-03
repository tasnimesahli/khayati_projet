/*
================================================================
   KHAYATI - CORE JAVASCRIPT SYSTEM (js/main.js)
   Moroccan Tailoring Management Platform
   Handles Dynamic Glassmorphism Navbar, Themes, and Session Guards
================================================================
*/

document.addEventListener('DOMContentLoaded', async function() {
    // 1. Initialize theme system (Dark / Light)
    initTheme();

    // 2. Render navbar across all pages and check session
    await initNavbarAndSession();
});

// --- 1. LOCAL STORAGE CONTROLS FOR SESSION ---
function getLocalTailor() {
    const data = localStorage.getItem('khayati_tailor');
    try {
        return data ? JSON.parse(data) : null;
    } catch (e) {
        return null;
    }
}

function saveLocalTailor(tailor) {
    localStorage.setItem('khayati_tailor', JSON.stringify(tailor));
}

function deleteLocalTailor() {
    localStorage.removeItem('khayati_tailor');
}

// --- 2. THEME ENGINE (DARK / LIGHT MODE) ---
function initTheme() {
    const currentTheme = localStorage.getItem('khayati-theme') || 'light';
    if (currentTheme === 'dark') {
        document.documentElement.classList.add('dark-theme');
    } else {
        document.documentElement.classList.remove('dark-theme');
    }
}

function toggleTheme() {
    const isDark = document.documentElement.classList.contains('dark-theme');
    if (isDark) {
        document.documentElement.classList.remove('dark-theme');
        localStorage.setItem('khayati-theme', 'light');
        showToast("Light mode activated!", "info");
    } else {
        document.documentElement.classList.add('dark-theme');
        localStorage.setItem('khayati-theme', 'dark');
        showToast("Dark mode activated!", "info");
    }
    // Update theme button icon
    updateThemeIcon();
}

function updateThemeIcon() {
    const themeBtnIcon = document.querySelector('#theme-toggle-btn i');
    if (themeBtnIcon) {
        const isDark = document.documentElement.classList.contains('dark-theme');
        if (isDark) {
            themeBtnIcon.className = 'fa-solid fa-sun text-warning';
        } else {
            themeBtnIcon.className = 'fa-solid fa-moon text-dark';
        }
    }
}

// --- 3. DYNAMIC GLASSMORPHISM NAVBAR SYSTEM ---
async function initNavbarAndSession() {
    const navbarRoot = document.getElementById('khayati-navbar-root');
    if (!navbarRoot) return;

    const activePage = navbarRoot.getAttribute('data-page') || '';
    
    // Determine active class for standard public links
    const activeHome = activePage === 'home' ? 'active' : '';
    const activeExplore = activePage === 'explore' ? 'active' : '';
    const activeTrack = activePage === 'track' ? 'active' : '';

    // Render basic navbar structure
    navbarRoot.innerHTML = `
        <nav class="navbar navbar-expand-lg navbar-khayati shadow-sm py-2">
            <div class="container-fluid px-lg-4">
                <!-- Premium brand logo -->
                <a class="navbar-brand d-flex align-items-center" href="home.html">
                    <span class="brand-text">Khayati</span>
                </a>
                
                <!-- Mobile toggler button -->
                <button class="navbar-toggler border-0 shadow-none" type="button" data-bs-toggle="collapse" data-bs-target="#navbarKhayatiCollapse" aria-controls="navbarKhayatiCollapse" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <!-- Collapse wrapper -->
                <div class="collapse navbar-collapse justify-content-between" id="navbarKhayatiCollapse">
                    <!-- Left menu links -->
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0" id="navbar-menu-links">
                        <li class="nav-item">
                            <a class="nav-link ${activeHome}" href="home.html"><i class="fa-solid fa-house me-1"></i> Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ${activeExplore}" href="explore.html"><i class="fa-solid fa-compass me-1"></i> Discover</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link ${activeTrack}" href="track_order.html"><i class="fa-solid fa-magnifying-glass me-1"></i> Track Order</a>
                        </li>
                    </ul>

                    <!-- Right tools and user area -->
                    <div class="navbar-tools d-flex align-items-center gap-3 mt-3 mt-lg-0">
                        <!-- Theme Toggle Button -->
                        <button id="theme-toggle-btn" class="btn btn-theme-toggle rounded-circle border-0 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px; background: rgba(0,0,0,0.05);" onclick="toggleTheme()">
                            <i class="fa-solid fa-moon"></i>
                        </button>
                        
                        <!-- Dynamic auth area -->
                        <div id="navbar-auth-area" class="d-flex align-items-center gap-2">
                            <a href="login.html" class="btn btn-primary btn-khayati px-4 rounded-pill fs-7 fw-medium text-white shadow-sm">
                                <i class="fa-solid fa-user-lock me-1"></i> Tailor Space
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </nav>
    `;

    updateThemeIcon();

    // 4. Verify session with backend PHP
    try {
        const session = await apiVerifierSession();
        
        if (session.logged_in && session.tailor) {
            saveLocalTailor(session.tailor);
            injectConnectedNavbar(session.tailor, activePage);
        } else {
            deleteLocalTailor();
        }
    } catch (error) {
        console.error("Session verification failed:", error.message);
        // Fallback to local storage if offline or connection fails
        const localTailor = getLocalTailor();
        if (localTailor) {
            injectConnectedNavbar(localTailor, activePage);
        }
    }
}

/**
 * Modifies navbar to inject private admin links and tailor profile dropdown
 */
function injectConnectedNavbar(tailor, activePage) {
    const menuLinks = document.getElementById('navbar-menu-links');
    const authArea = document.getElementById('navbar-auth-area');
    if (!menuLinks || !authArea) return;

    // Determine active status for private links (Requests has been removed)
    const activeDash = activePage === 'dashboard' ? 'active' : '';
    const activeCmd = activePage === 'commandes' ? 'active' : '';
    const activeCli = activePage === 'clients' ? 'active' : '';
    const activeSettings = activePage === 'settings' ? 'active' : '';

    // Inject private links on the left menu (Requests removed)
    menuLinks.innerHTML += `
        <li class="nav-item">
            <a class="nav-link ${activeDash}" href="dashboard.html"><i class="fa-solid fa-chart-line me-1"></i> Dashboard</a>
        </li>
        <li class="nav-item">
            <a class="nav-link ${activeCmd}" href="commandes.html"><i class="fa-solid fa-scissors me-1"></i> Orders</a>
        </li>
        <li class="nav-item">
            <a class="nav-link ${activeCli}" href="clients.html"><i class="fa-solid fa-users me-1"></i> Clients</a>
        </li>
    `;

    // Render tailor avatar dropdown on the right
    const avatarSrc = tailor.avatar ? '../' + tailor.avatar : '../images/tailor_avatar.jpg';
    
    authArea.innerHTML = `
        <div class="dropdown">
            <a href="#" class="d-flex align-items-center text-decoration-none dropdown-toggle-no-caret" id="navbarProfileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                <img id="navbar-avatar-img" class="rounded-circle avatar-nav border border-2 border-primary shadow-sm" src="${avatarSrc}" alt="${echapperTexteHtml(tailor.fullname)}" width="42" height="42" style="object-fit: cover; flex-shrink: 0; transition: transform 0.2s ease;">
            </a>
            <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 py-2 mt-2" aria-labelledby="navbarProfileDropdown" style="border-radius: 12px; background: rgba(255,255,255,0.95); backdrop-filter: blur(10px); min-width: 220px;">
                <li class="px-3 py-2 border-bottom mb-2">
                    <div class="fw-bold text-dark text-truncate fs-6">${echapperTexteHtml(tailor.fullname)}</div>
                    <div class="text-muted text-truncate fs-7">@${echapperTexteHtml(tailor.username)}</div>
                </li>
                <li>
                    <a class="dropdown-item fs-7 py-2" href="tailor_profile.html?id=${tailor.id}">
                        <i class="fa-solid fa-user-tie me-2 text-primary"></i> Public Profile
                    </a>
                </li>
                <li>
                    <a class="dropdown-item fs-7 py-2 ${activeSettings}" href="settings.html">
                        <i class="fa-solid fa-gears me-2 text-primary"></i> Settings
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <button class="dropdown-item fs-7 py-2 text-danger" onclick="logoutTailor()">
                        <i class="fa-solid fa-right-from-bracket me-2"></i> Log Out
                    </button>
                </li>
            </ul>
        </div>
    `;

    // Apply smooth hover scaling effect on avatar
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
async function securePrivatePage() {
    showLoader();
    try {
        const session = await apiVerifierSession();
        hideLoader();
        
        if (!session.logged_in || !session.tailor) {
            deleteLocalTailor();
            showToast("Access restricted to authenticated tailors. Redirecting...", "warning");
            setTimeout(() => {
                window.location.href = "login.html";
            }, 1500);
            return false;
        }
        
        saveLocalTailor(session.tailor);
        return true;
    } catch (error) {
        hideLoader();
        // Offline fallback if tailor cached data is present
        const localTailor = getLocalTailor();
        if (localTailor) {
            return true;
        }
        
        showToast("Authentication required. Please log in.", "danger");
        setTimeout(() => {
            window.location.href = "login.html";
        }, 1500);
        return false;
    }
}

// --- 5. DISCONNECT UTILITY ---
async function logoutTailor() {
    showLoader();
    try {
        await apiDeconnexion();
    } catch (error) {
        console.error("Server logout error:", error.message);
    }
    
    deleteLocalTailor();
    hideLoader();
    showToast("Logged out successfully. Goodbye!", "success");
    setTimeout(() => {
        window.location.href = "home.html";
    }, 1200);
}

// Global attachments for inline compatibility
window.logoutTailor = logoutTailor;
window.securePrivatePage = securePrivatePage;
window.getLocalTailor = getLocalTailor;
window.saveLocalTailor = saveLocalTailor;
window.deleteLocalTailor = deleteLocalTailor;
window.toggleTheme = toggleTheme;
