const TITLES = {
    overview: 'Overview',
    lookup: 'Patient Lookup & Records',
    appointments: 'Appointments',
    create: 'Create Appointment',
    emergencies: 'Emergency Alerts',
    students: 'All Patients'
};

function show(name, navEl) {
    document.querySelectorAll('.sec').forEach(s => s.style.display = 'none');
    document.getElementById('sec-' + name).style.display = 'block';
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (navEl) navEl.classList.add('active');
    document.getElementById('pageTitle').textContent = TITLES[name] || name;
    closeSidebar();
}

function filterA(s, btn) {
    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.ar').forEach(r => r.style.display = (s === 'all' || r.dataset.status === s) ? '' : 'none');
}

function openApprove(id) {
    document.getElementById('approve-id').value = id;
    document.getElementById('approve-notes').value = '';
    openModal('approveModal');
}

function openReject(id) {
    document.getElementById('reject-id').value = id;
    document.getElementById('reject-notes').value = '';
    openModal('rejectModal');
}

function openEmrg(id) {
    document.getElementById('emrg-id').value = id;
    document.getElementById('emrg-notes').value = '';
    openModal('emrgModal');
}

async function post(data) {
    const fd = new FormData();
    Object.entries(data).forEach(([k, v]) => fd.append(k, v));
    const res = await fetch('nurse-dashboard.php', { method: 'POST', body: fd });
    return res.json();
}

async function submitApprove() {
    const data = await post({
        ajax: 'approve',
        appt_id: document.getElementById('approve-id').value,
        notes: document.getElementById('approve-notes').value
    });
    closeModal('approveModal');
    if (data.success) location.reload();
    else alert('Error');
}

async function submitReject() {
    const data = await post({
        ajax: 'reject',
        appt_id: document.getElementById('reject-id').value,
        notes: document.getElementById('reject-notes').value
    });
    closeModal('rejectModal');
    if (data.success) location.reload();
    else alert('Error');
}

async function submitEmrg() {
    const data = await post({
        ajax: 'respond_emrg',
        emrg_id: document.getElementById('emrg-id').value,
        notes: document.getElementById('emrg-notes').value
    });
    closeModal('emrgModal');
    if (data.success) location.reload();
}

async function createAppt() {
    const matric = document.getElementById('ca-matric').value.trim();
    const reason = document.getElementById('ca-reason').value.trim();
    if (!matric || !reason) {
        showFlash('create-msg', 'Matric number and reason are required.', false);
        return;
    }
    const data = await post({
        ajax: 'create_appt',
        matric,
        type: document.getElementById('ca-type').value,
        reason,
        priority: document.getElementById('ca-priority').value
    });
    showFlash('create-msg', data.message, data.success);
    if (data.success) {
        document.getElementById('ca-matric').value = '';
        document.getElementById('ca-reason').value = '';
    }
}

let st, currentStudentId = null;

async function searchStudents() {
    clearTimeout(st);
    st = setTimeout(async () => {
        const q = document.getElementById('student-q').value.trim();
        if (q.length < 2) {
            document.getElementById('student-results').innerHTML = '';
            return;
        }
        const data = await post({ ajax: 'search_student', q });
        const el = document.getElementById('student-results');
        if (!data.students?.length) {
            el.innerHTML = '<p style="color:var(--muted);font-size:.875rem">No students found.</p>';
            return;
        }
        el.innerHTML = `<table style="width:100%;border-collapse:collapse">
            <thead><tr><th style="text-align:left;padding:8px 12px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Name</th><th style="text-align:left;padding:8px 12px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Matric</th><th style="text-align:left;padding:8px 12px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Department</th><th style="text-align:left;padding:8px 12px;font-size:.69rem;text-transform:uppercase;color:var(--muted);border-bottom:1px solid var(--border)">Action</th></tr></thead>
            <tbody>${data.students.map(s => `<tr><td style="padding:11px 12px;border-bottom:1px solid var(--border)"><strong>${s.name}</strong></td><td style="padding:11px 12px;border-bottom:1px solid var(--border)">${s.matric_number}</td><td style="padding:11px 12px;border-bottom:1px solid var(--border)">${s.department || '—'}</td><td style="padding:11px 12px;border-bottom:1px solid var(--border)"><button class="btn btn-primary btn-xs" onclick="viewStudentRecord(${s.id})">View Record</button></td></tr>`).join('')}</tbody></table>`;
    }, 300);
}

async function viewStudentRecord(studentId) {
    currentStudentId = studentId;
    openModal('studentModal');
    document.getElementById('studentBody').innerHTML = '<div style="padding:30px;text-align:center;color:var(--muted)">Loading…</div>';
    const data = await post({ ajax: 'get_student_record', student_id: studentId });
    if (!data.success) {
        document.getElementById('studentBody').innerHTML = `<p style="color:var(--danger)">${data.message}</p>`;
        document.getElementById('send-to-doctor-btn').style.display = 'none';
        document.getElementById('vitals-section').style.display = 'none';
        return;
    }
    const student = data.student;
    const appts = data.appointments || [];
    const emrgs = data.emergencies || [];
    
    // Check for pending/current appointments
    const pendingAppt = appts.find(a => a.status === 'pending' || a.status === 'approved');
    const apptStatus = pendingAppt ? `<span style="display:inline-block;background:#f0fff8;color:#38a169;padding:6px 12px;border-radius:6px;font-size:.75rem;font-weight:600;border:1px solid #c6f6d5">✓ Appointment Booked</span>` : `<span style="display:inline-block;background:#fff5f5;color:#c53030;padding:6px 12px;border-radius:6px;font-size:.75rem;font-weight:600;border:1px solid #fed7d7">✕ No Active Appointment</span>`;
    
    let html = `
        <div style="display:grid;grid-template-columns:180px 1fr;gap:16px">
            <div style="text-align:center">
                <div style="width:100px;height:100px;border-radius:50%;background:var(--accent);color:white;font-size:2rem;display:flex;align-items:center;justify-content:center;font-weight:700;margin:0 auto 12px">${student.name.substring(0,1).toUpperCase()}</div>
                <div style="font-weight:600;color:var(--navy)">${student.name}</div>
                <div style="font-size:.8rem;color:var(--muted)">${student.matric_number}</div>
                <span style="display:inline-block;background:var(--accent-light);color:var(--accent);padding:3px 10px;border-radius:20px;font-size:.7rem;font-weight:600;margin-top:8px;text-transform:uppercase">Student</span>
            </div>
            <div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px">
                    <div><div style="font-size:.7rem;color:var(--muted);text-transform:uppercase;font-weight:700">Department</div><div style="color:var(--navy);font-weight:600">${student.department || '—'}</div></div>
                    <div><div style="font-size:.7rem;color:var(--muted);text-transform:uppercase;font-weight:700">Gender</div><div style="color:var(--navy);font-weight:600">${student.gender || '—'}</div></div>
                    <div><div style="font-size:.7rem;color:var(--muted);text-transform:uppercase;font-weight:700">Blood Group</div><div style="color:var(--navy);font-weight:600">${student.blood_group || '—'}</div></div>
                    <div><div style="font-size:.7rem;color:var(--muted);text-transform:uppercase;font-weight:700">Email</div><div style="color:var(--navy);font-weight:600;word-break:break-all">${student.email || '—'}</div></div>
                </div>
                <div style="border-top:1px solid var(--border);padding-top:12px">
                    <div style="font-size:.75rem;color:var(--muted);text-transform:uppercase;font-weight:700;margin-bottom:12px">Status & Summary</div>
                    <div style="margin-bottom:10px">${apptStatus}</div>
                    <div style="font-size:.9rem;display:flex;gap:16px">
                        <div><strong>${appts.length}</strong> <span style="color:var(--muted)">appointments</span></div>
                        <div><strong>${emrgs.length}</strong> <span style="color:var(--muted)">alerts</span></div>
                    </div>
                </div>
            </div>
        </div>
        <hr style="border:none;border-top:1px solid var(--border);margin:16px 0">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div>
                <h4 style="color:var(--navy);margin-bottom:12px">Appointment History</h4>
                ${appts.length ? `<table style="width:100%;border-collapse:collapse;font-size:.85rem">
                    <thead><tr style="border-bottom:1px solid var(--border)"><th style="text-align:left;padding:6px">Type</th><th style="text-align:left;padding:6px">Status</th><th style="text-align:left;padding:6px">Date</th></tr></thead>
                    <tbody>
                    ${appts.slice(0,5).map(a => `<tr style="border-bottom:1px solid var(--border)"><td style="padding:6px">${a.appointment_type}</td><td style="padding:6px"><span class="badge badge-${a.status}">${a.status}</span></td><td style="padding:6px;font-size:.75rem">${new Date(a.created_at).toLocaleDateString()}</td></tr>`).join('')}
                    </tbody>
                </table>` : '<p style="color:var(--muted);font-size:.85rem">No prior appointments on file.</p>'}
            </div>
            <div>
                <h4 style="color:var(--navy);margin-bottom:12px">Emergency History</h4>
                ${emrgs.length ? `<div style="display:flex;flex-direction:column;gap:8px;font-size:.85rem">
                    ${emrgs.slice(0,5).map(e => `<div style="padding:8px;background:var(--cream);border-radius:6px;border-left:3px solid var(--danger)">
                        <div style="font-weight:600;color:var(--navy)">${e.description.substring(0,40)}…</div>
                        <div style="font-size:.75rem;color:var(--muted);margin-top:2px">${new Date(e.created_at).toLocaleDateString()} • ${e.can_walk ? 'Mobility: '+e.can_walk : 'Unknown mobility'}</div>
                    </div>`).join('')}
                </div>` : '<p style="color:var(--muted);font-size:.85rem">No emergency records.</p>'}
            </div>
        </div>
    `;
    document.getElementById('studentBody').innerHTML = html;
    document.getElementById('vitals-section').style.display = 'block';
    
    // Show appropriate action button based on appointment status
    const btn = document.getElementById('send-to-doctor-btn');
    if (pendingAppt) {
        btn.textContent = '✓ Send Patient to Doctor';
        btn.style.display = 'inline-flex';
    } else {
        btn.textContent = '+ Create Appointment & Send to Doctor';
        btn.style.display = 'inline-flex';
    }
    
    document.getElementById('vital-temp').value = '';
    document.getElementById('vital-weight').value = '';
    document.getElementById('vital-notes').value = '';
}

async function sendToDoctor() {
    if (!currentStudentId) return;
    const temp = document.getElementById('vital-temp').value.trim();
    const weight = document.getElementById('vital-weight').value.trim();
    const notes = document.getElementById('vital-notes').value.trim();
    
    if (!temp || !weight) {
        showFlash('vital-msg', 'Please enter temperature and weight.', false);
        return;
    }
    
    const data = await post({
        ajax: 'send_to_doctor',
        student_id: currentStudentId,
        temperature: temp,
        weight: weight,
        notes: notes
    });
    showFlash('vital-msg', data.message, data.success);
    if (data.success) {
        setTimeout(() => {
            closeModal('studentModal');
            location.reload();
        }, 1600);
    }
}
