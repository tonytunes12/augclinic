const TITLES = {
    overview: 'Overview',
    appointments: 'My Appointments',
    book: 'Book Appointment',
    prescriptions: 'Prescriptions',
    profile: 'My Profile',
    emergency: 'Emergency Request'
};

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
}

function filterAppts(status, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.appt-row').forEach(r => r.style.display = (status === 'all' || r.dataset.status === status) ? '' : 'none');
}

async function bookAppt() {
    const type = document.getElementById('appt-type').value;
    const reason = document.getElementById('appt-reason').value.trim();
    const dur = document.getElementById('appt-dur').value;
    if (!reason) {
        showFlash('book-msg', 'Please describe your complaint.', false);
        return;
    }
    const btn = document.getElementById('book-btn');
    btn.disabled = true;
    btn.textContent = 'Submitting…';
    const fd = new FormData();
    fd.append('ajax', 'book');
    fd.append('type', type);
    fd.append('reason', reason);
    fd.append('duration', dur);
    try {
        const res = await fetch('student-dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();
        showFlash('book-msg', data.message, data.success);
        if (data.success) {
            document.getElementById('appt-reason').value = '';
            document.getElementById('rcount').textContent = '0';
            setTimeout(() => location.reload(), 1800);
        }
    } catch (e) {
        showFlash('book-msg', 'Network error. Try again.', false);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Submit Appointment Request';
    }
}

function cancelAppt(id, ref) {
    document.getElementById('cancel-id').value = id;
    document.getElementById('cancel-ref').textContent = ref;
    openModal('cancelModal');
}

async function doCancel() {
    const id = document.getElementById('cancel-id').value;
    const fd = new FormData();
    fd.append('ajax', 'cancel');
    fd.append('appt_id', id);
    const res = await fetch('student-dashboard.php', { method: 'POST', body: fd });
    const data = await res.json();
    closeModal('cancelModal');
    if (data.success) location.reload();
    else alert(data.message || 'Could not cancel.');
}

async function viewRx(rxId) {
    openModal('rxModal');
    document.getElementById('rxBody').innerHTML = '<div style="padding:30px;text-align:center;color:var(--muted)">Loading…</div>';
    const fd = new FormData();
    fd.append('ajax', 'get_rx');
    fd.append('rx_id', rxId);
    try {
        const res = await fetch('student-dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) {
            document.getElementById('rxBody').innerHTML = `<p style="color:var(--danger)">${data.message}</p>`;
            return;
        }
        const rx = data.rx, items = data.items;
        const statusLabel = {
            pending: 'Being prepared at pharmacy',
            dispensed: 'Ready for collection',
            partial: 'Partially dispensed'
        };
        let drugsHTML = '<p style="color:var(--muted);font-size:.875rem">No medications listed.</p>';
        if (items && items.length) {
            drugsHTML = `<table style="width:100%;border-collapse:collapse">
                <thead><tr>
                    <th style="text-align:left;padding:8px 10px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Drug</th>
                    <th style="text-align:left;padding:8px 10px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Dosage</th>
                    <th style="text-align:left;padding:8px 10px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Direction</th>
                </tr></thead><tbody>
                ${items.map(i => `<tr><td style="padding:10px;border-bottom:1px solid var(--border);font-weight:600">${i.drug_name}</td><td style="padding:10px;border-bottom:1px solid var(--border)">${i.dosage || '—'}</td><td style="padding:10px;border-bottom:1px solid var(--border)">${i.direction || '—'}</td></tr>`).join('')}
                </tbody></table>`;
        }
        document.getElementById('rxBody').innerHTML = `
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:18px;padding:14px;background:var(--cream);border-radius:8px">
                <div><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700">Doctor</div><div style="font-weight:600;margin-top:2px">${rx.doctor_name}</div></div>
                <div><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700">Date Issued</div><div style="font-weight:600;margin-top:2px">${new Date(rx.created_at).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' })}</div></div>
                <div style="grid-column:1/-1"><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700">Pharmacy Status</div>
                <div style="margin-top:4px"><span class="badge badge-${rx.status}"><span class="badge-dot"></span>${statusLabel[rx.status] || rx.status}</span></div></div>
            </div>
            <div style="margin-bottom:14px"><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:5px">Symptoms</div><div style="font-size:.9rem">${rx.symptoms || '—'}</div></div>
            <div style="margin-bottom:14px"><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:5px">Diagnosis</div><div style="font-size:.9rem;font-weight:600">${rx.diagnosis || '—'}</div></div>
            ${rx.doctor_notes ? `<div style="margin-bottom:14px;padding:12px;background:#f0f4ff;border-radius:8px"><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:4px">Doctor's Notes</div><div style="font-size:.875rem">${rx.doctor_notes}</div></div>` : ''}
            <div><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700;margin-bottom:8px">Prescribed Medications</div>${drugsHTML}</div>`;
    } catch (e) {
        document.getElementById('rxBody').innerHTML = '<p style="color:var(--danger)">Failed to load prescription.</p>';
    }
}

async function sendEmrg() {
    const desc = document.getElementById('emrg-desc').value.trim();
    const loc = document.getElementById('emrg-loc').value.trim();
    const canWalk = document.querySelector('input[name="walk"]:checked')?.value || 'unknown';
    const symptoms = document.getElementById('emrg-symptoms').value.trim();
    const allergies = document.getElementById('emrg-allergies').value.trim();
    
    if (!desc || !loc) {
        showFlash('emrg-msg', 'Please fill in description and location.', false);
        return;
    }
    const btn = document.getElementById('emrg-btn');
    btn.disabled = true;
    btn.textContent = 'Sending…';
    const fd = new FormData();
    fd.append('ajax', 'emergency');
    fd.append('description', desc);
    fd.append('location', loc);
    fd.append('can_walk', canWalk);
    fd.append('symptoms', symptoms);
    fd.append('allergies', allergies);
    try {
        const res = await fetch('student-dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();
        showFlash('emrg-msg', data.message, data.success);
        if (data.success) {
            document.getElementById('emrg-desc').value = '';
            document.getElementById('emrg-loc').value = '';
            document.getElementById('emrg-symptoms').value = '';
            document.getElementById('emrg-allergies').value = '';
            document.querySelectorAll('input[name="walk"]').forEach(r => r.checked = false);
            setTimeout(() => location.reload(), 2000);
        }
    } catch (e) {
        showFlash('emrg-msg', 'Network error. Try again.', false);
    } finally {
        btn.disabled = false;
        btn.textContent = 'Send Emergency Alert Now';
    }
}

// ── Profile Management ──────────────────────────────────────────────────────
function toggleEditProfile() {
    const view = document.getElementById('profile-view');
    const edit = document.getElementById('profile-edit');
    const btn = document.getElementById('edit-profile-btn');
    
    if (edit.style.display === 'none') {
        view.style.display = 'none';
        edit.style.display = 'block';
        btn.textContent = '✕ Cancel';
    } else {
        view.style.display = 'grid';
        edit.style.display = 'none';
        btn.textContent = '✎ Edit Profile';
    }
}

async function saveProfile() {
    const email = document.getElementById('prof-email').value.trim();
    const phone = document.getElementById('prof-phone').value.trim();
    const blood = document.getElementById('prof-blood').value.trim();
    const geno = document.getElementById('prof-geno').value.trim();
    
    if (!email) {
        showFlash('profile-msg', 'Email is required.', false);
        return;
    }
    
    const fd = new FormData();
    fd.append('ajax', 'update_profile');
    fd.append('email', email);
    fd.append('phone', phone);
    fd.append('blood_group', blood);
    fd.append('genotype', geno);
    
    const btn = event.target;
    btn.disabled = true;
    btn.textContent = 'Saving…';
    
    try {
        const res = await fetch('student-dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();
        showFlash('profile-msg', data.message, data.success);
        if (data.success) {
            setTimeout(() => {
                toggleEditProfile();
                location.reload();
            }, 1600);
        }
    } catch (e) {
        showFlash('profile-msg', 'Network error. Try again.', false);
    } finally {
        btn.disabled = false;
        btn.textContent = '✓ Save Changes';
    }
}
