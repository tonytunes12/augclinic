<?php
require_once 'includes/config.php';
require_once 'includes/icons.php';
requireLogin('pharmacist');
$db=getDB(); $uid=$_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['ajax'])){
    if($_POST['ajax']==='dispense'){
        $rxId=(int)$_POST['rx_id'];$notes=trim($_POST['notes']??'');$paymentStatus=$_POST['payment_status']??'unpaid';
        $stmt=$db->prepare("UPDATE prescriptions SET status='dispensed',payment_status=?,pharmacist_id=?,pharmacist_notes=?,dispensed_at=NOW() WHERE id=?");
        $stmt->bind_param("sisi",$paymentStatus,$uid,$notes,$rxId);$stmt->execute();
        $r=$db->query("SELECT student_id FROM prescriptions WHERE id=$rxId")->fetch_assoc();
        if($r){$sid=$r['student_id'];$stmt2=$db->prepare("INSERT INTO notifications(user_id,title,message,route_type,route_id)VALUES(?,'Medication Ready','Your prescription has been dispensed. Please collect from pharmacy.','prescription',?)");$stmt2->bind_param("ii",$sid,$rxId);$stmt2->execute();}
        jsonResponse(['success'=>true]);
    }
    if($_POST['ajax']==='get_items'){
        $rxId=(int)$_POST['rx_id'];
        $stmt=$db->prepare("SELECT * FROM prescription_items WHERE prescription_id=?");
        $stmt->bind_param("i",$rxId);$stmt->execute();
        jsonResponse(['success'=>true,'items'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }
}

$stats=$db->query("SELECT (SELECT COUNT(*) FROM prescriptions WHERE status='pending') pending,(SELECT COUNT(*) FROM prescriptions WHERE status='dispensed' AND DATE(dispensed_at)=CURDATE()) today,(SELECT COUNT(*) FROM prescriptions WHERE status='dispensed') total,(SELECT COUNT(*) FROM prescriptions) all_rx")->fetch_assoc();

$pendingQ=$db->query("SELECT p.*,u.name student_name,u.matric_number,u.department,c.diagnosis,c.symptoms,c.doctor_notes,d.name doctor_name,a.appointment_type FROM prescriptions p JOIN users u ON u.id=p.student_id JOIN consultations c ON c.id=p.consultation_id JOIN users d ON d.id=p.doctor_id JOIN appointments a ON a.id=p.appointment_id WHERE p.status='pending' ORDER BY p.created_at ASC");
$pending=$pendingQ->fetch_all(MYSQLI_ASSOC);

// Pre-fetch items for pending
$rxItems=[];
if(!empty($pending)){
    $ids=implode(',',array_column($pending,'id'));
    $itemsQ=$db->query("SELECT * FROM prescription_items WHERE prescription_id IN($ids)");
    foreach($itemsQ->fetch_all(MYSQLI_ASSOC) as $item) $rxItems[$item['prescription_id']][]=$item;
}

$dispensedQ=$db->query("SELECT pi.*, p.dispensed_at, u.name student_name, u.matric_number, d.name doctor_name, c.diagnosis FROM prescription_items pi JOIN prescriptions p ON pi.prescription_id = p.id JOIN users u ON p.student_id = u.id JOIN users d ON p.doctor_id = d.id JOIN consultations c ON p.consultation_id = c.id WHERE p.status = 'dispensed' ORDER BY p.dispensed_at DESC LIMIT 100");
$dispensed=$dispensedQ->fetch_all(MYSQLI_ASSOC);

$pageTitle='Pharmacist Dashboard – AUC Clinic'; $activeNav='Overview';
ob_start();
?>
<button class="nav-item active" onclick="show('overview',this)"><?=icon('grid',16,'currentColor')?><span class="nav-label">Overview</span></button>
<button class="nav-item" onclick="show('pending',this)"><?=icon('inbox',16,'currentColor')?><span class="nav-label">Pending Prescriptions</span><?=count($pending)>0?'<span class="nav-badge">'.count($pending).'</span>':''?></button>
<button class="nav-item" onclick="show('dispensed',this)"><?=icon('check-circle',16,'currentColor')?><span class="nav-label">Dispensed Records</span></button>
<?php $sidebarNav=ob_get_clean(); include 'includes/dashboard_header.php'; ?>

<!-- OVERVIEW -->
<div id="sec-overview" class="sec">
<div style="margin-bottom:22px">
    <h2 style="font-family:'Playfair Display',serif;font-size:1.55rem;color:var(--navy)">Good <?=date('H')<12?'morning':(date('H')<17?'afternoon':'evening')?>, <?=htmlspecialchars(explode(' ',$_SESSION['name'])[0])?></h2>
    <p style="color:var(--muted);margin-top:4px;font-size:.9rem">Prescription Dispensing & Management</p>
</div>
<div class="stats-grid">
    <?php foreach([
        ['pill',  '#fff0f2','#e53e3e',(int)$stats['pending'],'Pending',       'Awaiting dispensing'],
        ['check', '#f0fff8','#38a169',(int)$stats['today'],  'Dispensed Today','Prescriptions fulfilled'],
        ['clipboard','#f0f4ff','#4299e1',(int)$stats['total'],'Total Dispensed','All time'],
        ['activity','#fffbf0','#d69e2e',(int)$stats['all_rx'],'All Prescriptions','Total received'],
    ] as $sc):?>
    <div class="stat-card" <?=$sc[0]==='pill'&&$sc[3]>0?'style="border-color:#fed7d7"':''?>>
        <div class="stat-icon-wrap" style="background:<?=$sc[1]?>"><?=icon($sc[0],20,$sc[2])?></div>
        <div class="stat-value" <?=$sc[0]==='pill'&&$sc[3]>0?'style="color:var(--danger)"':''?>><?=$sc[3]?></div>
        <div class="stat-label"><?=$sc[4]?></div>
        <div class="stat-sub"><?=$sc[5]?></div>
    </div>
    <?php endforeach;?>
</div>

<?php if(!empty($pending)):?>
<div class="card">
    <div class="card-header"><h3>Pending Prescriptions</h3><span class="badge badge-pending"><span class="badge-dot"></span><?=count($pending)?> awaiting</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Patient</th><th>Matric</th><th>Physician</th><th>Indication</th><th>Medications</th><th>Date Received</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($pending as $rx):?>
        <tr>
            <td><strong><?=htmlspecialchars($rx['student_name'])?></strong><br><small style="color:var(--muted)"><?=htmlspecialchars($rx['department']??'')?></small></td>
            <td><?=htmlspecialchars($rx['matric_number'])?></td>
            <td><?=htmlspecialchars($rx['doctor_name'])?></td>
            <td style="max-width:160px;font-size:.82rem"><?=htmlspecialchars(substr($rx['diagnosis']??'—',0,50))?></td>
            <td style="font-size:.8rem;color:var(--muted)">
                <?php $items=$rxItems[$rx['id']]??[];echo !empty($items)?implode(', ',array_column($items,'drug_name')):'—';?>
            </td>
            <td style="font-size:.8rem;white-space:nowrap"><?=date('d M, g:ia',strtotime($rx['created_at']))?></td>
            <td><button class="btn btn-primary btn-sm" onclick='openDispense(<?=htmlspecialchars(json_encode($rx))?>,<?=htmlspecialchars(json_encode($rxItems[$rx['id']]??[]))?>)'><?=icon('pill',13,'white')?> Review & Dispense</button></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table></div>
</div>
<?php else:?>
<div class="card"><div class="empty-state"><div class="empty-icon"><?=icon('check-circle',22,'var(--muted)')?></div><p>No pending prescriptions.</p><small>All medications dispensed.</small></div></div>
<?php endif;?>
</div>

<!-- PENDING -->
<div id="sec-pending" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Pending Prescriptions Queue</h2></div>
<?php if(!empty($pending)):?>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Patient</th><th>Matric</th><th>Physician</th><th>Indication</th><th>Medications</th><th>Date Received</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($pending as $rx):?>
    <tr>
        <td><strong><?=htmlspecialchars($rx['student_name'])?></strong></td>
        <td><?=htmlspecialchars($rx['matric_number'])?></td>
        <td><?=htmlspecialchars($rx['doctor_name'])?></td>
        <td style="max-width:160px;font-size:.82rem"><?=htmlspecialchars(substr($rx['diagnosis']??'—',0,50))?></td>
        <td style="font-size:.8rem;color:var(--muted)"><?php $items=$rxItems[$rx['id']]??[];echo !empty($items)?implode(', ',array_column($items,'drug_name')):'—';?></td>
        <td style="font-size:.8rem;white-space:nowrap"><?=date('d M Y',strtotime($rx['created_at']))?></td>
        <td><button class="btn btn-primary btn-sm" onclick='openDispense(<?=htmlspecialchars(json_encode($rx))?>,<?=htmlspecialchars(json_encode($rxItems[$rx['id']]??[]))?>)'><?=icon('pill',13,'white')?> Review & Dispense</button></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table></div></div>
<?php else:?><div class="card"><div class="empty-state"><div class="empty-icon"><?=icon('check-circle',22,'var(--muted)')?></div><p>No pending prescriptions at this time.</p><small>Prescription queue is current.</small></div></div><?php endif;?>
</div>

<!-- DISPENSED -->
<div id="sec-dispensed" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Dispensed Medications</h2></div>
<?php if(!empty($dispensed)):?>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Patient</th><th>Matric</th><th>Medicine</th><th>Dosage</th><th>Direction</th><th>Dispensed</th></tr></thead>
    <tbody>
    <?php foreach($dispensed as $item):?>
    <tr>
        <td><strong><?=htmlspecialchars($item['student_name'])?></strong></td>
        <td><?=htmlspecialchars($item['matric_number'])?></td>
        <td style="font-weight:600"><?=htmlspecialchars($item['drug_name'])?></td>
        <td style="font-size:.85rem"><?=htmlspecialchars($item['dosage']??'—')?></td>
        <td style="max-width:200px;font-size:.85rem"><?=htmlspecialchars($item['direction']??'—')?></td>
        <td style="white-space:nowrap;font-size:.82rem"><?=$item['dispensed_at']?date('d M Y, g:ia',strtotime($item['dispensed_at'])):'—'?></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table></div></div>
<?php else:?><div class="card"><div class="empty-state"><div class="empty-icon"><?=icon('clipboard',22,'var(--muted)')?></div><p>No dispensed medications available.</p><small>Dispensed prescriptions will appear here.</small></div></div><?php endif;?>
</div>

<!-- DISPENSE MODAL -->
<div class="modal-overlay" id="dispenseModal">
    <div class="modal" style="max-width:620px">
        <div class="modal-header">
            <h3>Prescription Details</h3>
            <button class="modal-close" onclick="closeModal('dispenseModal')"><?=icon('x',14,'currentColor')?></button>
        </div>
        <div class="modal-body">
            <div id="rx-meta" style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;padding:14px;background:var(--cream);border-radius:8px"></div>
            <div style="margin-bottom:14px">
                <div style="font-size:.69rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:8px">Medications to Dispense</div>
                <div id="rx-drugs"></div>
            </div>
            <div id="rx-notes-wrap" style="margin-bottom:16px;padding:12px 14px;background:#f0f4ff;border-radius:8px;display:none">
                <div style="font-size:.69rem;font-weight:700;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Doctor's Notes</div>
                <div id="rx-notes-text" style="font-size:.875rem"></div>
            </div>
            <div class="form-group">
                <label>Payment Status *</label>
                <select id="payment-status" required style="padding:10px 12px;border:1.5px solid var(--border);border-radius:8px;font-family:'Source Sans 3',sans-serif;width:100%;font-size:.9rem;outline:none">
                    <option value="">— Select —</option>
                    <option value="paid">Paid</option>
                    <option value="unpaid">Unpaid</option>
                    <option value="partial_payment">Partial Payment</option>
                </select>
            </div>
            <div class="form-group"><label>Dispensing Notes (optional)</label><textarea id="pharm-notes" rows="2" placeholder="Document substitutions, dosage clarifications, or clinical notes…"></textarea></div>
            <input type="hidden" id="dispense-rx-id">
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('dispenseModal')">Cancel</button>
            <button class="btn btn-primary" onclick="submitDispense()"><?=icon('check',14,'white')?> Confirm Dispensing</button>
        </div>
    </div>
</div>

<link rel="stylesheet" href="css/pharmacist-dashboard.css">
<script src="js/pharmacist-dashboard.js"></script>
<?php include 'includes/dashboard_footer.php'; ?>
