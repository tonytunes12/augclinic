    </div><!-- /.content -->
</main><!-- /.main -->

<script>
// ── Sidebar ───────────────────────────────────────────────────────────────────
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('open');
    if (window.innerWidth <= 900) {
        document.body.classList.add('sidebar-open');
    }
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('open');
    document.body.classList.remove('sidebar-open');
}

// Close sidebar on orientation change
window.addEventListener('orientationchange', function() {
    closeSidebar();
});

// Close sidebar when window is resized to desktop
window.addEventListener('resize', function() {
    if (window.innerWidth > 900) {
        closeSidebar();
    }
}, false);

// Close sidebar when nav item is clicked on mobile
document.addEventListener('click', function(e) {
    const navItem = e.target.closest('.nav-item');
    if (navItem && window.innerWidth <= 900) {
        closeSidebar();
    }
});

// ── Modal helpers ─────────────────────────────────────────────────────────────
function openModal(id) {
    document.getElementById(id).classList.add('open');
    document.body.style.overflow = 'hidden';
}
function closeModal(id) {
    document.getElementById(id).classList.remove('open');
    document.body.style.overflow = '';
}
// Close modal when clicking backdrop
document.addEventListener('click', function(e) {
    if (e.target.classList.contains('modal-overlay')) {
        e.target.classList.remove('open');
        document.body.style.overflow = '';
    }
});

// ── Flash message helper ──────────────────────────────────────────────────────
function showFlash(elId, msg, ok) {
    const el = document.getElementById(elId);
    if (!el) return;
    el.innerHTML = `
        <div class="flash ${ok ? 'flash-ok' : 'flash-err'}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round">
                ${ok
                    ? '<polyline points="20 6 9 17 4 12"/>'
                    : '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>'}
            </svg>
            <span>${msg}</span>
        </div>`;
    if (ok) setTimeout(() => { if (el) el.innerHTML = ''; }, 5000);
}

// ── Notifications ─────────────────────────────────────────────────────────────
let _notifLoaded = false;

function toggleNotif(e) {
    e.stopPropagation();
    const dd = document.getElementById('notifDropdown');
    const isOpen = dd.classList.toggle('open');
    if (isOpen && !_notifLoaded) loadNotifications();
}

document.addEventListener('click', function(e) {
    const wrap = document.getElementById('notifBtn')?.closest('.notif-wrap');
    if (wrap && !wrap.contains(e.target)) {
        document.getElementById('notifDropdown')?.classList.remove('open');
    }
});

function _timeAgo(dateStr) {
    const diff = Math.floor((Date.now() - new Date(dateStr)) / 1000);
    if (diff < 60)    return 'just now';
    if (diff < 3600)  return Math.floor(diff / 60) + 'm ago';
    if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
    return Math.floor(diff / 86400) + 'd ago';
}

function _esc(s) {
    return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}

async function loadNotifications() {
    try {
        const fd = new FormData();
        fd.append('action', 'get_notifications');
        const res  = await fetch('notifications.php', { method: 'POST', body: fd });
        const data = await res.json();
        renderNotifications(data.notifications || []);
        _notifLoaded = true;
    } catch(e) {
        document.getElementById('notifList').innerHTML =
            '<div style="padding:16px;text-align:center;color:#c53030;font-size:0.85rem">Failed to load.</div>';
    }
}

function renderNotifications(notifs) {
    const el = document.getElementById('notifList');
    if (!notifs.length) {
        el.innerHTML = `<div style="padding:28px;text-align:center;color:var(--muted);font-size:0.85rem">
            No notifications yet.</div>`;
        return;
    }
    el.innerHTML = notifs.map(n => `
        <div class="notif-item ${n.is_read == 0 ? 'unread' : ''}" onclick="handleNotificationClick(${n.id}, '${n.route_type || ''}', ${n.route_id || 'null'}, this)" style="cursor:pointer">
            ${n.is_read == 0 ? '<div class="notif-dot"></div>' : '<div style="width:7px"></div>'}
            <div style="flex:1;min-width:0">
                <div class="notif-text-title">${_esc(n.title)}</div>
                <div class="notif-text-msg">${_esc(n.message)}</div>
                <div class="notif-text-time">${_timeAgo(n.created_at)}</div>
            </div>
        </div>`).join('');
}

function handleNotificationClick(notifId, routeType, routeId, el) {
    markOneRead(notifId, el);
    // Route based on notification type
    if (routeType === 'prescription' && routeId) {
        // For doctor: view prescription, for student/pharmacist: route appropriately
        viewPrescription?.(routeId);
    } else if (routeType === 'emergency' && routeId) {
        // Route to emergency details
        show?.('emergencies');
    } else if (routeType === 'appointment') {
        show?.('appointments');
    }
    document.getElementById('notifDropdown')?.classList.remove('open');
}

async function markOneRead(id, el) {
    el.classList.remove('unread');
    const dot = el.querySelector('.notif-dot');
    if (dot) dot.style.opacity = '0';
    const fd = new FormData();
    fd.append('action', 'mark_read');
    fd.append('notif_id', id);
    await fetch('notifications.php', { method: 'POST', body: fd });
    _updateNotifBadge();
}

async function markAllRead() {
    const fd = new FormData();
    fd.append('action', 'mark_read');
    await fetch('notifications.php', { method: 'POST', body: fd });
    document.querySelectorAll('.notif-item.unread').forEach(el => el.classList.remove('unread'));
    document.querySelectorAll('.notif-dot').forEach(d => d.style.opacity = '0');
    const badge = document.getElementById('notifCount');
    if (badge) badge.style.display = 'none';
    _notifLoaded = false;
}

function _updateNotifBadge() {
    const unread = document.querySelectorAll('.notif-item.unread').length;
    const badge  = document.getElementById('notifCount');
    if (!badge) return;
    if (unread > 0) { badge.textContent = unread; badge.style.display = 'flex'; }
    else badge.style.display = 'none';
}
</script>
</body>
</html>
