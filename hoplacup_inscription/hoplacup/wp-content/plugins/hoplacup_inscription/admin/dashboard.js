const notifications_per_page = 4;
let notifications = [];
let current_page = 1;

function escapeHtml(str) {
    if (str == null) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function openNotificationModal() {
    const modal = document.getElementById('notification-modal-wrapper');
    modal.style.display = "block";
    renderNotifications()
    renderPagination(1);
}

function closeNotificationModal() {
    const modal = document.getElementById('notification-modal-wrapper');
    modal.style.display = "none";
}

async function loadNotifications() {
    const formData = new FormData();
    formData.append('action', 'hoplacup_get_notifications');
    formData.append('nonce', hoplacup_inscription_ajax.nonce);

    const response = await fetch(hoplacup_inscription_ajax.ajax_url, {
        method: "POST",
        body: formData
    });

    const notifications_fetch = await response.json();
    if (notifications_fetch.success) {
        notifications = notifications_fetch.data.data;
    }
}

function renderNotifications(page = 1 ) {
    const notifications_content = document.getElementById('notification-modal-body');

    if (notifications.length === 0) {
        notifications_content.innerHTML = '<p>Aucune notification pour le moment.</p>';
    }

    let total_pages = Math.ceil(notifications.length / notifications_per_page);
    let start_index = (page - 1) * notifications_per_page;
    let paginated_notifications = notifications.slice(start_index, start_index + notifications_per_page);

    notifications_content.innerHTML = '';

    paginated_notifications.forEach(notification => {
        notifications_content.innerHTML += `
            <div class="notification-item">
                <div class="notification-item-header">
                    <span class="notification-item-header-content">
                        <h2>${escapeHtml(notification.title)}</h2>
                        <small>${escapeHtml(notification.created_at)}</small>
                    </span>
                    <span class="close-button" onclick="dismissNotification(${notification.id})">&times;</span>
                </div>
                <div class="notification-item-body">
                    <p>${escapeHtml(notification.message).replace(/\*\*(.*?)\*\*/g, '<span style="color: var(--primary); text-decoration: underline;">$1</span>')}</p>
                </div>
            </div>`;
    });
}

function renderPagination(page = 1) {
    const footer = document.querySelector('.notification-modal-footer');
    if (!footer) return;

    if (!Array.isArray(notifications) || notifications.length === 0) {
        footer.innerHTML = '';
        return;
    }

    const totalPages = Math.max(1, Math.ceil(notifications.length / notifications_per_page));
    page = Math.min(Math.max(1, page), totalPages);
    current_page = page;

    const maxButtons = 5;
    const half = Math.floor(maxButtons / 2);
    let start = Math.max(1, page - half);
    let end = Math.min(totalPages, start + maxButtons - 1);
    if (end - start < maxButtons - 1) start = Math.max(1, end - maxButtons + 1);

    let html = '<div class="notification-pager">';
    html += `<button class="pager-btn prev" ${page <= 1 ? 'disabled' : ''} data-page="${page - 1}"><i class="fa-solid fa-angle-left"></i></button>`;

    for (let p = start; p <= end; p++) {
        html += `<button class="pager-btn page ${p === page ? 'active' : ''}" data-page="${p}">${p}</button>`;
    }

    html += `<button class="pager-btn next" ${page >= totalPages ? 'disabled' : ''} data-page="${page + 1}"><i class="fa-solid fa-angle-right"></i></button>`;
    html += '</div>';

    footer.innerHTML = html;

    footer.querySelectorAll('.pager-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const targetPage = Number(btn.getAttribute('data-page') || 1);
            if (!isNaN(targetPage) && targetPage >= 1 && targetPage <= totalPages) {
                renderNotifications(targetPage);
                renderPagination(targetPage);
                const body = document.getElementById('notification-modal-body');
                if (body) body.scrollTop = 0;
            }
        });
    });
}

async function dismissNotification(id) {
    const ask = confirm('Voulez-vous vraiment supprimer cette notification ?');
    if (!ask) return;

    const formData = new FormData();
    formData.append('action', 'hoplacup_dismiss_notifications');
    formData.append('nonce', hoplacup_inscription_ajax.nonce);
    formData.append('notification_id', id);

    const response = await fetch(hoplacup_inscription_ajax.ajax_url, {
        method: "POST",
        body: formData
    });

    const notifications_fetch = await response.json();
    if (notifications_fetch.success) {
        const index = notifications.findIndex(n => n.id = id);
        if (index >= 0) {
            notifications.splice(index, 1);
        }
        renderNotifications(current_page);
        renderPagination(current_page);
        alert("Notification supprimée avec succès!")
    } else {
        alert("Une erreur est survenue lors de la suppression de la notification.")
    }
}

document.addEventListener('DOMContentLoaded', async function() {
    await loadNotifications();
    if (notifications.length > 1) {
        const notification_btn = document.querySelector('.notification-btn');
        if (notification_btn) {
            const icon = notification_btn.querySelector('i');
            icon.style.color = 'var(--danger)';
        }
    }
})