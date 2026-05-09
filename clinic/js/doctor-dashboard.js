const TITLES = {
    overview: 'Overview',
    queue: 'Incoming Records',
    consultation: 'Consultation Desk',
    prescriptions: 'Prescriptions Sent',
    history: 'Consultation History'
};

let currentApptId = null, drugCount = 0;

function show(name, navEl) {
    document.querySelectorAll('.sec').forEach(s => s.style.display = 'none');
    document.getElementById('sec-' + name).style.display = 'block';
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (navEl) navEl.classList.add('active');
    document.getElementById('pageTitle').textContent = TITLES[name] || name;
    closeSidebar();
}

function openConsultation(appt) {
    currentApptId = appt.id;
    const name = appt.student_name;
    const ini = name.split(' ').map(p => p[0]?.toUpperCase() || '').join('').slice(0, 2);
    document.getElementById('cd-avatar').textContent = ini;
    document.getElementById('cd-name').textContent = name;
    document.getElementById('cd-info').textContent = appt.matric_number + ' · ' + (appt.department || '') + (appt.gender ? ' · ' + appt.gender : '');
    document.getElementById('cd-symptoms').value = appt.reason || '';
    document.getElementById('cd-diagnosis').value = '';
    document.getElementById('cd-notes').value = '';
    document.getElementById('drug-rows').innerHTML = '';
    drugCount = 0;
    addDrug();
    document.getElementById('no-patient').style.display = 'none';
    document.getElementById('consult-desk').style.display = 'block';
    show('consultation');
}

function clearConsultation() {
    currentApptId = null;
    document.getElementById('no-patient').style.display = 'block';
    document.getElementById('consult-desk').style.display = 'none';
}

function addDrug() {
    const i = drugCount++;
    const row = document.createElement('div');
    row.style.cssText = 'display:grid;grid-template-columns:2fr 1.2fr 2fr 36px;gap:0;border-bottom:1px solid var(--border);align-items:center';
    row.innerHTML = `
        <input name="drugs[name][]" placeholder="e.g. Paracetamol 500mg" style="padding:10px 12px;border:none;border-right:1px solid var(--border);font-family:Source Sans 3,sans-serif;font-size:.875rem;outline:none;width:100%">
        <input name="drugs[dosage][]" placeholder="1 tablet" style="padding:10px 12px;border:none;border-right:1px solid var(--border);font-family:Source Sans 3,sans-serif;font-size:.875rem;outline:none;width:100%">
        <input name="drugs[direction][]" placeholder="3x daily after meals" style="padding:10px 12px;border:none;border-right:1px solid var(--border);font-family:Source Sans 3,sans-serif;font-size:.875rem;outline:none;width:100%">
        <button onclick="this.closest('div').remove()" style="display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:var(--muted);width:36px;height:100%">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
        </button>`;
    document.getElementById('drug-rows').appendChild(row);
}

async function submitConsultation() {
    if (!currentApptId) return;
    const symptoms = document.getElementById('cd-symptoms').value.trim();
    const diagnosis = document.getElementById('cd-diagnosis').value.trim();
    const notes = document.getElementById('cd-notes').value.trim();
    if (!diagnosis) {
        showFlash('cd-msg', 'Diagnosis is required.', false);
        return;
    }
    const fd = new FormData();
    fd.append('ajax', 'submit_consultation');
    fd.append('appt_id', currentApptId);
    fd.append('symptoms', symptoms);
    fd.append('diagnosis', diagnosis);
    fd.append('notes', notes);
    document.querySelectorAll('[name="drugs[name][]"]').forEach((el, i) => { fd.append('drugs[name][]', el.value); });
    document.querySelectorAll('[name="drugs[dosage][]"]').forEach(el => fd.append('drugs[dosage][]', el.value));
    document.querySelectorAll('[name="drugs[direction][]"]').forEach(el => fd.append('drugs[direction][]', el.value));
    const res = await fetch('doctor-dashboard.php', { method: 'POST', body: fd });
    const data = await res.json();
    showFlash('cd-msg', data.message, data.success);
    if (data.success) setTimeout(() => { clearConsultation(); location.reload(); }, 1600);
}

async function viewPrescription(rxId) {
    openModal('rxModal');
    document.getElementById('rxBody').innerHTML = '<div style="padding:30px;text-align:center;color:var(--muted)">Loading…</div>';
    const fd = new FormData();
    fd.append('ajax', 'get_prescription');
    fd.append('rx_id', rxId);
    try {
        const res = await fetch('doctor-dashboard.php', { method: 'POST', body: fd });
        const data = await res.json();
        if (!data.success) {
            document.getElementById('rxBody').innerHTML = `<p style="color:var(--danger)">${data.message}</p>`;
            return;
        }
        const rx = data.rx, items = data.items || [];
        let html = `<div style="margin-bottom:18px">
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
                <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700">Patient</div><div style="color:var(--navy);font-weight:600">${rx.student_name}</div></div>
                <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700">Matric</div><div style="color:var(--navy);font-weight:600">${rx.matric_number}</div></div>
                <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700">Status</div><div><span class="badge badge-${rx.status}"><span class="badge-dot"></span>${rx.status.charAt(0).toUpperCase() + rx.status.slice(1)}</span></div></div>
                <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700">Date</div><div style="color:var(--navy);font-weight:600">${new Date(rx.created_at).toLocaleDateString()}</div></div>
            </div>
            <hr style="border:none;border-top:1px solid var(--border);margin:16px 0">
            <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700;margin-bottom:6px">Diagnosis</div><div style="color:var(--navy);line-height:1.6">${rx.diagnosis}</div></div>
            <hr style="border:none;border-top:1px solid var(--border);margin:16px 0">
            <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700;margin-bottom:6px">Symptoms / Complaint</div><div style="color:var(--navy);line-height:1.6;font-size:.9rem">${rx.symptoms || '—'}</div></div>
            <hr style="border:none;border-top:1px solid var(--border);margin:16px 0">
            <div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700;margin-bottom:6px">Doctor Notes</div><div style="color:var(--navy);line-height:1.6;font-size:.9rem">${rx.doctor_notes || '—'}</div></div>
        </div>`;
        if (items.length) {
            html += `<div><div style="font-size:.68rem;color:var(--muted);text-transform:uppercase;font-weight:700;margin-bottom:10px">Medications</div><table style="width:100%;border-collapse:collapse;font-size:.85rem">
                <thead><tr style="border-bottom:1px solid var(--border)"><th style="text-align:left;padding:8px;background:var(--cream)">Drug</th><th style="text-align:left;padding:8px;background:var(--cream)">Dosage</th><th style="text-align:left;padding:8px;background:var(--cream)">Direction</th></tr></thead>
                <tbody>`;
            items.forEach(it => {
                html += `<tr style="border-bottom:1px solid var(--border)"><td style="padding:8px">${it.drug_name}</td><td style="padding:8px">${it.dosage || '—'}</td><td style="padding:8px">${it.direction || '—'}</td></tr>`;
            });
            html += `</tbody></table></div>`;
        }
        document.getElementById('rxBody').innerHTML = html;
    } catch (e) {
        document.getElementById('rxBody').innerHTML = '<p style="color:var(--danger)">Failed to load prescription.</p>';
    }
}
