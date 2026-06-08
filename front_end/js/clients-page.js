/*
================================================================
   KHAYATI - Clients Directory (js/clients-page.js)
================================================================
*/

let allClients = [];

document.addEventListener('DOMContentLoaded', async function() {
    const connected = await securePrivatePage();
    if (!connected) return;

    await loadClientsList();

    // Live search listener
    document.getElementById('search-client-input').addEventListener('input', filterClients);
    
    // Add client form listener
    document.getElementById('add-client-form').addEventListener('submit', addClientSubmit);
});

async function loadClientsList() {
    try {
        showLoader();
        allClients = await apiClientsListe();
        hideLoader();
        
        filterClients();
    } catch (error) {
        hideLoader();
        showToast("Error retrieving clients.", "danger");
    }
}

function filterClients() {
    const searchQuery = document.getElementById('search-client-input').value.toLowerCase();
    const grid = document.getElementById('clients-list-grid');
    if (!grid) return;

    grid.innerHTML = '';

    const filteredClients = allClients.filter(c => {
        return c.name.toLowerCase().includes(searchQuery) ||
               c.phone.toLowerCase().includes(searchQuery) ||
               (c.email && c.email.toLowerCase().includes(searchQuery));
    });

    if (filteredClients.length === 0) {
        grid.innerHTML = `
            <div class="col-12 text-center text-muted py-5">
                <i class="fa-solid fa-users-slash fs-2 mb-2 d-block"></i>
                No client matches your search.
            </div>
        `;
        return;
    }

    filteredClients.forEach(c => {
        const genderIcon = c.gender === 'M' ? 'fa-mars text-info' : 'fa-venus text-danger';
        const genderBadge = c.gender === 'M' ? 'Male' : 'Female';
        const badgeClass = c.gender === 'M' ? 'bg-info' : 'bg-danger-subtle text-danger';
        const addedDate = c.created_at ? new Date(c.created_at).toLocaleDateString('en-US') : '';
        const clientInfo = c.email || c.address || (addedDate ? 'Added ' + addedDate : 'Client profile');
        const clientInfoIcon = c.email ? 'fa-envelope' : (c.address ? 'fa-location-dot' : 'fa-calendar-plus');

        grid.innerHTML += `
            <div class="col-md-6 col-lg-4">
                <div class="card card-khayati border-0 p-4 h-100 d-flex flex-column justify-content-between">
                    <div class="zellige-accent position-absolute top-0 start-0" style="height: 4px;"></div>
                    
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="badge ${badgeClass} rounded-pill px-2.5 py-1.5 fs-8 text-uppercase"><i class="fa-solid ${genderIcon} me-1"></i> ${genderBadge}</span>
                            <span class="text-muted fs-8 text-truncate ms-2"><i class="fa-solid ${clientInfoIcon} me-1"></i>${echapperTexteHtml(clientInfo)}</span>
                        </div>

                        <h3 class="fw-bold text-dark fs-5 mb-1">${echapperTexteHtml(c.name)}</h3>
                        <div class="text-primary fw-medium fs-7 mb-3"><i class="fa-solid fa-phone me-1"></i> ${echapperTexteHtml(c.phone)}</div>
                        
                        <div class="bg-light p-3 rounded mb-3 fs-8" style="font-family: monospace;">
                            <div class="d-flex justify-content-between mb-1">
                                <span>Shoulders:</span> <strong class="text-dark">${c.shoulders || '-'}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Chest:</span> <strong class="text-dark">${c.chest || '-'}</strong>
                            </div>
                            <div class="d-flex justify-content-between mb-1">
                                <span>Length:</span> <strong class="text-dark">${c.total_length || '-'}</strong>
                            </div>
                        </div>
                    </div>

                    <div class="border-top pt-3 mt-auto d-flex gap-2">
                        <a href="client_profile.html?id=${c.id}" class="btn btn-outline-primary btn-sm rounded-pill flex-grow-1 py-2 fs-7 fw-semibold">
                            <i class="fa-solid fa-ruler-combined me-1"></i> Profile & Measurements
                        </a>
                        <button class="btn btn-outline-danger btn-sm rounded-circle" style="width: 38px; height: 38px; padding:0; display:flex; align-items:center; justify-content:center;" onclick="deleteClient(${c.id}, '${c.name.replace(/'/g, "\\'")}')">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>
        `;
    });
}

async function addClientSubmit(e) {
    e.preventDefault();

    const name = document.getElementById('cli-name').value.trim();
    const phone = document.getElementById('cli-phone').value.trim();
    const email = document.getElementById('cli-email').value.trim();
    const gender = document.getElementById('cli-gender').value;
    const address = document.getElementById('cli-address').value.trim();

    const shoulders = document.getElementById('cli-shoulders').value.trim();
    const chest = document.getElementById('cli-chest').value.trim();
    const waist = document.getElementById('cli-waist').value.trim();
    const hips = document.getElementById('cli-hips').value.trim();
    const sleeves = document.getElementById('cli-sleeves').value.trim();
    const neck = document.getElementById('cli-neck').value.trim();
    const total_length = document.getElementById('cli-length').value.trim();

    if (!name || !phone) {
        showToast("Name and phone number are required fields.", "warning");
        return;
    }

    try {
        showLoader();
        await apiClientCreer({
            name: name,
            phone: phone,
            email: email,
            gender: gender,
            address: address,
            shoulders: shoulders,
            chest: chest,
            waist: waist,
            hips: hips,
            sleeves: sleeves,
            neck: neck,
            total_length: total_length
        });
        hideLoader();

        showToast("Client card created successfully!", "success");
        
        // Hide modal
        const modalEl = document.getElementById('addClientModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        // Reset form
        document.getElementById('add-client-form').reset();

        await loadClientsList();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error creating client card.", "danger");
    }
}

async function deleteClient(id, name) {
    if (!confirm(`⚠️ Do you confirm the permanent deletion of the client card for "${name}"?\nThis action will also delete all associated sewing orders.`)) {
        return;
    }

    try {
        showLoader();
        await apiClientSupprimer(id);
        hideLoader();

        showToast("Client card deleted successfully.", "success");
        await loadClientsList();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error during deletion.", "danger");
    }
}

// Bind to window for onclick triggers
window.deleteClient = deleteClient;
window.filterClients = filterClients;
