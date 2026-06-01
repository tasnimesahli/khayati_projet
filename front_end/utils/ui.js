/*
================================================================
   KHAYATI - SYSTEME UTILITAIRE UI (utils/ui.js)
   Notifications Toast et Indicateurs de Chargement Centralisés
   Premium Moroccan Design - PFE & Soutenance Ready
================================================================
*/

// Déclaration de l'objet global KHAYATI_UI
window.KHAYATI_UI = {
    /**
     * Affiche un toast moderne de style glassmorphism
     * 
     * @param {string} message - Le texte informatif de la notification
     * @param {string} type - Le style visuel ('success', 'danger', 'warning', 'info')
     */
    showToast: function(message, type = 'success') {
        let conteneur = document.getElementById('khayati-toast-container');
        
        // Création dynamique du conteneur si absent
        if (!conteneur) {
            conteneur = document.createElement('div');
            conteneur.id = 'khayati-toast-container';
            conteneur.style.position = 'fixed';
            conteneur.style.top = '30px';
            conteneur.style.right = '30px';
            conteneur.style.zIndex = '999999';
            conteneur.style.display = 'flex';
            conteneur.style.flexDirection = 'column';
            conteneur.style.gap = '10px';
            conteneur.style.maxWidth = '380px';
            document.body.appendChild(conteneur);
        }

        // Création de l'élément toast individuel
        const toast = document.createElement('div');
        toast.className = `khayati-toast alert alert-${type} shadow-lg d-flex align-items-center border-0`;
        toast.style.background = 'rgba(255, 255, 255, 0.85)';
        toast.style.backdropFilter = 'blur(10px)';
        toast.style.borderLeft = `5px solid var(--toast border color)`;
        toast.style.borderRadius = '12px';
        toast.style.padding = '12px 20px';
        toast.style.boxShadow = '0 10px 30px rgba(0,0,0,0.1)';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(50px)';
        toast.style.transition = 'all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55)';

        // Sélection de l'icône correspondante
        let icone = 'fa-circle-check text-success';
        let couleurBordure = '#198754';
        if (type === 'danger' || type === 'error') {
            icone = 'fa-circle-xmark text-danger';
            couleurBordure = '#dc3545';
            toast.className = `khayati-toast alert alert-danger shadow-lg d-flex align-items-center border-0`;
        } else if (type === 'warning') {
            icone = 'fa-triangle-exclamation text-warning';
            couleurBordure = '#ffc107';
        } else if (type === 'info') {
            icone = 'fa-circle-info text-info';
            couleurBordure = '#0dcaf0';
        }

        toast.style.borderLeft = `5px solid ${couleurBordure}`;

        toast.innerHTML = `
            <div class="toast-icon me-3 fs-5">
                <i class="fa-solid ${icone}"></i>
            </div>
            <div class="toast-body text-dark fw-medium fs-6 flex-grow-1">
                ${message}
            </div>
            <button type="button" class="btn-close ms-2 btn-sm" aria-label="Close" style="font-size: 10px;"></button>
        `;

        conteneur.appendChild(toast);

        // Animation d'entrée
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        }, 50);

        // Gestion de la fermeture par bouton close
        const closeBtn = toast.querySelector('.btn-close');
        closeBtn.addEventListener('click', () => {
            window.KHAYATI_UI.dismissToast(toast);
        });

        // Auto-destruction après 4 secondes
        setTimeout(() => {
            if (toast.parentNode) {
                window.KHAYATI_UI.dismissToast(toast);
            }
        }, 4000);
    },

    dismissToast: function(toast) {
        toast.style.opacity = '0';
        toast.style.transform = 'translateY(-20px)';
        setTimeout(() => {
            if (toast.parentNode) {
                toast.parentNode.removeChild(toast);
            }
        }, 400);
    },

    /**
     * Affiche un indicateur de chargement global sur la page
     */
    showLoader: function() {
        let loader = document.getElementById('khayati-global-loader');
        if (!loader) {
            loader = document.createElement('div');
            loader.id = 'khayati-global-loader';
            loader.style.position = 'fixed';
            loader.style.top = '0';
            loader.style.left = '0';
            loader.style.width = '100vw';
            loader.style.height = '100vh';
            loader.style.background = 'rgba(255, 255, 255, 0.7)';
            loader.style.backdropFilter = 'blur(5px)';
            loader.style.zIndex = '9999999';
            loader.style.display = 'flex';
            loader.style.justifyContent = 'center';
            loader.style.alignItems = 'center';
            loader.style.opacity = '0';
            loader.style.transition = 'opacity 0.3s ease';

            loader.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem; color: #8b6e4e !important;">
                        <span class="visually-hidden">Chargement...</span>
                    </div>
                    <div class="mt-3 fw-semibold text-dark" style="letter-spacing: 1px;">KHAYATI</div>
                </div>
            `;
            document.body.appendChild(loader);
        }
        
        loader.style.display = 'flex';
        setTimeout(() => {
            loader.style.opacity = '1';
        }, 50);
    },

    /**
     * Masque l'indicateur de chargement global
     */
    hideLoader: function() {
        const loader = document.getElementById('khayati-global-loader');
        if (loader) {
            loader.style.opacity = '0';
            setTimeout(() => {
                loader.style.display = 'none';
            }, 300);
        }
    }
};

// --- EXPORTATIONS POUR RÉTROCOMPATIBILITÉ TOTALE (FRANÇAIS / ANGLAIS) ---
window.afficherToast = function(message, type = 'success') {
    window.KHAYATI_UI.showToast(message, type);
};
window.afficherLoader = function() {
    window.KHAYATI_UI.showLoader();
};
window.masquerLoader = function() {
    window.KHAYATI_UI.hideLoader();
};
window.showToast = window.KHAYATI_UI.showToast;
window.showLoader = window.KHAYATI_UI.showLoader;
window.hideLoader = window.KHAYATI_UI.hideLoader;