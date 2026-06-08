/*
================================================================
   KHAYATI - UI UTILITIES LIBRARY (utils/ui.js)
   Centralized Glassmorphic Toast Notifications and Loading Spinners
   All comments and interface text in English
================================================================
*/

window.KHAYATI_UI = {
    /**
     * Renders a premium glassmorphic toast notification on the top right
     * 
     * @param {string} message - Text notification to display
     * @param {string} type - Alert visual type ('success', 'danger', 'warning', 'info')
     */
    showToast: function(message, type = 'success') {
        let container = document.getElementById('khayati-toast-container');
        
        // Dynamically create toast container if missing
        if (!container) {
            container = document.createElement('div');
            container.id = 'khayati-toast-container';
            container.style.position = 'fixed';
            container.style.top = 'calc(var(--navbar-height, 68px) + 16px)';
            container.style.right = '30px';
            container.style.zIndex = '999999';
            container.style.display = 'flex';
            container.style.flexDirection = 'column';
            container.style.gap = '10px';
            container.style.maxWidth = '380px';
            document.body.appendChild(container);
        }

        // Create individual toast item
        const toast = document.createElement('div');
        toast.className = `khayati-toast alert alert-${type} shadow-lg d-flex align-items-center border-0`;
        toast.style.background = 'rgba(255, 255, 255, 0.85)';
        toast.style.backdropFilter = 'blur(10px)';
        toast.style.borderRadius = '16px';
        toast.style.padding = '12px 20px';
        toast.style.boxShadow = '0 18px 45px rgba(15, 23, 42, 0.14)';
        toast.style.opacity = '0';
        toast.style.transform = 'translateX(50px)';
        toast.style.transition = 'all 0.4s cubic-bezier(0.68, -0.55, 0.27, 1.55)';

        // Map icons and colors
        let icon = 'fa-circle-check text-success';
        let borderLeftColor = '#e67e22'; // default primary
        if (type === 'success') {
            icon = 'fa-circle-check text-success';
            borderLeftColor = '#198754';
        } else if (type === 'danger' || type === 'error') {
            icon = 'fa-circle-xmark text-danger';
            borderLeftColor = '#dc3545';
            toast.className = `khayati-toast alert alert-danger shadow-lg d-flex align-items-center border-0`;
        } else if (type === 'warning') {
            icon = 'fa-triangle-exclamation text-warning';
            borderLeftColor = '#ffc107';
        } else if (type === 'info') {
            icon = 'fa-circle-info text-info';
            borderLeftColor = '#0dcaf0';
        }

        toast.style.borderLeft = `5px solid ${borderLeftColor}`;

        toast.innerHTML = `
            <div class="toast-icon me-3 fs-5">
                <i class="fa-solid ${icon}"></i>
            </div>
            <div class="toast-body text-dark fw-medium fs-6 flex-grow-1">
                ${message}
            </div>
            <button type="button" class="btn-close ms-2 btn-sm" aria-label="Close" style="font-size: 10px;"></button>
        `;

        container.appendChild(toast);

        // Entrance animation trigger
        setTimeout(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateX(0)';
        }, 50);

        // Close on button click
        const closeBtn = toast.querySelector('.btn-close');
        closeBtn.addEventListener('click', () => {
            window.KHAYATI_UI.dismissToast(toast);
        });

        // Auto-dismiss after 4 seconds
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
     * Displays a full-screen loading spinner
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
            loader.style.background = 'rgba(248, 250, 252, 0.78)';
            loader.style.backdropFilter = 'blur(10px)';
            loader.style.zIndex = '9999999';
            loader.style.display = 'flex';
            loader.style.justifyContent = 'center';
            loader.style.alignItems = 'center';
            loader.style.opacity = '0';
            loader.style.transition = 'opacity 0.3s ease';

            loader.innerHTML = `
                <div class="text-center">
                    <img src="images/logo_khayati.png" alt="Khayati" class="loader-brand-logo">
                    <div class="spinner-border text-primary" role="status" style="width: 2.25rem; height: 2.25rem; color: #d97706 !important;">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                    <div class="mt-3 fw-semibold text-dark">Khayati</div>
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
     * Hides the full-screen loading spinner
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

// --- GLOBAL ATTACHMENTS FOR RETROCOMPATIBILITY ---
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
