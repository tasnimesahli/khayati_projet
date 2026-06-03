/*
================================================================
   KHAYATI - Client Profile Details (js/client-profile-page.js)
================================================================
*/

let currentClient = null;
let clientId = 0;

document.addEventListener('DOMContentLoaded', async function() {
    const connected = await securePrivatePage();
    if (!connected) return;

    // Retrieve client ID from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    clientId = parseInt(urlParams.get('id') || 0);

    if (clientId <= 0) {
        showToast("Client identifier missing.", "danger");
        setTimeout(() => { window.location.href = "clients.html"; }, 1500);
        return;
    }

    await loadProfileAndOrders();
    
    // Attach form submit handler
    document.getElementById('edit-client-form').addEventListener('submit', modifyClientSubmit);
});

async function loadProfileAndOrders() {
    try {
        showLoader();
        
        // Retrieve clients and locate the target client
        const clients = await apiClientsListe();
        currentClient = clients.find(c => c.id === clientId);

        if (!currentClient) {
            hideLoader();
            showToast("The requested client does not exist or does not belong to you.", "danger");
            setTimeout(() => { window.location.href = "clients.html"; }, 1500);
            return;
        }

        // Fetch all orders and filter by this client
        const orders = await apiCommandesListe();
        const clientOrders = orders.filter(o => o.client_id === clientId);

        hideLoader();

        // 1. Render contact details
        document.getElementById('cli-profile-name').textContent = currentClient.name;
        document.getElementById('cli-profile-gender').textContent = currentClient.gender === 'M' ? 'Male' : 'Female';
        document.getElementById('cli-profile-phone').textContent = currentClient.phone;
        document.getElementById('cli-profile-email').textContent = currentClient.email || 'Not specified';
        document.getElementById('cli-profile-address').textContent = currentClient.address || 'Not specified';

        // 2. Render measurements
        document.getElementById('m-shoulders').textContent = currentClient.shoulders || '-';
        document.getElementById('m-chest').textContent = currentClient.chest || '-';
        document.getElementById('m-waist').textContent = currentClient.waist || '-';
        document.getElementById('m-hips').textContent = currentClient.hips || '-';
        document.getElementById('m-sleeves').textContent = currentClient.sleeves || '-';
        document.getElementById('m-neck').textContent = currentClient.neck || '-';
        document.getElementById('m-length').textContent = currentClient.total_length || '-';

        // Pre-fill edit modal form fields
        document.getElementById('edit-cli-name').value = currentClient.name;
        document.getElementById('edit-cli-phone').value = currentClient.phone;
        document.getElementById('edit-cli-email').value = currentClient.email || '';
        document.getElementById('edit-cli-gender').value = currentClient.gender;
        document.getElementById('edit-cli-address').value = currentClient.address || '';
        
        document.getElementById('edit-cli-shoulders').value = currentClient.shoulders || '';
        document.getElementById('edit-cli-chest').value = currentClient.chest || '';
        document.getElementById('edit-cli-waist').value = currentClient.waist || '';
        document.getElementById('edit-cli-hips').value = currentClient.hips || '';
        document.getElementById('edit-cli-sleeves').value = currentClient.sleeves || '';
        document.getElementById('edit-cli-neck').value = currentClient.neck || '';
        document.getElementById('edit-cli-length').value = currentClient.total_length || '';

        // 3. Render orders history table
        const tableHistory = document.getElementById('client-orders-history-body');
        tableHistory.innerHTML = '';

        if (clientOrders.length === 0) {
            tableHistory.innerHTML = `
                <tr>
                    <td colspan="5" class="text-center py-4 text-muted fs-7">
                        No orders recorded for this client.
                    </td>
                </tr>
            `;
        } else {
            clientOrders.forEach(o => {
                let badgeClass = 'bg-secondary';
                if (o.status === 'Pending') badgeClass = 'bg-warning text-dark';
                else if (o.status === 'In Progress') badgeClass = 'bg-info text-white';
                else if (o.status === 'Completed') badgeClass = 'bg-success text-white';
                else if (o.status === 'Delivered') badgeClass = 'bg-primary text-white';

                const dateStr = o.delivery_date ? new Date(o.delivery_date).toLocaleDateString('en-US') : 'Not scheduled';

                tableHistory.innerHTML += `
                    <tr class="align-middle">
                        <td class="fw-semibold text-primary">#${echapperTexteHtml(o.order_code)}</td>
                        <td><span class="badge bg-light text-dark border rounded-pill px-2.5 py-1 fs-8">${echapperTexteHtml(o.clothing_type)}</span></td>
                        <td><span class="badge ${badgeClass} px-2.5 py-1 fs-8 text-uppercase">${echapperTexteHtml(o.status)}</span></td>
                        <td class="fw-semibold">${parseFloat(o.price).toFixed(2)} DH</td>
                        <td class="text-muted fs-8"><i class="fa-regular fa-calendar me-1"></i> ${dateStr}</td>
                    </tr>
                `;
            });
        }

    } catch (error) {
        hideLoader();
        showToast("Error loading client profile.", "danger");
    }
}

async function modifyClientSubmit(e) {
    e.preventDefault();

    const name = document.getElementById('edit-cli-name').value.trim();
    const phone = document.getElementById('edit-cli-phone').value.trim();
    const email = document.getElementById('edit-cli-email').value.trim();
    const gender = document.getElementById('edit-cli-gender').value;
    const address = document.getElementById('edit-cli-address').value.trim();

    const shoulders = document.getElementById('edit-cli-shoulders').value.trim();
    const chest = document.getElementById('edit-cli-chest').value.trim();
    const waist = document.getElementById('edit-cli-waist').value.trim();
    const hips = document.getElementById('edit-cli-hips').value.trim();
    const sleeves = document.getElementById('edit-cli-sleeves').value.trim();
    const neck = document.getElementById('edit-cli-neck').value.trim();
    const total_length = document.getElementById('edit-cli-length').value.trim();

    if (!name || !phone) {
        showToast("Name and phone number are required fields.", "warning");
        return;
    }

    try {
        showLoader();
        await apiClientModifier({
            id: clientId,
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

        showToast("Client profile and measurements updated successfully!", "success");

        // Hide edit modal
        const modalEl = document.getElementById('editClientModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        await loadProfileAndOrders();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error updating profile.", "danger");
    }
}

window.loadProfileAndOrders = loadProfileAndOrders;
window.modifyClientSubmit = modifyClientSubmit;
