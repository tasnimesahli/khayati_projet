/*
================================================================
   KHAYATI - Tailors Explore Directory (js/explore-page.js)
================================================================
*/

let allTailors = [];

document.addEventListener('DOMContentLoaded', async function() {
    try {
        // Load public tailors from API
        allTailors = await apiListeTailleursPublic();
        renderTailors(allTailors);
    } catch (error) {
        console.error("Error loading tailors:", error);
        document.getElementById('tailors-explore-grid').innerHTML = `
            <div class="col-12 text-center text-danger py-4">
                <i class="fa-solid fa-circle-exclamation fs-3 mb-2"></i>
                <div>Unable to load tailors list. Please try again later.</div>
            </div>
        `;
    }

    // Live search listener
    document.getElementById('explore-search-input').addEventListener('input', filterTailors);
});

function renderTailors(tailorsList) {
    const grid = document.getElementById('tailors-explore-grid');
    if (!grid) return;

    grid.innerHTML = '';

    if (tailorsList.length === 0) {
        grid.innerHTML = `
            <div class="col-12 text-center text-muted py-5">
                <i class="fa-solid fa-box-open fs-2 mb-2 d-block"></i>
                No tailor matches your search criteria.
            </div>
        `;
        return;
    }

    tailorsList.forEach(t => {
        const avatarUrl = t.avatar ? t.avatar : 'images/tailor_avatar.jpg';
        grid.innerHTML += `
            <div class="col-md-6 col-lg-4">
                <div class="card card-khayati h-100 border-0 p-4 d-flex flex-column text-center">
                    <div class="zellige-accent position-absolute top-0 start-0" style="height: 4px;"></div>
                    
                    <!-- Tailor Avatar -->
                    <div class="mb-3 mt-3 position-relative d-inline-block mx-auto">
                        <img class="rounded-circle border border-3 border-primary shadow-sm" src="${avatarUrl}" alt="${echapperTexteHtml(t.fullname)}" width="90" height="90" style="object-fit: cover; transition: transform 0.3s ease;" onmouseenter="this.style.transform='scale(1.1)'" onmouseleave="this.style.transform='scale(1)'">
                    </div>

                    <h3 class="fw-bold text-dark fs-5 mb-1">${echapperTexteHtml(t.fullname)}</h3>
                    <div class="badge-khayati badge rounded-pill px-3 py-1.5 fs-8 text-uppercase mb-3 mx-auto">${echapperTexteHtml(t.specialty)}</div>
                    
                    <p class="text-muted fs-7 flex-grow-1 line-clamp-3 mb-3">
                        ${echapperTexteHtml(t.description) || 'Artisan passionate about custom traditional Moroccan tailoring.'}
                    </p>

                    <div class="border-top pt-3 mt-auto">
                        <div class="d-flex justify-content-between align-items-center text-muted fs-8 mb-3">
                            <span><i class="fa-solid fa-map-pin text-primary me-1"></i> ${echapperTexteHtml(t.city)}</span>
                            <span><i class="fa-solid fa-shop text-primary me-1"></i> ${echapperTexteHtml(t.shop)}</span>
                        </div>
                        <a href="tailor_profile.html?id=${t.id}" class="btn btn-primary btn-khayati w-100 rounded-pill px-4 py-2 fs-7 fw-semibold text-white shadow-sm">
                            <i class="fa-solid fa-eye me-1"></i> View Profile
                        </a>
                    </div>
                </div>
            </div>
        `;
    });
}

function filterTailors() {
    const searchVal = document.getElementById('explore-search-input').value.toLowerCase();
    const cityVal = document.getElementById('explore-city-select').value;

    const filtered = allTailors.filter(t => {
        const matchesQuery = t.fullname.toLowerCase().includes(searchVal) ||
                             t.shop.toLowerCase().includes(searchVal) ||
                             t.specialty.toLowerCase().includes(searchVal);
                                       
        const matchesCity = cityVal === '' || t.city === cityVal;

        return matchesQuery && matchesCity;
    });

    renderTailors(filtered);
}

window.filterTailors = filterTailors;
