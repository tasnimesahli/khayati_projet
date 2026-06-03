/*
================================================================
   KHAYATI - Dashboard Page Management (js/dashboard-page.js)
   Real-time statistics and recent orders listing
================================================================
*/

document.addEventListener('DOMContentLoaded', async function() {
    // 1. Secure page access
    const connected = await securePrivatePage();
    if (!connected) return;

    // 2. Load dashboard data
    await loadDashboardData();
});

async function loadDashboardData() {
    const tailor = getLocalTailor();
    if (!tailor) return;

    // Greet the artisan
    const greetingEl = document.getElementById('dashboard-tailor-name');
    if (greetingEl) {
        greetingEl.textContent = tailor.fullname;
    }

    const shopNameEl = document.getElementById('dashboard-shop-name');
    if (shopNameEl) {
        shopNameEl.textContent = tailor.shop || 'My Workshop';
    }

    try {
        showLoader();
        // Retrieve orders and clients in parallel
        const [orders, clients] = await Promise.all([
            apiCommandesListe(),
            apiClientsListe()
        ]);
        hideLoader();

        // 3. Calculate key statistics
        const totalClients = clients.length;
        const totalOrders = orders.length;
        
        let activeOrders = 0;

        orders.forEach(c => {
            if (c.status === 'Pending' || c.status === 'In Progress') {
                activeOrders++;
            }
        });

        // 4. Inject statistics into the DOM
        document.getElementById('stat-clients-count').textContent = totalClients;
        document.getElementById('stat-orders-count').textContent = totalOrders;
        document.getElementById('stat-orders-active').textContent = activeOrders;

        // 5. Inject recent orders table (max 5)
        const recentOrdersContainer = document.getElementById('recent-orders-list');
        if (recentOrdersContainer) {
            recentOrdersContainer.innerHTML = '';
            
            const recentOrders = orders.slice(0, 5);
            if (recentOrders.length === 0) {
                recentOrdersContainer.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted fs-7">
                            No orders registered yet. Click "New Order" to start!
                        </td>
                    </tr>
                `;
            } else {
                recentOrders.forEach(c => {
                    let badgeClass = 'bg-secondary';
                    if (c.status === 'Pending') badgeClass = 'bg-warning text-dark';
                    else if (c.status === 'In Progress') badgeClass = 'bg-info text-white';
                    else if (c.status === 'Completed') badgeClass = 'bg-success text-white';
                    else if (c.status === 'Delivered') badgeClass = 'bg-primary text-white';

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
                                    <i class="fa-solid fa-eye me-1"></i> Manage
                                </a>
                            </td>
                        </tr>
                    `;
                });
            }
        }

    } catch (error) {
        hideLoader();
        showToast("Error retrieving dashboard statistics.", "danger");
    }
}
