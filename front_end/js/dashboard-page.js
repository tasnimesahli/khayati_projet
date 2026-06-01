/*
================================================================
   KHAYATI - Gestion de la Page Dashboard (js/dashboard-page.js)
   Statistiques en temps réel et liste des commandes récentes
================================================================
*/

document.addEventListener('DOMContentLoaded', async function() {
    // 1. Sécuriser l'accès à la page
    const connecte = await securiserPagePrivee();
    if (!connecte) return;

    // 2. Charger les données du dashboard
    await chargerDonneesDashboard();
});

async function chargerDonneesDashboard() {
    const tailleur = lireTailleurLocal();
    if (!tailleur) return;

    // Saluer l'artisan
    const salutationEl = document.getElementById('dashboard-tailor-name');
    if (salutationEl) {
        salutationEl.textContent = tailleur.fullname;
    }

    const shopNameEl = document.getElementById('dashboard-shop-name');
    if (shopNameEl) {
        shopNameEl.textContent = tailleur.shop || 'Mon Atelier';
    }

    try {
        afficherLoader();
        // Récupérer commandes et clients en parallèle
        const [commandes, clients] = await Promise.all([
            apiCommandesListe(),
            apiClientsListe()
        ]);
        masquerLoader();

        // 3. Calculer les statistiques clé
        const totalClients = clients.length;
        const totalCommandes = commandes.length;
        
        let commandesEnCours = 0;
        let chiffreAffaires = 0.0;
        let avancesRecues = 0.0;

        commandes.forEach(c => {
            const prix = parseFloat(c.price) || 0;
            const avance = parseFloat(c.advance_payment) || 0;

            chiffreAffaires += prix;
            avancesRecues += avance;

            if (c.status === 'En cours' || c.status === 'A faire') {
                commandesEnCours++;
            }
        });

        const soldeRestant = chiffreAffaires - avancesRecues;

        // 4. Injecter les statistiques dans le DOM
        document.getElementById('stat-clients-count').textContent = totalClients;
        document.getElementById('stat-orders-count').textContent = totalCommandes;
        document.getElementById('stat-orders-active').textContent = commandesEnCours;
        document.getElementById('stat-revenue-total').textContent = chiffreAffaires.toFixed(2) + ' DH';
        document.getElementById('stat-advance-paid').textContent = avancesRecues.toFixed(2) + ' DH';
        document.getElementById('stat-balance-pending').textContent = soldeRestant.toFixed(2) + ' DH';

        // 5. Injecter le tableau des commandes récentes (max 5)
        const recentOrdersContainer = document.getElementById('recent-orders-list');
        if (recentOrdersContainer) {
            recentOrdersContainer.innerHTML = '';
            
            const commandesRecentes = commandes.slice(0, 5);
            if (commandesRecentes.length === 0) {
                recentOrdersContainer.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted fs-7">
                            Aucune commande enregistrée pour le moment. Cliquez sur "Nouvelle Commande" pour commencer !
                        </td>
                    </tr>
                `;
            } else {
                commandesRecentes.forEach(c => {
                    let badgeClass = 'bg-secondary';
                    if (c.status === 'A faire') badgeClass = 'bg-warning text-dark';
                    else if (c.status === 'En cours') badgeClass = 'bg-info text-white';
                    else if (c.status === 'Termine') badgeClass = 'bg-success text-white';
                    else if (c.status === 'Livre') badgeClass = 'bg-primary text-white';

                    recentOrdersContainer.innerHTML += `
                        <tr class="align-middle">
                            <td class="fw-semibold text-primary">#${echapperTexteHtml(c.order_code)}</td>
                            <td>
                                <div class="fw-semibold text-dark">${echapperTexteHtml(c.client_name)}</div>
                                <div class="text-muted fs-8">${echapperTexteHtml(c.client_phone)}</div>
                            </td>
                            <td><span class="badge rounded-pill px-3 py-1.5 fs-8 text-white text-uppercase" style="background-color: var(--badge-bg);">${echapperTexteHtml(c.clothing_type)}</span></td>
                            <td><span class="badge ${badgeClass} px-3 py-1.5 fs-8 text-uppercase">${echapperTexteHtml(c.status)}</span></td>
                            <td class="fw-semibold">${parseFloat(c.price).toFixed(2)} DH</td>
                            <td class="text-success fw-medium">+${parseFloat(c.advance_payment).toFixed(2)} DH</td>
                            <td>
                                <a href="commandes.html?code=${c.order_code}" class="btn btn-outline-primary btn-sm rounded-pill px-3 fs-8">
                                    <i class="fa-solid fa-eye me-1"></i> Gérer
                                </a>
                            </td>
                        </tr>
                    `;
                });
            }
        }

    } catch (erreur) {
        masquerLoader();
        afficherToast("Erreur lors de la récupération des statistiques.", "danger");
    }
}
