<?php
require_once 'includes/config.php';
require_once 'includes/icons.php';
requireLogin('doctor');
$db=getDB(); $uid=$_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['ajax'])){
    if($_POST['ajax']==='submit_consultation'){
        $apptId=(int)$_POST['appt_id'];
        $symptoms=trim($_POST['symptoms']??'');$diagnosis=trim($_POST['diagnosis']??'');$notes=trim($_POST['notes']??'');
        $drugs=$_POST['drugs']??[];
        if(!$diagnosis)jsonResponse(['success'=>false,'message'=>'Diagnosis is required.']);
        $stmt=$db->prepare("INSERT INTO consultations(appointment_id,doctor_id,symptoms,diagnosis,doctor_notes,status)VALUES(?,?,?,?,?,'forwarded')");
        $stmt->bind_param("iisss",$apptId,$uid,$symptoms,$diagnosis,$notes);$stmt->execute();
        $consultId=$db->insert_id;
        $r=$db->query("SELECT student_id FROM appointments WHERE id=$apptId")->fetch_assoc();
        $sid=$r['student_id'];
        $stmt2=$db->prepare("INSERT INTO prescriptions(consultation_id,appointment_id,student_id,doctor_id,status)VALUES(?,?,?,?,'pending')");
        $stmt2->bind_param("iiii",$consultId,$apptId,$sid,$uid);$stmt2->execute();
        $rxId=$db->insert_id;
        if(!empty($drugs['name'])){
            foreach($drugs['name'] as $i=>$dname){
                $dname=trim($dname); if(!$dname)continue;
                $dos=trim($drugs['dosage'][$i]??'');$dir=trim($drugs['direction'][$i]??'');
                $stmt3=$db->prepare("INSERT INTO prescription_items(prescription_id,drug_name,dosage,direction)VALUES(?,?,?,?)");
                $stmt3->bind_param("isss",$rxId,$dname,$dos,$dir);$stmt3->execute();
            }
        }
        $db->query("UPDATE appointments SET status='completed' WHERE id=$apptId");
        $db->query("INSERT INTO notifications(user_id,title,message,route_type,route_id)SELECT id,'New Prescription','A doctor has forwarded a prescription for dispensing.','prescription',$rxId FROM users WHERE role='pharmacist'");
        $stmt4=$db->prepare("INSERT INTO notifications(user_id,title,message,route_type,route_id)VALUES(?,'Consultation Complete','Your consultation is complete. Prescription sent to pharmacy.','prescription',?)");
        $stmt4->bind_param("ii",$sid,$rxId);$stmt4->execute();
        jsonResponse(['success'=>true,'message'=>'Consultation saved and prescription forwarded to pharmacist.']);
    }
    if($_POST['ajax']==='get_prescription'){
        $rxId=(int)$_POST['rx_id'];
        $rx=$db->query("SELECT p.*,c.symptoms,c.diagnosis,c.doctor_notes,u.name as student_name,u.matric_number FROM prescriptions p JOIN consultations c ON c.id=p.consultation_id JOIN users u ON u.id=p.student_id WHERE p.id=$rxId AND p.doctor_id=$uid")->fetch_assoc();
        if(!$rx)jsonResponse(['success'=>false,'message'=>'Not found.']);
        $items=$db->query("SELECT * FROM prescription_items WHERE prescription_id=$rxId")->fetch_all(MYSQLI_ASSOC);
        jsonResponse(['success'=>true,'rx'=>$rx,'items'=>$items]);
    }
}

$stats=$db->query("SELECT (SELECT COUNT(*) FROM appointments WHERE status='approved') queue,(SELECT COUNT(*) FROM consultations WHERE doctor_id=$uid AND DATE(created_at)=CURDATE()) today,(SELECT COUNT(*) FROM consultations WHERE doctor_id=$uid) total,(SELECT COUNT(*) FROM prescriptions WHERE doctor_id=$uid) rx_sent")->fetch_assoc();
$queue=$db->query("SELECT a.*,u.name student_name,u.matric_number,u.department,u.gender,u.blood_group FROM appointments a JOIN users u ON u.id=a.student_id WHERE a.status='approved' ORDER BY a.approved_at ASC")->fetch_all(MYSQLI_ASSOC);
$history=$db->query("SELECT c.*,a.appointment_type,u.name student_name,u.matric_number FROM consultations c JOIN appointments a ON a.id=c.appointment_id JOIN users u ON u.id=a.student_id WHERE c.doctor_id=$uid ORDER BY c.created_at DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
$rxSent=$db->query("SELECT p.*,u.name student_name,u.matric_number,c.diagnosis FROM prescriptions p JOIN users u ON u.id=p.student_id JOIN consultations c ON c.id=p.consultation_id WHERE p.doctor_id=$uid ORDER BY p.created_at DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);

$pageTitle='Doctor Dashboard – AUC Clinic'; $activeNav='Overview';
$queueBadge=count($queue)>0?'<span class="nav-badge">'.count($queue).'</span>':'';
ob_start();
?>
<button class="nav-item active" onclick="show('overview',this)"><?=icon('grid',16,'currentColor')?><span class="nav-label">Overview</span></button>
<button class="nav-item" onclick="show('queue',this)"><?=icon('inbox',16,'currentColor')?><span class="nav-label">Incoming Records</span><?=count($queue)>0?'<span class="nav-badge">'.count($queue).'</span>':''?></button>
<button class="nav-item" onclick="show('consultation',this)"><?=icon('clock',16,'currentColor')?><span class="nav-label">Consultation Desk</span></button>
<button class="nav-item" onclick="show('prescriptions',this)"><?=icon('send',16,'currentColor')?><span class="nav-label">Prescriptions Sent</span></button>
<button class="nav-item" onclick="show('history',this)"><?=icon('history',16,'currentColor')?><span class="nav-label">Consultation History</span></button>
<?php $sidebarNav=ob_get_clean(); include 'includes/dashboard_header.php'; ?>

<!-- OVERVIEW -->
<div id="sec-overview" class="sec">
<div style="margin-bottom:22px">
    <h2 style="font-family:'Playfair Display',serif;font-size:1.55rem;color:var(--navy)">Good <?=date('H')<12?'morning':(date('H')<17?'afternoon':'evening')?>, <?=htmlspecialchars(explode(' ',$_SESSION['name'])[0])?></h2>
    <p style="color:var(--muted);margin-top:4px;font-size:.9rem">Consultation desk overview</p>
</div>
<div class="stats-grid">
    <?php foreach([
        ['inbox','#f0f4ff','#4299e1',(int)$stats['queue'],'Patient Queue','Awaiting consultation'],
        ['stethoscope','#f0fff8','#38a169',(int)$stats['today'],'Seen Today','Consultations done'],
        ['clipboard','#fff0f2','#e53e3e',(int)$stats['total'],'Total Consultations','All time'],
        ['pill','#fffbf0','#d69e2e',(int)$stats['rx_sent'],'Prescriptions Sent','To pharmacist'],
    ] as $sc):?>
    <div class="stat-card">
        <div class="stat-icon-wrap" style="background:<?=$sc[1]?>"><?=icon($sc[0],20,$sc[2])?></div>
        <div class="stat-value"><?=$sc[3]?></div>
        <div class="stat-label"><?=$sc[4]?></div>
        <div class="stat-sub"><?=$sc[5]?></div>
    </div>
    <?php endforeach;?>
</div>
<?php if(!empty($queue)):?>
<div class="card">
    <div class="card-header"><h3>Patient Queue</h3><span class="badge badge-approved"><span class="badge-dot"></span><?=count($queue)?> waiting</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Patient</th><th>Matric</th><th>Type</th><th>Complaint</th><th>Priority</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($queue as $a):?>
        <tr>
            <td><strong><?=htmlspecialchars($a['student_name'])?></strong><br><small style="color:var(--muted)"><?=htmlspecialchars($a['department']??'')?></small></td>
            <td><?=htmlspecialchars($a['matric_number'])?></td>
            <td style="font-size:.85rem"><?=htmlspecialchars($a['appointment_type'])?></td>
            <td style="max-width:160px;font-size:.82rem;color:var(--muted)"><?=htmlspecialchars(substr($a['reason']??'',0,55))?></td>
            <td><span class="badge badge-<?=($a['priority']??'normal')==='urgent'?'open':'approved'?>"><span class="badge-dot"></span><?=ucfirst($a['priority']??'normal')?></span></td>
            <td><button class="btn btn-primary btn-sm" onclick='openConsultation(<?=htmlspecialchars(json_encode($a))?>)'><?=icon('stethoscope',13,'white')?> Consult</button></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table></div>
</div>
<?php else:?>
<div class="card"><div class="empty-state"><div class="empty-icon"><?=icon('check-circle',22,'var(--muted)')?></div><p>No patients in queue.</p><small>All caught up for now.</small></div></div>
<?php endif;?>
</div>

<!-- INCOMING RECORDS -->
<div id="sec-queue" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Incoming Records</h2></div>
<div class="card"><div class="table-wrap">
    <?php if(!empty($queue)):?>
    <table>
        <thead><tr><th>Patient</th><th>Matric</th><th>Department</th><th>Type</th><th>Complaint</th><th>Priority</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($queue as $a):?>
        <tr>
            <td><strong><?=htmlspecialchars($a['student_name'])?></strong></td>
            <td><?=htmlspecialchars($a['matric_number'])?></td>
            <td><?=htmlspecialchars($a['department']??'—')?></td>
            <td><?=htmlspecialchars($a['appointment_type'])?></td>
            <td style="max-width:160px;font-size:.82rem"><?=htmlspecialchars($a['reason']??'—')?></td>
            <td><span class="badge badge-<?=($a['priority']??'normal')==='urgent'?'open':'approved'?>"><span class="badge-dot"></span><?=ucfirst($a['priority']??'normal')?></span></td>
            <td><button class="btn btn-primary btn-sm" onclick='openConsultation(<?=htmlspecialchars(json_encode($a))?>)'><?=icon('stethoscope',13,'white')?> Consult</button></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php else:?><div class="empty-state"><div class="empty-icon"><?=icon('inbox',22,'var(--muted)')?></div><p>No incoming records.</p></div><?php endif;?>
</div></div>
</div>

<!-- CONSULTATION DESK -->
<div id="sec-consultation" class="sec" style="display:none">
<div id="no-patient" style="display:block">
    <div class="empty-state" style="padding:70px">
        <div class="empty-icon"><?=icon('clock',24,'var(--muted)')?></div>
        <p>No patient selected.</p>
        <small>Select a patient from the queue to begin consultation.</small>
        <br><button class="btn btn-primary" style="margin-top:14px" onclick="show('queue')"><?=icon('inbox',14,'white')?> View Queue</button>
    </div>
</div>

<div id="consult-desk" style="display:none">
    <!-- Patient info bar -->
    <div style="display:flex;align-items:center;gap:14px;margin-bottom:22px;padding:14px 18px;background:white;border-radius:10px;border:1px solid var(--border);flex-wrap:wrap">
        <div id="cd-avatar" style="width:40px;height:40px;border-radius:50%;background:var(--accent);color:white;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem;flex-shrink:0"></div>
        <div style="flex:1">
            <div id="cd-name" style="font-family:'Playfair Display',serif;font-size:1.1rem;color:var(--navy);font-weight:600"></div>
            <div id="cd-info" style="font-size:.8rem;color:var(--muted);margin-top:2px"></div>
        </div>
        <button class="btn btn-ghost btn-sm" onclick="clearConsultation()"><?=icon('x',13,'currentColor')?> Cancel</button>
    </div>

    <!-- Consultation form — matches screenshot layout exactly -->
    <div style="margin-bottom:18px;padding:20px 22px;background:white;border-radius:12px;border:1px solid var(--border)">
        <div style="font-family:'Playfair Display',serif;font-size:1.15rem;color:var(--navy);font-weight:600;margin-bottom:4px">Diagnosis &amp; Prescription</div>
        <div style="font-size:.82rem;color:var(--muted);margin-bottom:20px">Complete this consultation and forward medication to pharmacist</div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:18px" class="consult-grid">
            <div>
                <div style="font-size:.69rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:8px">SYMPTOMS / COMPLAINT</div>
                <textarea id="cd-symptoms" rows="6" style="width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:'Source Sans 3',sans-serif;font-size:.9rem;resize:vertical;outline:none;transition:border-color .15s" placeholder="Recurring headache and dizziness for 3 days." onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'"></textarea>
            </div>
            <div>
                <div style="font-size:.69rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:8px">DIAGNOSIS</div>
                <textarea id="cd-diagnosis" rows="6" style="width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:'Source Sans 3',sans-serif;font-size:.9rem;resize:vertical;outline:none;transition:border-color .15s" placeholder="Enter diagnosis…" onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'"></textarea>
            </div>
        </div>

        <div style="margin-bottom:18px">
            <div style="font-size:.69rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:8px">DOCTOR NOTES</div>
            <textarea id="cd-notes" rows="4" style="width:100%;padding:12px 14px;border:1.5px solid var(--border);border-radius:8px;font-family:'Source Sans 3',sans-serif;font-size:.9rem;resize:vertical;outline:none;transition:border-color .15s" placeholder="Clinical notes, observations, treatment plan…" onfocus="this.style.borderColor='var(--accent)'" onblur="this.style.borderColor='var(--border)'"></textarea>
        </div>

        <!-- Prescription table -->
        <div>
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
                <div style="font-size:.69rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted)">PRESCRIPTION</div>
                <button class="btn btn-ghost btn-sm" onclick="addDrug()"><?=icon('plus',13,'currentColor')?> Add Drug</button>
            </div>
            <div style="border:1px solid var(--border);border-radius:8px;overflow:hidden">
                <div style="display:grid;grid-template-columns:2fr 1.2fr 2fr 36px;gap:0;background:var(--cream);padding:9px 12px;border-bottom:1px solid var(--border)">
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--muted)">Drug Name</div>
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--muted)">Dosage</div>
                    <div style="font-size:.68rem;font-weight:700;text-transform:uppercase;color:var(--muted)">Direction</div>
                    <div></div>
                </div>
                <div id="drug-rows"></div>
            </div>
        </div>
    </div>

    <div id="cd-msg" style="margin-bottom:10px"></div>
    <div style="display:flex;gap:10px">
        <button class="btn btn-primary" onclick="submitConsultation()" style="padding:11px 20px"><?=icon('send',14,'white')?> Complete &amp; Forward to Pharmacist</button>
        <button class="btn btn-ghost" onclick="clearConsultation()">Cancel</button>
    </div>
</div>
</div>

<!-- PRESCRIPTIONS SENT -->
<div id="sec-prescriptions" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Prescriptions Sent</h2></div>
<div class="card"><div class="table-wrap">
    <?php if(!empty($rxSent)):?>
    <table>
        <thead><tr><th>Date</th><th>Patient</th><th>Matric</th><th>Diagnosis</th><th>Status</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($rxSent as $rx):?>
        <tr>
            <td style="white-space:nowrap"><?=date('d M Y',strtotime($rx['created_at']))?></td>
            <td><?=htmlspecialchars($rx['student_name'])?></td>
            <td><?=htmlspecialchars($rx['matric_number'])?></td>
            <td style="max-width:200px"><?=htmlspecialchars(substr($rx['diagnosis']??'—',0,60))?></td>
            <td><span class="badge badge-<?=$rx['status']?>"><span class="badge-dot"></span><?=ucfirst($rx['status'])?></span></td>
            <td><button class="btn btn-ghost btn-xs" onclick="viewPrescription(<?=$rx['id']?>)"><?=icon('eye',12,'currentColor')?> View</button></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php else:?><div class="empty-state"><div class="empty-icon"><?=icon('send',22,'var(--muted)')?></div><p>No prescriptions sent yet.</p></div><?php endif;?>
</div></div>
</div>

<!-- HISTORY -->
<div id="sec-history" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Consultation History</h2></div>
<div class="card"><div class="table-wrap">
    <?php if(!empty($history)):?>
    <table>
        <thead><tr><th>Date</th><th>Patient</th><th>Matric</th><th>Type</th><th>Diagnosis</th></tr></thead>
        <tbody>
        <?php foreach($history as $c):?>
        <tr>
            <td style="white-space:nowrap"><?=date('d M Y',strtotime($c['created_at']))?></td>
            <td><?=htmlspecialchars($c['student_name'])?></td>
            <td><?=htmlspecialchars($c['matric_number'])?></td>
            <td><?=htmlspecialchars($c['appointment_type'])?></td>
            <td style="max-width:200px"><?=htmlspecialchars(substr($c['diagnosis']??'—',0,65))?></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table>
    <?php else:?><div class="empty-state"><div class="empty-icon"><?=icon('history',22,'var(--muted)')?></div><p>No consultation history yet.</p></div><?php endif;?>
</div></div>
</div>

<link rel="stylesheet" href="css/doctor-dashboard.css">

<!-- View Prescription Modal -->
<div class="modal-overlay" id="rxModal">
    <div class="modal" style="max-width:600px">
        <div class="modal-header"><h3>Prescription Details</h3><button class="modal-close" onclick="closeModal('rxModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body" id="rxBody"><div style="padding:30px;text-align:center;color:var(--muted)">Loading…</div></div>
        <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('rxModal')">Close</button><button class="btn btn-primary" onclick="window.print()"><?=icon('printer',14,'white')?> Print</button></div>
    </div>
</div>

<script src="js/doctor-dashboard.js"></script>
<?php include 'includes/dashboard_footer.php'; ?>
