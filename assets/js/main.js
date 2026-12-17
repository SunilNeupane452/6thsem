document.addEventListener('DOMContentLoaded', () => {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl));

    updateCompareTray();
});

function showToast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container position-fixed bottom-0 end-0 p-3';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }

    const toastEl = document.createElement('div');
    toastEl.className = `toast align-items-center text-white bg-${type === 'danger' ? 'danger' : (type === 'warning' ? 'warning text-dark' : 'success')} border-0 shadow-lg`;
    toastEl.setAttribute('role', 'alert');
    toastEl.setAttribute('aria-live', 'assertive');
    toastEl.setAttribute('aria-atomic', 'true');

    toastEl.innerHTML = `
        <div class="d-flex">
            <div class="toast-body fw-medium">
                ${message}
            </div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
    `;

    container.appendChild(toastEl);
    const toast = new bootstrap.Toast(toastEl, { delay: 3500 });
    toast.show();

    toastEl.addEventListener('hidden.bs.toast', () => {
        toastEl.remove();
    });
}

function toggleFavorite(propertyId, buttonElement) {
    fetch(`${BASE_URL}/api/toggle-favorite.php`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `property_id=${encodeURIComponent(propertyId)}`
    })
    .then(res => res.json())
    .then(data => {
        if (data.status === 'unauthorized') {
            showToast('Please log in as a tenant to save favorites.', 'warning');
            setTimeout(() => {
                window.location.href = `${BASE_URL}/login.php`;
            }, 1200);
            return;
        }

        if (data.status === 'added') {
            buttonElement.classList.add('active', 'text-danger');
            buttonElement.classList.remove('text-muted');
            const icon = buttonElement.querySelector('i');
            if (icon) {
                icon.className = 'fa-solid fa-heart';
            }
            showToast('Added to your favorite wishlist!', 'success');
        } else if (data.status === 'removed') {
            buttonElement.classList.remove('active', 'text-danger');
            buttonElement.classList.add('text-muted');
            const icon = buttonElement.querySelector('i');
            if (icon) {
                icon.className = 'fa-regular fa-heart';
            }
            showToast('Removed from favorites.', 'secondary');
        } else {
            showToast(data.message || 'Error updating favorite.', 'danger');
        }
    })
    .catch(err => {
        console.error(err);
        showToast('Network error while saving favorite.', 'danger');
    });
}

function getCompareList() {
    try {
        const stored = localStorage.getItem('housematch_compare');
        return stored ? JSON.parse(stored) : [];
    } catch (e) {
        return [];
    }
}

function setCompareList(list) {
    localStorage.setItem('housematch_compare', JSON.stringify(list));
    updateCompareTray();
}

function toggleCompare(propertyId, btnEl) {
    let list = getCompareList();
    const index = list.indexOf(propertyId);

    if (index > -1) {
        list.splice(index, 1);
        showToast('Property removed from comparison tray.', 'secondary');
        if (btnEl) btnEl.classList.remove('btn-primary', 'text-white');
    } else {
        if (list.length >= 4) {
            showToast('You can compare a maximum of 4 properties at a time.', 'warning');
            return;
        }
        list.push(propertyId);
        showToast('Property added to comparison tray!', 'success');
        if (btnEl) btnEl.classList.add('btn-primary', 'text-white');
    }

    setCompareList(list);
}

function updateCompareTray() {
    const list = getCompareList();
    let tray = document.getElementById('compareTray');

    if (list.length === 0) {
        if (tray) tray.style.display = 'none';
        return;
    }

    if (!tray) {
        tray = document.createElement('div');
        tray.id = 'compareTray';
        tray.className = 'compare-tray';
        document.body.appendChild(tray);
    }

    tray.style.display = 'flex';
    tray.innerHTML = `
        <div class="d-flex align-items-center gap-2">
            <i class="fa-solid fa-code-compare text-info"></i>
            <span class="fw-bold">${list.length}</span> properties selected to compare
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="${BASE_URL}/compare.php?ids=${list.join(',')}" class="btn btn-sm btn-primary rounded-pill px-3 fw-bold">
                Compare Now
            </a>
            <button onclick="clearCompare()" class="btn btn-sm btn-outline-light rounded-pill px-2" title="Clear All">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    `;
}

function clearCompare() {
    localStorage.removeItem('housematch_compare');
    updateCompareTray();
    showToast('Comparison list cleared.', 'secondary');
}
