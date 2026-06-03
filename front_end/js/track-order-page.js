/*
================================================================
   KHAYATI - Customer Garment Tracking (js/track-order-page.js)
   Public order tracking search and timeline rendering
================================================================
*/

document.addEventListener('DOMContentLoaded', function() {
    // 1. Check if a tracking code is provided in URL query parameters (e.g. ?code=TRK-1001)
    const urlParams = new URLSearchParams(window.location.search);
    const codeUrl = urlParams.get('code') || '';
    
    if (codeUrl) {
        document.getElementById('tracking-code-input').value = codeUrl;
        searchOrderTracking(codeUrl);
    }

    // Attach listener to search form
    const form = document.getElementById('tracking-search-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            const codeInput = document.getElementById('tracking-code-input').value.trim();
            if (codeInput) {
                searchOrderTracking(codeInput);
            } else {
                showToast("Please enter a valid tracking code.", "warning");
            }
        });
    }
});

async function searchOrderTracking(code) {
    const resultCard = document.getElementById('tracking-result-card');
    const welcomeCard = document.getElementById('tracking-welcome-card');
    
    if (!resultCard) return;

    try {
        showLoader();
        const data = await apiRechercherParTracking(code);
        hideLoader();

        if (welcomeCard) welcomeCard.style.display = 'none';
        resultCard.style.display = 'block';

        if (!data || data.found === false) {
            // Render no result state
            resultCard.innerHTML = `
                <div class="card card-khayati border-0 p-5 text-center shadow-lg">
                    <div class="text-danger fs-1 mb-3"><i class="fa-solid fa-circle-exclamation"></i></div>
                    <h3 class="fw-bold text-dark mb-2">No Order Found</h3>
                    <p class="text-muted fs-6 mb-4">The tracking code <strong class="text-primary">${echapperTexteHtml(code)}</strong> does not match any active record in the database.</p>
                    <button class="btn btn-primary btn-khayati rounded-pill px-4" onclick="location.reload()">Reset Search</button>
                </div>
            `;
            return;
        }

        // Parse metrics
        const price = parseFloat(data.price) || 0;
        const advance = parseFloat(data.advance_payment) || 0;
        const balance = price - advance;
        
        const deliveryDateStr = data.delivery_date 
            ? new Date(data.delivery_date).toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) 
            : 'Not scheduled';

        // 2. Determine step index based on English status ENUM values
        let step = 1;
        if (data.status === 'Pending') step = 1;
        else if (data.status === 'In Progress') step = 2;
        else if (data.status === 'Completed') step = 3;
        else if (data.status === 'Delivered') step = 4;

        const activeClass = 'active-step';
        const class1 = step >= 1 ? activeClass : '';
        const class2 = step >= 2 ? activeClass : '';
        const class3 = step >= 3 ? activeClass : '';
        const class4 = step >= 4 ? activeClass : '';

        // 3. Render complete result card
        resultCard.innerHTML = `
            <div class="card card-khayati border-0 shadow-lg mb-4 overflow-hidden" style="border-radius: 16px;">
                <div class="zellige-accent" style="height: 6px; background: linear-gradient(90deg, #e67e22 0%, #f39c12 100%);"></div>
                <div class="card-body p-4 p-md-5">
                    
                    <!-- Header -->
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-5 pb-4 border-bottom">
                        <div>
                            <span class="badge bg-primary text-white text-uppercase rounded-pill px-3 py-1.5 fs-8 mb-2" style="background-color: var(--badge-bg) !important; color: var(--primary-color) !important;">
                                ${echapperTexteHtml(data.clothing_type)}
                            </span>
                            <h2 class="fw-bold text-dark mb-0">Order Tracking: ${echapperTexteHtml(data.order_code)}</h2>
                            <p class="text-muted fs-7 mb-0 mt-1">Managed by: <strong class="text-primary">${echapperTexteHtml(data.tailor_shop)}</strong> (${echapperTexteHtml(data.tailor_name)})</p>
                        </div>
                        <div class="text-md-end">
                            <div class="fs-7 text-muted">Current Status</div>
                            <div class="fs-4 fw-bold text-primary mt-1">${echapperTexteHtml(data.status)}</div>
                        </div>
                    </div>

                    <!-- 4. VISUAL TIMELINE PROGRESS BAR -->
                    <div class="tracking-timeline-container mb-5 py-4">
                        <div class="tracking-timeline-bar" style="position: relative; display: flex; justify-content: space-between; align-items: center; width: 100%;">
                            <!-- Background line -->
                            <div class="timeline-line-background" style="position: absolute; top: 25px; left: 0; width: 100%; height: 6px; background: #e9ecef; z-index: 1;"></div>
                            
                            <!-- Active progress line -->
                            <div class="timeline-line-active" style="position: absolute; top: 25px; left: 0; width: ${((step - 1) / 3) * 100}%; height: 6px; background: #e67e22; z-index: 2; transition: width 0.6s ease;"></div>
                            
                            <!-- Step 1: Pending -->
                            <div class="timeline-node text-center ${class1}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-list-check fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">Pending</div>
                            </div>

                            <!-- Step 2: In Progress -->
                            <div class="timeline-node text-center ${class2}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-scissors fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">In Progress</div>
                            </div>

                            <!-- Step 3: Completed -->
                            <div class="timeline-node text-center ${class3}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-circle-check fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">Completed</div>
                            </div>

                            <!-- Step 4: Delivered -->
                            <div class="timeline-node text-center ${class4}" style="position: relative; z-index: 3; flex: 1;">
                                <div class="node-circle d-flex align-items-center justify-content-center mx-auto shadow" style="width: 54px; height: 54px; border-radius: 50%; background: #ffffff; border: 3px solid #ced4da; transition: all 0.3s;">
                                    <i class="fa-solid fa-truck-ramp-box fs-5 text-muted"></i>
                                </div>
                                <div class="node-label fw-bold text-dark mt-2.5 fs-7">Delivered</div>
                            </div>
                        </div>
                    </div>

                    <!-- 5. DETAILS SECTIONS GRID -->
                    <div class="row g-4 pt-3">
                        <!-- Left Details -->
                        <div class="col-lg-7">
                            <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-circle-info me-2 text-primary"></i> Confection Details</h4>
                            <div class="card p-4 bg-light border-0 mb-4" style="border-radius: 12px;">
                                <div class="mb-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Garment type</div>
                                    <div class="fw-bold text-dark fs-6">${echapperTexteHtml(data.clothing_type)}</div>
                                </div>
                                <div class="mb-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Description of work</div>
                                    <div class="text-dark fs-7 mt-1">${echapperTexteHtml(data.description) || 'No description provided.'}</div>
                                </div>
                                <div class="mb-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Measurements snapshot</div>
                                    <div class="text-muted fs-8 font-monospace mt-1 bg-white border p-3 rounded" style="word-break: break-all;">
                                        ${echapperTexteHtml(data.measurements) || 'No measurements recorded.'}
                                    </div>
                                </div>
                                <div>
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Tailor's Comment</div>
                                    <div class="text-primary fw-medium fs-7 mt-1 italic"><i class="fa-regular fa-comment-dots me-1"></i> "${echapperTexteHtml(data.comment) || 'No comment at this stage.'}"</div>
                                </div>
                            </div>
                        </div>

                        <!-- Right Invoice & Tailor Details -->
                        <div class="col-lg-5">
                            <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-wallet me-2 text-primary"></i> Billing & Delivery</h4>
                            <div class="card p-4 bg-light border-0 mb-4" style="border-radius: 12px;">
                                <div class="d-flex justify-content-between border-bottom pb-2.5 mb-2.5 align-items-center">
                                    <span class="text-muted fs-7">Total Price</span>
                                    <span class="fw-bold text-dark fs-6">${price.toFixed(2)} DH</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-2.5 mb-2.5 align-items-center">
                                    <span class="text-muted fs-7">Advance Paid</span>
                                    <span class="fw-bold text-success fs-6">+${advance.toFixed(2)} DH</span>
                                </div>
                                <div class="d-flex justify-content-between border-bottom pb-2.5 mb-2.5 align-items-center">
                                    <span class="text-muted fs-7">Remaining Balance</span>
                                    <span class="fw-bold text-danger fs-5">${balance.toFixed(2)} DH</span>
                                </div>
                                <div class="mt-3">
                                    <div class="text-muted fs-8 text-uppercase fw-semibold">Estimated Delivery Date</div>
                                    <div class="fw-semibold text-primary fs-7 mt-1"><i class="fa-regular fa-calendar-check me-1"></i> ${deliveryDateStr}</div>
                                </div>
                            </div>

                            <h4 class="fw-bold text-dark mb-3"><i class="fa-solid fa-shop me-2 text-primary"></i> Contact Workshop</h4>
                            <div class="card p-4 border border-2 border-dashed border-primary bg-white" style="border-radius: 12px;">
                                <div class="fw-bold text-dark fs-6 mb-1">${echapperTexteHtml(data.tailor_shop)}</div>
                                <div class="text-muted fs-7 mb-3"><i class="fa-solid fa-map-pin me-1"></i> ${echapperTexteHtml(data.tailor_city)}, Morocco</div>
                                <div class="d-flex flex-column gap-2">
                                    <a href="tel:${data.tailor_phone}" class="btn btn-outline-primary btn-sm rounded-pill py-2 fs-7 fw-semibold">
                                        <i class="fa-solid fa-phone me-1"></i> Phone: ${echapperTexteHtml(data.tailor_phone)}
                                    </a>
                                    <a href="mailto:${data.tailor_email}" class="btn btn-outline-secondary btn-sm rounded-pill py-2 fs-7 fw-semibold">
                                        <i class="fa-solid fa-envelope me-1"></i> Email: ${echapperTexteHtml(data.tailor_email)}
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        `;

        injectTimelineOverrides();

    } catch (error) {
        hideLoader();
        showToast(error.message || "Error loading tracking details.", "danger");
    }
}

function injectTimelineOverrides() {
    const styleId = 'timeline-active-node-override-styles';
    let style = document.getElementById(styleId);
    if (!style) {
        style = document.createElement('style');
        style.id = styleId;
        style.innerHTML = `
            .tracking-timeline-bar .active-step .node-circle {
                border-color: #e67e22 !important;
                background-color: #e67e22 !important;
            }
            .tracking-timeline-bar .active-step .node-circle i {
                color: #ffffff !important;
            }
            .tracking-timeline-bar .active-step .node-label {
                color: #e67e22 !important;
                font-weight: 700 !important;
            }
        `;
        document.head.appendChild(style);
    }
}
