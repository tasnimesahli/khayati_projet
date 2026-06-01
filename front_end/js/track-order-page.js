/*
================================================================
   KHAYATI - Gestion du Suivi Client (js/track-order-page.js)
   Recherche publique de commandes et affichage de la timeline interactive
================================================================
*/

document.addEventListener('DOMContentLoaded', function() {
    // 1. Vérifier si un code de suivi est fourni en paramètre d'URL (ex: ?code=TRK-1001)
    const urlParams = new URLSearchParams(window.location.search);
    const codeUrl = urlParams.get('code') || '';
    
    if (codeUrl) {
        document.getElementById('tracking-code-input').value = codeUrl;
        rechercherSuiviCommande(codeUrl);
    }

    // Écouteur sur le formulaire de recherche
    const form = document.getElementById('tracking-search-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const codeInput = document.getElementById('tracking-code-input').value.trim();
            if (codeInput) {
                rechercherSuiviCommande(codeInput);
            } else {
                afficherToast("Veuillez saisir un code de suivi valide.", "warning");
            }
        });
    }
});

async function rechercherSuiviCommande(code) {
    const resultCard = document.getElementById('tracking-result-card');
    const welcomeCard = document.getElementById('tracking-welcome-card');
    
    if (!resultCard) return;

    try {
        afficherLoader();
        const data = await apiRechercherParTracking(code);
        masquerLoader();

        if (welcomeCard) welcomeCard.style.display = 'none';
        resultCard.style.display = 'block';

        if (!data || data.found === false) {
            // Aucun résultat
            resultCard.innerHTML = `
                <div class="card card-khayati border-0 p-5 text-center shadow-lg">
                    <div class="text-danger fs-1 mb-3"><i class="fa-solid fa-circle-exclamation"></i></div>
                    <h3 class="fw-bold text-dark mb-2">Aucune commande trouvée</h3>
                    <p class="text-muted fs-6 mb-4">Le code de suivi <strong class="text-primary">${echapperTexteHtml(code)}</strong> ne correspond à aucun enregistrement actif en base de données.</p>
                    <button class="btn btn-primary btn-khayati rounded-pill px-4" onclick="location.reload()">Recharger la page</button>
                </div>
            `;
            return;
        }

        // Commande trouvée ! Extraire les valeurs
        const price = parseFloat(data.price) || 0;
        const advance = parseFloat(data.advance_payment) || 0;
        const balance = price - advance;
        const dateLivraison = data.delivery_date ? new Date(data.delivery_date).toLocaleDateString('fr-FR', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) : 'Non planifiée';

        // 2. Déterminer l'étape active dans la Timeline
        let step = 1;
        if (data.status === 'A faire') step = 1;
        else if (data.status === 'En cours') step = 2;
        else if (data.status === 'Termine') step = 3;
        else if (data.status === 'Livre') step = 4;

        const activeClass = 'active-step';
        const class1 = step >= 1 ? activeClass : '';
        const class2 = step >= 2 ? activeClass : '';
        const class3 = step >= 3 ? activeClass : '';
        const class4 = step >= 4 ? activeClass : '';

        // 3. Injecter l'affichage complet
        resultCard.innerHTML = `
            <div class="card card-khayati border-0 shadow-lg mb-4 overflow-hidden" style="border-radius: 16px;">
                <!-- Bannière d'en-tête de commande -->
                <div class="zellige-accent" style="height: 6px; background: linear-gradient(90deg, #8b6e4e 0%, #b89770 100%);"></div>
                <div class="card-body p-4 p-md-5">
                    
                    <!-- Titre principal -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5 pb-4 border-bottom">
                        <div>
                            <span class="badge bg-primary text-white text-uppercase rounded-pill px-3 py-1.5 fs-8 mb-2" style="background-color: var(--badge-bg) !important;">
                                ${echapperTexteHtml(data.clothing_type)}
                            </span>
                            <h2 class="fw-bold text-dark mb-0">Suivi Commande : ${echapperTexteHtml(data.order_code)}</h2>
                            <p class="text-muted fs-7 mb-0 mt-1">Gérée par l'Atelier : <strong class="text-primary">${echapperTexteHtml(data.tailor_shop)}</strong> (${echapperTexteHtml(data.tailor_name)})</p>
                        </div>
                        <div class="text-md-end">
                            <div class="fs-7 text-muted">Statut actuel</div>
                            <div class="fs-4 fw-bold text-primary mt-1">${echapperTexteHtml(data.status)}</div>
                        </div>
                    </div>

                    <!-- 4. VISUAL TIMELINE PROGRESS BAR -->
                    <div class="tracking-timeline-container mb-5 py-4">
                        <div class="tracking-timeline-bar" style="position: relative; display: flex; justify-content: space-between; align-items: center; width: 100%;">
                            <!-- Ligne de fond -->
                            <div class="timeline-line-background" style="position: absolute; top: 25px; left: 0; width: 100%; height: 6px; background: #e9ecef; z-index: 1;"></div>
                            
                            <!-- Ligne de progression active -->
                            <div class="timeline-line-active" style="position: absolute; top: 25px; left: 0; width: ${((step - 1) / 3) * 100}%; height: 6px; background: #8b6e4e; z-index: 2; transition: width 0.6s ease;"></div>
                            
                            <!-- Etape 1: A faire -->
                            <div class="timeline-node text-center ${class1}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-list-check fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">À Faire</div>
                            </div>

                            <!-- Etape 2: En cours -->
                            <div class="timeline-node text-center ${class2}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-scissors fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">En Cours</div>
                            </div>

                            <!-- Etape 3: Terminé -->
                            <div class="timeline-node text-center ${class3}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-circle-check fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">Terminé</div>
                            </div>

                            <!-- Etape 4: Livré -->
                            <div class="timeline-node text-center ${class4}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-truck-ramp-box fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">Livré</div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. DETAILS SECTIONS GRID -->
                    <div class="row g-4 pt-3">
                        <!-- Left Details -->
                        <div class="col-lg-7">
                            <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-info me-2 text-primary"></i> Détails de Confection</h4>
                            <div class="card p-4 bg-light border-0 mb-4" style="border-radius: 12px;">
                                <div class="mb-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Type de création</div>
                                    <div class="fw-bold text-dark fs-6">${echapperTexteHtml(data.clothing_type)}</div>
                                </div>
                                <div class="mb-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Description du travail</div>
                                    <div class="text-dark fs-7 mt-1">${echapperTexteHtml(data.description) || 'Non spécifiée.'}</div>
                                </div>
                                <div class="mb-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Mesures enregistrées (Snapshot)</div>
                                    <div class="text-muted fs-8 font-monospace mt-1 bg-white border p-3 rounded" style="word-break: break-all;">
                                        ${echapperTexteHtml(data.measurements) || 'Mesures non renseignées.'}
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Commentaire de l'Artisan</div>
                                    <div class="text-primary fw-medium fs-7 mt-1 italic"><i class="fa-regular fa-comment-dots me-1"></i> "${echapperTexteHtml(data.comment) || 'Aucun commentaire à cette étape.'}"</div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Invoice & Tailor Details -->
                        <div class="col-lg-5">
                            <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-wallet me-2 text-primary"></i> Facturation & Livraison</h4>
                            <div class="card p-4 bg-light border-0 mb-4" style="border-radius: 12px;">
                                <div class="d-flex justify-content-between border-bottom pb-2.5 mb-2.5 align-items-center">
                                    <span class="text-muted fs-7">Prix Confection</span>
                                    <span class="fw-bold text-dark fs-6">${price.toFixed(2)} DH</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-2.5 mb-2.5 align-items-center">
                                    <span class="text-muted fs-7">Avance Versée</span>
                                    <span class="fw-bold text-success fs-6">+${advance.toFixed(2)} DH</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-2.5 mb-2.5 align-items-center">
                                    <span class="text-muted fs-7">Reste à payer</span>
                                    <span class="fw-bold text-danger fs-5">${balance.toFixed(2)} DH</span>
                                </div>
                                <div class="mt-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Date de livraison prévue</div>
                                    <div class="fw-semibold text-primary fs-7 mt-1"><i class="fa-regular fa-calendar-check me-1"></i> ${dateLivraison}</div>
                                </div>
                            </div>

                            <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-shop me-2 text-primary"></i> Contacter l'Atelier</h4>
                            <div class="card p-4 border border-2 border-dashed border-primary bg-white" style="border-radius: 12px;">
                                <div class="fw-bold text-dark fs-6 mb-1">${echapperTexteHtml(data.tailor_shop)}</div>
                                <div class="text-muted fs-7 mb-3"><i class="fa-solid fa-map-pin me-1"></i> ${echapperTexteHtml(data.tailor_city)}, Maroc</div>
                                <div class="d-flex flex-column gap-2">
                                    <a href="tel:${data.tailor_phone}" class="btn btn-outline-primary btn-sm rounded-pill py-2 fs-7 fw-semibold">
                                        <i class="fa-solid fa-phone me-1"></i> Téléphone : ${echapperTexteHtml(data.tailor_phone)}
                                    </a>
                                    <a href="mailto:${data.tailor_email}" class="btn btn-outline-secondary btn-sm rounded-pill py-2 fs-7 fw-semibold">
                                        <i class="fa-solid fa-envelope me-1"></i> Email : ${echapperTexteHtml(data.tailor_email)}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        `;

        // Injecter dynamiquement les styles CSS de timeline colorée pour les nœuds actifs
        injecterCssTimelineTimeline();

    } catch (erreur) {
        masquerLoader();
        afficherToast(erreur.message || "Erreur de chargement du suivi.", "danger");
    }
}

function injecterCssTimelineTimeline() {
    const styleId = 'timeline-active-node-override-styles';
    let style = document.getElementById(styleId);
    if (!style) {
        style = document.createElement('style');
        style.id = styleId;
        style.innerHTML = `
            .tracking-timeline-bar .active-step .node-circle {
                border-color: #8b6e4e !important;
                background-color: #8b6e4e !important;
            }
            .tracking-timeline-bar .active-step .node-circle i {
                color: #ffffff !important;
            }
            .tracking-timeline-bar .active-step .node-label {
                color: #8b6e4e !important;
                font-weight: 700 !important;
            }
        `;
        document.head.appendChild(style);
    }
}
