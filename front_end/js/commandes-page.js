/*
================================================================
   KHAYATI - Orders Page Management (js/commandes-page.js)
   Status filters, interactive creation, and secure editing
================================================================
*/

let allOrders = [];

document.addEventListener('DOMContentLoaded', async function() {
    // 1. Secure page access
    const connected = await securePrivatePage();
    if (!connected) return;

    // 2. Initialize orders list
    await initOrdersPage();
});

async function initOrdersPage() {
    try {
        showLoader();
        
        // Load clients for form dropdowns
        const clients = await apiClientsListe();
        populateClientsSelect(clients);

        // Load orders
        allOrders = await apiCommandesListe();
        filterAndRenderOrders();

        // Attach filter listeners
        document.getElementById('search-order-input').addEventListener('input', filterAndRenderOrders);
        document.getElementById('status-filter-select').addEventListener('change', filterAndRenderOrders);

        // Trigger next code generation preview when opening the add order modal
        const addModal = document.getElementById('addOrderModal');
        if (addModal) {
            addModal.addEventListener('show.bs.modal', loadNextOrderCodes);
        }

        // Check if code parameter is passed in URL to edit/highlight
        const urlParams = new URLSearchParams(window.location.search);
        const codeUrl = urlParams.get('code') || '';
        if (codeUrl) {
            document.getElementById('search-order-input').value = codeUrl;
            filterAndRenderOrders();
        }

        hideLoader();
    } catch (error) {
        hideLoader();
        showToast("Error initializing orders page.", "danger");
    }
}

function populateClientsSelect(clients) {
    const selectAdd = document.getElementById('order-client-select');
    const selectEdit = document.getElementById('edit-order-client-select');
    
    if (selectAdd) {
        selectAdd.innerHTML = '<option value="">-- Choose a client --</option>';
        clients.forEach(c => {
            selectAdd.innerHTML += `<option value="${c.id}">${echapperTexteHtml(c.name)} (${echapperTexteHtml(c.phone)})</option>`;
        });
    }

    if (selectEdit) {
        selectEdit.innerHTML = '<option value="">-- Choose a client --</option>';
        clients.forEach(c => {
            selectEdit.innerHTML += `<option value="${c.id}">${echapperTexteHtml(c.name)}</option>`;
        });
    }
}

async function loadNextOrderCodes() {
    try {
        const codes = await apiCommandeProchainsCodes();
        document.getElementById('order-code-preview').value = codes.order_code;
        document.getElementById('order-tracking-preview').value = codes.tracking_code;
    } catch (e) {
        console.error("Error pre-loading sequential codes:", e);
    }
}

function filterAndRenderOrders() {
    const searchQuery = document.getElementById('search-order-input').value.toLowerCase();
    const statusFilter = document.getElementById('status-filter-select').value;
    const tableBody = document.getElementById('orders-table-body');
    
    if (!tableBody) return;
    tableBody.innerHTML = '';

    const filteredOrders = allOrders.filter(c => {
        const matchesQuery = c.order_code.toLowerCase().includes(searchQuery) ||
                             c.client_name.toLowerCase().includes(searchQuery) ||
                             c.clothing_type.toLowerCase().includes(searchQuery);
                                     
        const matchesStatus = statusFilter === '' || c.status === statusFilter;
        
        return matchesQuery && matchesStatus;
    });

    if (filteredOrders.length === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="8" class="text-center py-4 text-muted fs-7">
                    No orders match the search criteria.
                </td>
            </tr>
        `;
        return;
    }

    filteredOrders.forEach(c => {
        let badgeClass = 'bg-secondary';
        if (c.status === 'Pending') badgeClass = 'bg-warning text-dark';
        else if (c.status === 'In Progress') badgeClass = 'bg-info text-white';
        else if (c.status === 'Completed') badgeClass = 'bg-success text-white';
        else if (c.status === 'Delivered') badgeClass = 'bg-primary text-white';

        const remainingBalance = (parseFloat(c.price) || 0) - (parseFloat(c.advance_payment) || 0);

        tableBody.innerHTML += `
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
                <td class="text-success fw-semibold">+${parseFloat(c.advance_payment).toFixed(2)} DH</td>
                <td class="text-danger fw-semibold">${remainingBalance.toFixed(2)} DH</td>
                <td>
                    <div class="d-flex gap-2">
                        <button class="btn btn-outline-secondary btn-sm rounded-pill fs-8" onclick="openEditOrderModal(${c.id})">
                            <i class="fa-solid fa-pen-to-square"></i> Edit
                        </button>
                        <button class="btn btn-outline-danger btn-sm rounded-circle" style="width: 30px; height: 30px; padding:0; display:flex; align-items:center; justify-content:center;" onclick="deleteOrder(${c.id})">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    });
}

// --- SUBMIT NEW ORDER ---
async function addOrderSubmit(event) {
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
        showToast("Please fill in all required fields (Client, Clothing Type, Price).", "warning");
        return;
    }

    try {
        showLoader();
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
        hideLoader();

        showToast("Order created successfully!", "success");
        
        // Hide modal
        const modalEl = document.getElementById('addOrderModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();
        
        // Reset form
        document.getElementById('add-order-form').reset();
        
        await initOrdersPage();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error creating order.", "danger");
    }
}

// --- SUBMIT MODIFY ORDER ---
let editOrderId = null;

function openEditOrderModal(id) {
    const order = allOrders.find(o => parseInt(o.id) === parseInt(id));
    if (!order) return;

    editOrderId = parseInt(id);
    
    // Fill fields
    document.getElementById('edit-order-client-select').value = order.client_id;
    document.getElementById('edit-order-clothing-type').value = order.clothing_type;
    document.getElementById('edit-order-price').value = order.price;
    document.getElementById('edit-order-advance-payment').value = order.advance_payment;
    document.getElementById('edit-order-delivery-date').value = order.delivery_date || '';
    document.getElementById('edit-order-description').value = order.description || '';
    document.getElementById('edit-order-status').value = order.status;
    document.getElementById('edit-order-comment').value = order.comment || '';

    // Lock non-modifiable fields
    document.getElementById('edit-order-code').value = order.order_code;
    document.getElementById('edit-order-tracking').value = order.tracking_code;

    const modal = new bootstrap.Modal(document.getElementById('editOrderModal'));
    modal.show();
}

async function modifyOrderSubmit(event) {
    event.preventDefault();
    
    if (!editOrderId) return;

    const clothingType = document.getElementById('edit-order-clothing-type').value;
    const price = document.getElementById('edit-order-price').value;
    const advancePayment = document.getElementById('edit-order-advance-payment').value;
    const deliveryDate = document.getElementById('edit-order-delivery-date').value;
    const description = document.getElementById('edit-order-description').value;
    const status = document.getElementById('edit-order-status').value;
    const comment = document.getElementById('edit-order-comment').value;

    if (!clothingType || !price) {
        showToast("Clothing type and total price are required fields.", "warning");
        return;
    }

    try {
        showLoader();
        await apiCommandeModifier({
            id: editOrderId,
            clothing_type: clothingType,
            price: price,
            advance_payment: advancePayment,
            delivery_date: deliveryDate,
            description: description,
            status: status,
            comment: comment
        });
        hideLoader();

        showToast("Order updated successfully!", "success");

        const modalEl = document.getElementById('editOrderModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        await initOrdersPage();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error updating order.", "danger");
    }
}

// --- DELETE ORDER ---
async function deleteOrder(id) {
    const order = allOrders.find(o => parseInt(o.id) === parseInt(id));
    if (!order) return;

    if (!confirm(`⚠️ Do you confirm the permanent deletion of order #${order.order_code} for client ${order.client_name}?\nThis action is irreversible.`)) {
        return;
    }

    try {
        showLoader();
        await apiCommandeSupprimer(id);
        hideLoader();

        showToast("Order deleted successfully.", "success");
        await initOrdersPage();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error deleting order.", "danger");
    }
}

// Attach event listeners
document.addEventListener('DOMContentLoaded', () => {
    const addForm = document.getElementById('add-order-form');
    if (addForm) {
        addForm.addEventListener('submit', addOrderSubmit);
    }
    const editForm = document.getElementById('edit-order-form');
    if (editForm) {
        editForm.addEventListener('submit', modifyOrderSubmit);
    }
});

// Attach helper functions to window for onclick bindings
window.openEditOrderModal = openEditOrderModal;
window.deleteOrder = deleteOrder;
