/*
================================================================
   KHAYATI - Gestion de la Page Commandes (js/commandes-page.js)
   Filtres de statut, création interactive et édition sécurisée
================================================================
*/

let toutesLesCommandes = [];

document.addEventListener('DOMContentLoaded', async function() {
    // 1. Sécuriser l'accès à la page
    const connecte = await securiserPagePrivee();
    if (!connecte) return;

    // 2. Charger les listes de départ
    await initialiserPageCommandes();
});

async function initialiserPageCommandes() {
    try {
        afficherLoader();
        
        // Charger les clients pour les listes déroulantes de formulaire
        const clients = await apiClientsListe();
        peuplerSelectClients(clients);

        // Charger les commandes
        toutesLesCommandes = await apiCommandesListe();
        filtrerEtAfficherCommandes();

        // Écouteurs d'événements pour le filtre de recherche et de statut
        document.getElementById('search-order-input').addEventListener('input', filtrerEtAfficherCommandes);
        document.getElementById('status-filter-select').addEventListener('change', filtrerEtAfficherCommandes);

        // Déclencher le chargement des prochains codes lors de l'ouverture du modal d'ajout
        const modalAjout = document.getElementById('addOrderModal');
        if (modalAjout) {
            modalAjout.addEventListener('show.bs.modal', chargerProchainsCodesModaux);
        }

        masquerLoader();
    } catch (erreur) {
        masquerLoader();
        afficherToast("Erreur d'initialisation des commandes.", "danger");
    }
}

function peuplerSelectClients(clients) {
    const selectAdd = document.getElementById('order-client-select');
    const selectEdit = document.getElementById('edit-order-client-select');
    
    if (selectAdd) {
        selectAdd.innerHTML = '<option value="">-- Choisir un client --</option>';
        clients.forEach(c => {
            selectAdd.innerHTML += `<option value="${c.id}">${echapperTexteHtml(c.name)} (${echapperTexteHtml(c.phone)})</option>`;
        });
    }

    if (selectEdit) {
        selectEdit.innerHTML = '<option value="">-- Choisir un client --</option>';
        clients.forEach(c => {
            selectEdit.innerHTML += `<option value="${c.id}">${echapperTexteHtml(c.name)}</option>`;
        });
    }
}

async function chargerProchainsCodesModaux() {
    try {
        const codes = await apiCommandeProchainsCodes();
        document.getElementById('order-code-preview').value = codes.order_code;
        document.getElementById('order-tracking-preview').value = codes.tracking_code;
    } catch (e) {
        console.error("Erreur de pré-chargement des codes séquentiels.", e);
    }
}

function filtrerEtAfficherCommandes() {
    const recherche = document.getElementById('search-order-input').value.toLowerCase();
    const filtreStatut = document.getElementById('status-filter-select').value;
    const conteneurTable = document.getElementById('orders-table-body');
    
    if (!conteneurTable) return;
    conteneurTable.innerHTML = '';

    const commandesFiltrees = toutesLesCommandes.filter(c => {
        const correspondRecherche = c.order_code.toLowerCase().includes(recherche) ||
                                     c.client_name.toLowerCase().includes(recherche) ||
                                     c.clothing_type.toLowerCase().includes(recherche);
                                     
        const correspondStatut = filtreStatut === '' || c.status === filtreStatut;
        
        return correspondRecherche && correspondStatut;
    });

    if (commandesFiltrees.length === 0) {
        conteneurTable.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-4 text-muted fs-7">
                    Aucune commande ne correspond aux critères de recherche.
                </td>
            </tr>
        `;
        return;
    }

    commandesFiltrees.forEach(c => {
        let badgeClass = 'bg-secondary';
        if (c.status === 'A faire') badgeClass = 'bg-warning text-dark';
        else if (c.status === 'En cours') badgeClass = 'bg-info text-white';
        else if (c.status === 'Termine') badgeClass = 'bg-success text-white';
        else if (c.status === 'Livre') badgeClass = 'bg-primary text-white';

        const resteAPayer = (parseFloat(c.price) || 0) - (parseFloat(c.advance_payment) || 0);

        conteneurTable.innerHTML += `
            <tr class="align-middle">
                <td class="fw-semibold text-primary">#${echapperTexteHtml(c.order_code)}</td>
                <td>
                    <div class="fw-bold text-dark">${echapperTexteHtml(c.client_name)}</div>
                    <div class="text-muted fs-8">${echapperTexteHtml(c.client_phone)}</div>
                </td>
                <td>
                    <span class="badge rounded-pill px-3 py-1.5 fs-8 text-uppercase" style="background-color: #f6ebd8; color: #8b6e4e;">
                        ${echapperTexteHtml(c.clothing_type)}
                    </span>
                </td>
                <td><span class="badge ${badgeClass} px-3 py-1.5 fs-8 text-uppercase">${echapperTexteHtml(c.status)}</span></td>
                <td class="fw-semibold">${parseFloat(c.price).toFixed(2)} DH</td>
                <td class="text-success font-medium">+${parseFloat(c.advance_payment).toFixed(2)} DH</td>
                <td class="text-danger fw-semibold">${resteAPayer.toFixed(2)} DH</td>
                <td>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary btn-sm rounded-pill fs-8" onclick="ouvrirModalEditionCommande(${c.id})">
                            <i class="fa-solid fa-pen-to-square"></i> Modifier
                        </button>
                        <button class="btn btn-outline-danger btn-sm rounded-circle" style="width: 30px; height: 30px; padding:0; display:flex; align-items:center; justify-content:center;" onclick="supprimerCommande(${c.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
}

// --- SOUMISSION NOUVELLE COMMANDE ---
async function ajouterCommandeSubmit(event) {
    event.preventDefault();
    
    const clientId = document.getElementById('order-client-select').value;
    const clothingType = document.getElementById('order-clothing-type').value;
    const price = document.getElementById('order-price').value;
    const advancePayment = document.getElementById('order-advance-payment').value;
    const deliveryDate = document.getElementById('order-delivery-date').value;
    const description = document.getElementById('order-description').value;
    const status = document.getElementById('order-status').value;
    const comment = document.getElementById('order-comment').value;

    if (!clientId || !clothingType || !price) {
        afficherToast("Veuillez remplir tous les champs obligatoires (Client, Type, Prix).", "warning");
        return;
    }

    try {
        afficherLoader();
        await apiCommandeCreer({
            client_id: clientId,
            clothing_type: clothingType,
            price: price,
            advance_payment: advancePayment,
            delivery_date: deliveryDate,
            description: description,
            status: status,
            comment: comment
        });
        masquerLoader();

        afficherToast("Commande créée avec succès !", "success");
        
        // Fermer le modal et rafraîchir
        const modalEl = document.getElementById('addOrderModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();
        
        // Réinitialiser le formulaire
        document.getElementById('add-order-form').reset();
        
        await initialiserPageCommandes();
    } catch (erreur) {
        masquerLoader();
        afficherToast(erreur.message || "Erreur de création de commande.", "danger");
    }
}

// --- SOUMISSION MODIFICATION COMMANDE ---
let editCommandId = null;

function ouvrirModalEditionCommande(id) {
    const c = toutesLesCommandes.find(o => o.id === id);
    if (!c) return;

    editCommandId = id;
    
    // Remplir les champs
    document.getElementById('edit-order-client-select').value = c.client_id;
    document.getElementById('edit-order-clothing-type').value = c.clothing_type;
    document.getElementById('edit-order-price').value = c.price;
    document.getElementById('edit-order-advance-payment').value = c.advance_payment;
    document.getElementById('edit-order-delivery-date').value = c.delivery_date || '';
    document.getElementById('edit-order-description').value = c.description || '';
    document.getElementById('edit-order-status').value = c.status;
    document.getElementById('edit-order-comment').value = c.comment || '';

    // Verrouiller les champs d'information statiques
    document.getElementById('edit-order-code').value = c.order_code;
    document.getElementById('edit-order-tracking').value = c.tracking_code;

    const modal = new bootstrap.Modal(document.getElementById('editOrderModal'));
    modal.show();
}

async function modifierCommandeSubmit(event) {
    event.preventDefault();
    
    if (!editCommandId) return;

    const clothingType = document.getElementById('edit-order-clothing-type').value;
    const price = document.getElementById('edit-order-price').value;
    const advancePayment = document.getElementById('edit-order-advance-payment').value;
    const deliveryDate = document.getElementById('edit-order-delivery-date').value;
    const description = document.getElementById('edit-order-description').value;
    const status = document.getElementById('edit-order-status').value;
    const comment = document.getElementById('edit-order-comment').value;

    if (!clothingType || !price) {
        afficherToast("Le type de vêtement et le prix total sont obligatoires.", "warning");
        return;
    }

    try {
        afficherLoader();
        await apiCommandeModifier({
            id: editCommandId,
            clothing_type: clothingType,
            price: price,
            advance_payment: advancePayment,
            delivery_date: deliveryDate,
            description: description,
            status: status,
            comment: comment
        });
        masquerLoader();

        afficherToast("La commande a été mise à jour.", "success");

        const modalEl = document.getElementById('editOrderModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        await initialiserPageCommandes();
    } catch (erreur) {
        masquerLoader();
        afficherToast(erreur.message || "Erreur de modification de la commande.", "danger");
    }
}

// --- SUPPRESSION COMMANDE ---
async function supprimerCommande(id) {
    const c = toutesLesCommandes.find(o => o.id === id);
    if (!c) return;

    if (!confirm(`⚠️ Confirmez-vous la suppression définitive de la commande #${c.order_code} de la cliente ${c.client_name} ?\nCette action est irréversible.`)) {
        return;
    }

    try {
        afficherLoader();
        await apiCommandeSupprimer(id);
        masquerLoader();

        afficherToast("Commande supprimée avec succès.", "success");
        await initialiserPageCommandes();
    } catch (erreur) {
        masquerLoader();
        afficherToast(erreur.message || "Erreur de suppression de la commande.", "danger");
    }
}

// Rattachement des formulaires aux événements
document.addEventListener('DOMContentLoaded', () => {
    const addForm = document.getElementById('add-order-form');
    if (addForm) {
        addForm.addEventListener('submit', ajouterCommandeSubmit);
    }
    const editForm = document.getElementById('edit-order-form');
    if (editForm) {
        editForm.addEventListener('submit', modifierCommandeSubmit);
    }
});
