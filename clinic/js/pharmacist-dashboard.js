const TITLES = {
    overview: 'Overview',
    pending: 'Pending Prescriptions',
    dispensed: 'Dispensed Records'
};

function show(name, navEl) {
    document.querySelectorAll('.sec').forEach(s => s.style.display = 'none');
    document.getElementById('sec-' + name).style.display = 'block';
    document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
    if (navEl) navEl.classList.add('active');
    document.getElementById('pageTitle').textContent = TITLES[name] || name;
    closeSidebar();
}

function openDispense(rx, items) {
    document.getElementById('dispense-rx-id').value = rx.id;
    document.getElementById('pharm-notes').value = '';
    document.getElementById('rx-meta').innerHTML = `
        <div><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700">Patient</div><div style="font-weight:600;margin-top:2px">${rx.student_name}</div><div style="font-size:.8rem;color:var(--muted)">${rx.matric_number}</div></div>
        <div><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700">Doctor</div><div style="font-weight:600;margin-top:2px">${rx.doctor_name}</div></div>
        <div style="grid-column:1/-1"><div style="font-size:.68rem;text-transform:uppercase;color:var(--muted);font-weight:700">Diagnosis</div><div style="font-size:.9rem;margin-top:2px">${rx.diagnosis || '—'}</div></div>`;
    if (rx.doctor_notes) {
        document.getElementById('rx-notes-wrap').style.display = 'block';
        document.getElementById('rx-notes-text').textContent = rx.doctor_notes;
    } else {
        document.getElementById('rx-notes-wrap').style.display = 'none';
    }
    if (items && items.length) {
        document.getElementById('rx-drugs').innerHTML = `<table style="width:100%;border-collapse:collapse;border:1px solid var(--border);border-radius:8px;overflow:hidden">
            <thead><tr>
                <th style="text-align:left;padding:9px 12px;font-size:.68rem;text-transform:uppercase;color:var(--muted);background:var(--cream);border-bottom:1px solid var(--border)">Drug</th>
                <th style="text-align:left;padding:9px 12px;font-size:.68rem;text-transform:uppercase;color:var(--muted);background:var(--cream);border-bottom:1px solid var(--border)">Dosage</th>
                <th style="text-align:left;padding:9px 12px;font-size:.68rem;text-transform:uppercase;color:var(--muted);background:var(--cream);border-bottom:1px solid var(--border)">Direction</th>
            </tr></thead><tbody>
            ${items.map((i, idx) => `<tr style="${idx < items.length - 1 ? 'border-bottom:1px solid var(--border)' : ''}">
                <td style="padding:10px 12px;font-weight:600">${i.drug_name}</td>
                <td style="padding:10px 12px">${i.dosage || '—'}</td>
                <td style="padding:10px 12px">${i.direction || '—'}</td>
            </tr>`).join('')}
            </tbody></table>`;
    } else {
        document.getElementById('rx-drugs').innerHTML = '<p style="color:var(--muted);font-size:.875rem">No specific drugs listed.</p>';
    }
    openModal('dispenseModal');
}

async function submitDispense() {
    const id = document.getElementById('dispense-rx-id').value;
    const notes = document.getElementById('pharm-notes').value;
    const paymentStatus = document.getElementById('payment-status').value;
    if (!paymentStatus) {
        alert('Please select payment status.');
        return;
    }
    const fd = new FormData();
    fd.append('ajax', 'dispense');
    fd.append('rx_id', id);
    fd.append('notes', notes);
    fd.append('payment_status', paymentStatus);
    await fetch('pharmacist-dashboard.php', { method: 'POST', body: fd });
    closeModal('dispenseModal');
    location.reload();
}
