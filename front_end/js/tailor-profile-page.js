/*
================================================================
   KHAYATI - Tailor Profile Details (js/tailor-profile-page.js)
================================================================
*/

let profileId = 0;
let isProfileOwner = false;
let portfolioCreations = [];

document.addEventListener('DOMContentLoaded', async function() {
    // Extract target tailor ID from URL parameters
    const urlParams = new URLSearchParams(window.location.search);
    profileId = parseInt(urlParams.get('id') || 0);

    if (profileId <= 0) {
        showToast("Artisan identifier missing in URL.", "danger");
        setTimeout(() => { window.location.href = "explore.html"; }, 1500);
        return;
    }

    // Verify local session to see if current user is profile owner
    const connectedTailor = getLocalTailor();
    if (connectedTailor && connectedTailor.id === profileId) {
        isProfileOwner = true;
    }

    await loadProfileCardAndGallery();

    // Attach owner action event listeners
    if (isProfileOwner) {
        document.getElementById('edit-profile-form').addEventListener('submit', modifyProfileSubmit);
        document.getElementById('edit-avatar-form').addEventListener('submit', modifyAvatarSubmit);
        document.getElementById('add-post-form').addEventListener('submit', addPostSubmit);
        document.getElementById('edit-post-form').addEventListener('submit', modifyPostCaptionSubmit);
    }
});

async function loadProfileCardAndGallery() {
    try {
        showLoader();

        // 1. Fetch public tailor profile summary
        const tailorsList = await apiListeTailleursPublic();
        const tailor = tailorsList.find(t => t.id === profileId);

        if (!tailor) {
            hideLoader();
            showToast("The requested tailor does not exist.", "danger");
            setTimeout(() => { window.location.href = "explore.html"; }, 1500);
            return;
        }

        // 2. Fetch tailor portfolio gallery creations
        portfolioCreations = await apiPortfolioTailleur(profileId);
        hideLoader();

        // 3. Render profile textual details
        document.getElementById('profile-fullname').textContent = tailor.fullname;
        document.getElementById('profile-specialty').textContent = tailor.specialty;
        document.getElementById('profile-description').textContent = tailor.description || "Artisan passionate about custom traditional Moroccan tailoring.";
        document.getElementById('profile-shop').textContent = tailor.shop;
        document.getElementById('profile-city').textContent = tailor.city;
        document.getElementById('profile-phone').textContent = tailor.phone;
        document.getElementById('profile-email').textContent = tailor.email;

        // Avatar picture
        const avatarSrc = tailor.avatar ? '../' + tailor.avatar : '../images/tailor_avatar.jpg';
        document.getElementById('profile-avatar-img').src = avatarSrc;

        // 4. Enable private administrative features if owner is viewing
        if (isProfileOwner) {
            document.getElementById('profile-avatar-upload-overlay').style.display = 'flex';
            document.getElementById('profile-owner-actions-area').style.setProperty('display', 'block', 'important');
            document.getElementById('profile-add-post-btn').style.setProperty('display', 'block', 'important');

            // Pre-fill edit modal form fields
            document.getElementById('edit-prof-fullname').value = tailor.fullname;
            document.getElementById('edit-prof-phone').value = tailor.phone;
            document.getElementById('edit-prof-shop').value = tailor.shop;
            document.getElementById('edit-prof-city').value = tailor.city;
            document.getElementById('edit-prof-specialty').value = tailor.specialty;
            document.getElementById('edit-prof-email').value = tailor.email;
            document.getElementById('edit-prof-description').value = tailor.description || '';
        }

        // 5. Render gallery creations grid
        renderGalleryCreations();

    } catch (e) {
        hideLoader();
        showToast("Error loading profile details.", "danger");
    }
}

function renderGalleryCreations() {
    const grid = document.getElementById('portfolio-creations-grid');
    if (!grid) return;

    grid.innerHTML = '';

    if (portfolioCreations.length === 0) {
        grid.innerHTML = `
            <div class="col-12 text-center text-muted py-5">
                <i class="fa-regular fa-image fs-1 mb-2 d-block"></i>
                No creations published in the gallery yet.
            </div>
        `;
        return;
    }

    portfolioCreations.forEach(c => {
        const imagePath = '../' + c.image_path;
        let ownerActionsHTML = '';

        if (isProfileOwner) {
            ownerActionsHTML = `
                <div class="d-flex justify-content-end gap-1 position-absolute" style="top: 15px; right: 15px; z-index: 10;">
                    <button class="btn btn-white rounded-circle shadow-sm" style="width: 34px; height: 34px; padding:0; display:flex; align-items:center; justify-content:center; background:#fff; border:none;" onclick="openEditPostModal(${c.id}, '${c.caption.replace(/'/g, "\\'")}')">
                        <i class="fa-solid fa-pen text-primary"></i>
                    </button>
                    <button class="btn btn-white rounded-circle shadow-sm" style="width: 34px; height: 34px; padding:0; display:flex; align-items:center; justify-content:center; background:#fff; border:none;" onclick="deletePost(${c.id})">
                        <i class="fa-solid fa-trash text-danger"></i>
                    </button>
                </div>
            `;
        }

        grid.innerHTML += `
            <div class="col-md-6 position-relative">
                <div class="card card-khayati border-0 overflow-hidden shadow h-100" style="border-radius: 15px;">
                    ${ownerActionsHTML}
                    <img class="creation-card-img" src="${imagePath}" alt="${echapperTexteHtml(c.caption)}" style="height: 240px; object-fit: cover; width:100%;">
                    <div class="card-body p-3">
                        <p class="card-text text-dark fw-medium fs-7 mb-0">${echapperTexteHtml(c.caption)}</p>
                    </div>
                </div>
            </div>
        `;
    });
}

// --- SUBMIT PROFILE TEXT UPDATES ---
async function modifyProfileSubmit(e) {
    e.preventDefault();

    const fullname = document.getElementById('edit-prof-fullname').value.trim();
    const phone = document.getElementById('edit-prof-phone').value.trim();
    const shop = document.getElementById('edit-prof-shop').value.trim();
    const city = document.getElementById('edit-prof-city').value;
    const specialty = document.getElementById('edit-prof-specialty').value.trim();
    const email = document.getElementById('edit-prof-email').value.trim();
    const description = document.getElementById('edit-prof-description').value.trim();

    try {
        showLoader();
        await apiMettreAJourProfil({
            fullname: fullname,
            phone: phone,
            shop: shop,
            city: city,
            specialty: specialty,
            email: email,
            description: description
        });
        hideLoader();

        showToast("Your profile has been updated successfully!", "success");
        
        const modalEl = document.getElementById('editProfileModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        await loadProfileCardAndGallery();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error updating profile.", "danger");
    }
}

// --- SUBMIT AVATAR UPLOAD ---
async function modifyAvatarSubmit(e) {
    e.preventDefault();

    const fileInput = document.getElementById('avatar-file-input');
    if (fileInput.files.length === 0) return;

    const formData = new FormData();
    formData.append('avatar', fileInput.files[0]);

    try {
        showLoader();
        await apiMettreAJourAvatar(formData);
        hideLoader();

        showToast("Your profile picture has been updated successfully!", "success");

        const modalEl = document.getElementById('editAvatarModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        document.getElementById('edit-avatar-form').reset();
        await loadProfileCardAndGallery();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error uploading profile picture.", "danger");
    }
}

// --- SUBMIT NEW GALLERY POST ---
async function addPostSubmit(e) {
    e.preventDefault();

    const fileInput = document.getElementById('post-image-input');
    const captionInput = document.getElementById('post-caption-input').value.trim();

    if (fileInput.files.length === 0 || !captionInput) {
        showToast("All fields are required.", "warning");
        return;
    }

    const formData = new FormData();
    formData.append('image', fileInput.files[0]);
    formData.append('caption', captionInput);

    try {
        showLoader();
        await apiAjouterPost(formData);
        hideLoader();

        showToast("Your creation has been published successfully!", "success");

        const modalEl = document.getElementById('addPostModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        document.getElementById('add-post-form').reset();
        await loadProfileCardAndGallery();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error publishing creation.", "danger");
    }
}

// --- SUBMIT DELETE POST ---
async function deletePost(id) {
    if (!confirm("⚠️ Are you sure you want to remove this creation from your portfolio?")) {
        return;
    }

    try {
        showLoader();
        await apiSupprimerPost(id);
        hideLoader();

        showToast("Creation removed from portfolio.", "success");
        await loadProfileCardAndGallery();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error deleting creation.", "danger");
    }
}

// --- SUBMIT CAPTION EDIT ---
let editPostId = null;

function openEditPostModal(id, caption) {
    editPostId = id;
    document.getElementById('edit-post-caption-input').value = caption;
    
    const modal = new bootstrap.Modal(document.getElementById('editPostModal'));
    modal.show();
}

async function modifyPostCaptionSubmit(e) {
    e.preventDefault();

    if (!editPostId) return;

    const newCaption = document.getElementById('edit-post-caption-input').value.trim();

    if (!newCaption) {
        showToast("The caption cannot be empty.", "warning");
        return;
    }

    try {
        showLoader();
        await apiModifierPost(editPostId, newCaption);
        hideLoader();

        showToast("Caption updated successfully.", "success");

        const modalEl = document.getElementById('editPostModal');
        const modalInstance = bootstrap.Modal.getInstance(modalEl);
        if (modalInstance) modalInstance.hide();

        await loadProfileCardAndGallery();
    } catch (error) {
        hideLoader();
        showToast(error.message || "Error modifying caption.", "danger");
    }
}

// Bind to window for onclick bindings
window.openEditPostModal = openEditPostModal;
window.deletePost = deletePost;
window.loadProfileCardAndGallery = loadProfileCardAndGallery;
