const TITLES = {
    overview: 'Overview',
    analytics: 'Analytics',
    students: 'Manage Students',
    users: 'Manage Staff',
    appointments: 'All Appointments',
    add_staff: 'Add Staff'
};

let chartsLoaded = false;

function show(name, navEl) {
    document.querySelectorAll('.sec').forEach(s => s.style.display = 'none');
    document.getElementById('sec-' + name).style.display = 'block';
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (navEl) navEl.classList.add('active');
    else document.querySelectorAll('.nav-item').forEach(n => {
        if ((n.getAttribute('onclick') || '').includes("'" + name + "'")) n.classList.add('active');
    });
    document.getElementById('pageTitle').textContent = TITLES[name] || name;
    closeSidebar();
    if (name === 'analytics') loadCharts();
}

async function loadCharts() {
    if (chartsLoaded) return;
    const fd = new FormData();
    fd.append('ajax', 'chart_data');
    const res = await fetch('admin-dashboard.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (!data.success) return;
    new Chart(document.getElementById('chartDays'), {
        type: 'bar',
        data: {
            labels: data.days.map(d => d.date),
            datasets: [{
                label: 'Appointments',
                data: data.days.map(d => d.count),
                backgroundColor: 'rgba(74,26,139,0.75)',
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { stepSize: 1 } },
                x: { grid: { display: false } }
            }
        }
    });
    const colors = {
        pending: '#fbbf24',
        approved: '#34d399',
        completed: '#60a5fa',
        cancelled: '#94a3b8',
        rejected: '#f87171',
        in_consultation: '#a78bfa'
    };
    new Chart(document.getElementById('chartStatus'), {
        type: 'doughnut',
        data: {
            labels: data.statuses.map(s => s.status.charAt(0).toUpperCase() + s.status.slice(1).replace('_', ' ')),
            datasets: [{
                data: data.statuses.map(s => s.cnt),
                backgroundColor: data.statuses.map(s => colors[s.status] || '#94a3b8'),
                borderWidth: 2,
                borderColor: '#fff'
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { font: { size: 11 }, padding: 10 }
                }
            }
        }
    });
    chartsLoaded = true;
}

function filterUsers() {
    const role = document.getElementById('role-filter').value;
    document.querySelectorAll('.user-row').forEach(r => r.style.display = (role === 'all' || r.dataset.role === role) ? '' : 'none');
}

function filterAppts(s, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.appt-row2').forEach(r => r.style.display = (s === 'all' || r.dataset.status === s) ? '' : 'none');
}

async function doPost(data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch('admin-dashboard.php', { method: 'POST', body: fd });
    return res.json();
}

async function createStaff() {
    const data = await doPost({
        ajax: 'create_staff',
        name: document.getElementById('s-name').value.trim(),
        email: document.getElementById('s-email').value.trim(),
        role: document.getElementById('s-role').value,
        department: document.getElementById('s-dept').value.trim(),
        phone: document.getElementById('s-phone').value.trim(),
        password: document.getElementById('s-pass').value
    });
    showFlash('staff-msg', data.message, data.success);
    if (data.success) {
        ['s-name', 's-email', 's-dept', 's-phone', 's-pass'].forEach(id => document.getElementById(id).value = '');
        setTimeout(() => location.reload(), 1800);
    }
}

async function deleteUser(id, name, role) {
    if (role === 'admin' && !confirm(`Warning: deleting an admin account.\n\nDelete "${name}"? This cannot be undone.`)) return;
    else if (role !== 'admin' && !confirm(`Delete "${name}"? This cannot be undone.`)) return;
    const data = await doPost({ ajax: 'delete_user', user_id: id });
    if (data.success) {
        document.querySelector(`.user-row[data-id="${id}"]`)?.remove();
        showFlash('users-msg', 'User deleted.', true);
    } else showFlash('users-msg', data.message, false);
}

function editUser(u) {
    document.getElementById('edit-id').value = u.id;
    document.getElementById('edit-name').value = u.name;
    document.getElementById('edit-role').value = u.role;
    document.getElementById('edit-dept').value = u.department || '';
    document.getElementById('edit-phone').value = u.phone || '';
    document.getElementById('edit-msg').innerHTML = '';
    openModal('editModal');
}

async function submitEdit() {
    const data = await doPost({
        ajax: 'update_user',
        user_id: document.getElementById('edit-id').value,
        name: document.getElementById('edit-name').value.trim(),
        role: document.getElementById('edit-role').value,
        department: document.getElementById('edit-dept').value.trim(),
        phone: document.getElementById('edit-phone').value.trim()
    });
    if (data.success) {
        closeModal('editModal');
        location.reload();
    } else showFlash('edit-msg', data.message, false);
}

// ── Student Management ──────────────────────────────────────────────────────
function editStudent(s) {
    document.getElementById('estud-id').value = s.id;
    document.getElementById('estud-name').value = s.name;
    document.getElementById('estud-email').value = s.email || '';
    document.getElementById('estud-phone').value = s.phone || '';
    document.getElementById('estud-blood').value = s.blood_group || '';
    document.getElementById('estud-geno').value = s.genotype || '';
    document.getElementById('estud-msg').innerHTML = '';
    openModal('editStudentModal');
}

async function submitEditStudent() {
    const email = document.getElementById('estud-email').value.trim();
    if (!email) {
        showFlash('estud-msg', 'Email is required.', false);
        return;
    }
    const data = await doPost({
        ajax: 'update_student',
        student_id: document.getElementById('estud-id').value,
        email: email,
        phone: document.getElementById('estud-phone').value.trim(),
        blood_group: document.getElementById('estud-blood').value,
        genotype: document.getElementById('estud-geno').value
    });
    if (data.success) {
        closeModal('editStudentModal');
        location.reload();
    } else showFlash('estud-msg', data.message, false);
}
