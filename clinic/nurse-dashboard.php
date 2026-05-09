<?php
require_once 'includes/config.php';
require_once 'includes/icons.php';
requireLogin('nurse');

$db=$getDB=getDB(); $uid=$_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['ajax'])){
    if($_POST['ajax']==='approve'){
        $aid=(int)$_POST['appt_id']; $notes=trim($_POST['notes']??'');
        $stmt=$db->prepare("UPDATE appointments SET status='approved',nurse_id=?,nurse_notes=?,approved_at=NOW() WHERE id=?");
        $stmt->bind_param("isi",$uid,$notes,$aid);$stmt->execute();
        $r=$db->query("SELECT student_id FROM appointments WHERE id=$aid")->fetch_assoc();
        if($r){$sid=$r['student_id'];$stmt2=$db->prepare("INSERT INTO notifications(user_id,title,message)VALUES(?,'Appointment Approved','Your appointment has been approved by the nurse.')");$stmt2->bind_param("i",$sid);$stmt2->execute();}
        $db->query("INSERT INTO notifications(user_id,title,message)SELECT id,'Patient Incoming','A patient has been approved and is ready.' FROM users WHERE role='doctor'");
        jsonResponse(['success'=>true]);
    }
    if($_POST['ajax']==='reject'){
        $aid=(int)$_POST['appt_id'];$notes=trim($_POST['notes']??'');
        $stmt=$db->prepare("UPDATE appointments SET status='rejected',nurse_id=?,nurse_notes=? WHERE id=?");
        $stmt->bind_param("isi",$uid,$notes,$aid);$stmt->execute();
        jsonResponse(['success'=>true]);
    }
    if($_POST['ajax']==='create_appt'){
        $matric=trim($_POST['matric']??'');$type=trim($_POST['type']??'General Consultation');
        $reason=trim($_POST['reason']??'');$priority=$_POST['priority']??'normal';
        $sStmt=$db->prepare("SELECT id FROM users WHERE matric_number=? AND role='student'");
        $sStmt->bind_param("s",$matric);$sStmt->execute();
        $student=$sStmt->get_result()->fetch_assoc();
        if(!$student)jsonResponse(['success'=>false,'message'=>'Student not found.']);
        $sid=$student['id'];$num=generateAppNumber();
        $stmt=$db->prepare("INSERT INTO appointments(student_id,appointment_number,appointment_type,reason,status,priority,nurse_id,approved_at)VALUES(?,?,?,?,'approved',?,?,NOW())");
        $stmt->bind_param("issssi",$sid,$num,$type,$reason,$priority,$uid);$stmt->execute();
        $db->query("INSERT INTO notifications(user_id,title,message)SELECT id,'Patient Incoming','New patient queued by nurse.' FROM users WHERE role='doctor'");
        jsonResponse(['success'=>true,'message'=>'Appointment created and approved.']);
    }
    if($_POST['ajax']==='respond_emrg'){
        $eid=(int)$_POST['emrg_id'];$notes=trim($_POST['notes']??'');
        $stmt=$db->prepare("UPDATE emergencies SET status='responded',responded_by=?,response_notes=? WHERE id=?");
        $stmt->bind_param("isi",$uid,$notes,$eid);$stmt->execute();
        jsonResponse(['success'=>true]);
    }
    if($_POST['ajax']==='search_student'){
        $q=trim($_POST['q']??'');
        $stmt=$db->prepare("SELECT id,name,matric_number,department,gender,blood_group FROM users WHERE role='student' AND(name LIKE ? OR matric_number LIKE ?) LIMIT 10");
        $like="%$q%";$stmt->bind_param("ss",$like,$like);$stmt->execute();
        jsonResponse(['success'=>true,'students'=>$stmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }
    if($_POST['ajax']==='get_student_record'){
        $sid=(int)$_POST['student_id'];
        $student=$db->query("SELECT * FROM users WHERE id=$sid AND role='student'")->fetch_assoc();
        if(!$student)jsonResponse(['success'=>false,'message'=>'Student not found.']);
        $appts=$db->query("SELECT * FROM appointments WHERE student_id=$sid ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
        $emrgs=$db->query("SELECT * FROM emergencies WHERE student_id=$sid ORDER BY created_at DESC")->fetch_all(MYSQLI_ASSOC);
        jsonResponse(['success'=>true,'student'=>$student,'appointments'=>$appts,'emergencies'=>$emrgs]);
    }
    if($_POST['ajax']==='send_to_doctor'){
        $sid=(int)$_POST['student_id'];$temp=trim($_POST['temperature']??'');$weight=trim($_POST['weight']??'');
        $notes=trim($_POST['notes']??'');
        $student=$db->query("SELECT matric_number FROM users WHERE id=$sid AND role='student'")->fetch_assoc();
        if(!$student)jsonResponse(['success'=>false,'message'=>'Student not found.']);
        $num=generateAppNumber();
        $reason="Vital Signs - Temp: $temp°C, Weight: $weight kg. Notes: $notes";
        $stmt=$db->prepare("INSERT INTO appointments(student_id,appointment_number,appointment_type,reason,status,priority,nurse_id,approved_at)VALUES(?,?,?,?,'approved','normal',?,NOW())");
        $stmt->bind_param("isssi",$sid,$num,'Check-up',$reason,$uid);
        $stmt->execute();
        $db->query("INSERT INTO notifications(user_id,title,message,route_type,route_id)SELECT id,'New Patient for Consultation','Vitals recorded. Patient ready for consultation.','appointment',LAST_INSERT_ID() FROM users WHERE role='doctor'");
        jsonResponse(['success'=>true,'message'=>'Patient sent to doctor queue with vital signs recorded.']);
    }
    if($_POST['ajax']==='quick_create_appt'){
        $sid=(int)$_POST['student_id'];$type=trim($_POST['type']??'General Consultation');
        $reason=trim($_POST['reason']??'');
        if(!$reason)jsonResponse(['success'=>false,'message'=>'Reason is required.']);
        $num=generateAppNumber();
        $stmt=$db->prepare("INSERT INTO appointments(student_id,appointment_number,appointment_type,reason,status,priority,nurse_id,approved_at)VALUES(?,?,?,?,'approved','normal',?,NOW())");
        $stmt->bind_param("isssi",$sid,$num,$type,$reason,$uid);
        $stmt->execute();
        $db->query("INSERT INTO notifications(user_id,title,message,route_type,route_id)SELECT id,'New Patient Queued','A patient has been registered and is ready for consultation.','appointment',LAST_INSERT_ID() FROM users WHERE role='doctor'");
        jsonResponse(['success'=>true,'message'=>'Appointment created and patient sent to doctor queue.']);
    }
}

$stats=$db->query("SELECT (SELECT COUNT(*) FROM appointments WHERE status='pending') pending,(SELECT COUNT(*) FROM appointments WHERE status='approved') approved,(SELECT COUNT(*) FROM appointments WHERE DATE(created_at)=CURDATE()) today,(SELECT COUNT(*) FROM emergencies WHERE status='open') emergencies")->fetch_assoc();
$pending=$db->query("SELECT a.*,u.name student_name,u.matric_number,u.department FROM appointments a JOIN users u ON u.id=a.student_id WHERE a.status='pending' ORDER BY a.created_at ASC")->fetch_all(MYSQLI_ASSOC);
$allAppts=$db->query("SELECT a.*,u.name student_name,u.matric_number FROM appointments a JOIN users u ON u.id=a.student_id ORDER BY a.created_at DESC LIMIT 40")->fetch_all(MYSQLI_ASSOC);
$emergencies=$db->query("SELECT e.*,u.name student_name,u.matric_number FROM emergencies e JOIN users u ON u.id=e.student_id WHERE e.status='open' ORDER BY e.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$students=$db->query("SELECT u.*,COUNT(a.id) appt_count FROM users u LEFT JOIN appointments a ON a.student_id=u.id WHERE u.role='student' GROUP BY u.id ORDER BY u.name")->fetch_all(MYSQLI_ASSOC);

$pageTitle='Nurse Dashboard – AUC Clinic'; $activeNav='Overview';
ob_start();
?>
<button class="nav-item active" onclick="show('overview',this)"><?=icon('grid',16,'currentColor')?><span class="nav-label">Overview</span></button>
<button class="nav-item" onclick="show('lookup',this)"><?=icon('search',16,'currentColor')?><span class="nav-label">Patient Lookup</span></button>
<button class="nav-item" onclick="show('appointments',this)"><?=icon('calendar',16,'currentColor')?><span class="nav-label">Appointments</span><?php if(count($pending)>0):?><span class="nav-badge"><?=count($pending)?></span><?php endif;?></button>
<button class="nav-item" onclick="show('create',this)"><?=icon('plus-circle',16,'currentColor')?><span class="nav-label">New Appointment</span></button>
<button class="nav-item" onclick="show('emergencies',this)"><?=icon('triangle-alert',16,'currentColor')?><span class="nav-label">Emergency Alerts</span><?php if((int)$stats['emergencies']>0):?><span class="nav-badge"><?=(int)$stats['emergencies']?></span><?php endif;?></button>
<button class="nav-item" onclick="show('students',this)"><?=icon('users',16,'currentColor')?><span class="nav-label">All Patients</span></button>
<?php $sidebarNav=ob_get_clean(); include 'includes/dashboard_header.php'; ?>

<!-- OVERVIEW -->
<div id="sec-overview" class="sec">
<div style="margin-bottom:22px">
    <h2 style="font-family:'Playfair Display',serif;font-size:1.55rem;color:var(--navy)">Good <?=date('H')<12?'morning':(date('H')<17?'afternoon':'evening')?>, <?=htmlspecialchars(explode(' ',$_SESSION['name'])[0])?></h2>
    <p style="color:var(--muted);margin-top:4px;font-size:0.9rem">Front Desk & Clinical Queue Management</p>
</div>
<div class="stats-grid">
    <?php foreach([
        ['inbox',   '#fff0f2','#e53e3e',(int)$stats['pending'],  'Pending Queue',      'Awaiting review'],
        ['check',   '#f0fff8','#38a169',(int)$stats['approved'],  'Approved Today',     'Confirmed appointments'],
        ['calendar','#f0f4ff','#4299e1',(int)$stats['today'],     'Total Today',        'All requests today'],
        ['triangle-alert','#fff5f5','#c53030',(int)$stats['emergencies'],'Open Emergencies','Require response'],
    ] as $sc):?>
    <div class="stat-card" <?=$sc[3]>0&&$sc[0]==='triangle-alert'?'style="border-color:#fed7d7"':''?>>
        <div class="stat-icon-wrap" style="background:<?=$sc[1]?>"><?=icon($sc[0],20,$sc[2])?></div>
        <div class="stat-value" <?=$sc[0]==='triangle-alert'&&$sc[3]>0?'style="color:var(--danger)"':''?>><?=$sc[3]?></div>
        <div class="stat-label"><?=$sc[4]?></div>
        <div class="stat-sub"><?=$sc[5]?></div>
    </div>
    <?php endforeach;?>
</div>
<?php if(!empty($pending)):?>
<div class="card">
    <div class="card-header"><h3>Pending Approvals</h3><span class="badge badge-pending"><span class="badge-dot"></span><?=count($pending)?> waiting</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Student</th><th>Matric</th><th>Type</th><th>Reason</th><th>Time</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($pending as $a):?>
        <tr>
            <td><strong><?=htmlspecialchars($a['student_name'])?></strong><br><small style="color:var(--muted)"><?=htmlspecialchars($a['department']??'')?></small></td>
            <td><?=htmlspecialchars($a['matric_number'])?></td>
            <td><?=htmlspecialchars($a['appointment_type'])?></td>
            <td style="max-width:160px;font-size:.82rem;color:var(--muted)"><?=htmlspecialchars(substr($a['reason']??'',0,55))?></td>
            <td style="font-size:.8rem;white-space:nowrap"><?=date('g:ia',strtotime($a['created_at']))?></td>
            <td><div style="display:flex;gap:6px">
                <button class="btn btn-primary btn-sm" onclick="openApprove(<?=$a['id']?>)"><?=icon('check',13,'white')?> Approve</button>
                <button class="btn btn-ghost btn-sm" onclick="openReject(<?=$a['id']?>)">Reject</button>
            </div></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table></div>
</div>
<?php else:?>
<div class="card"><div class="empty-state"><div class="empty-icon"><?=icon('check-circle',22,'var(--muted)')?></div><p>No pending appointments.</p><small>All clear for now.</small></div></div>
<?php endif;?>
</div>

<!-- STUDENT LOOKUP -->
<div id="sec-lookup" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Patient Lookup & Records</h2></div>
<div class="card" style="max-width:680px">
    <div class="card-body">
        <div class="form-group">
            <label>Search Patient by Name or Matric Number</label>
            <input type="text" id="student-q" placeholder="e.g. Anthony or 23/0235" oninput="searchStudents()">
        </div>
        <div id="student-results" style="margin-top:14px"></div>
    </div>
</div>
</div>

<!-- APPOINTMENTS -->
<div id="sec-appointments" class="sec" style="display:none">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">All Appointments</h2>
    <button class="btn btn-primary" onclick="show('create')"><?=icon('plus',14,'white')?> Create</button>
</div>
<div style="display:flex;gap:6px;margin-bottom:14px;flex-wrap:wrap">
    <?php foreach(['all'=>'All','pending'=>'Pending','approved'=>'Approved','completed'=>'Completed','rejected'=>'Rejected'] as $k=>$v):?>
    <button class="filter-btn <?=$k==='all'?'active':''?>" onclick="filterA('<?=$k?>',this)"><?=$v?></button>
    <?php endforeach;?>
</div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Ref</th><th>Student</th><th>Type</th><th>Date</th><th>Status</th><th>Action</th></tr></thead>
    <tbody>
    <?php foreach($allAppts as $a):?>
    <tr class="ar" data-status="<?=$a['status']?>">
        <td><strong><?=htmlspecialchars($a['appointment_number'])?></strong></td>
        <td><?=htmlspecialchars($a['student_name'])?><br><small style="color:var(--muted)"><?=htmlspecialchars($a['matric_number'])?></small></td>
        <td><?=htmlspecialchars($a['appointment_type'])?></td>
        <td style="font-size:.82rem;white-space:nowrap"><?=date('d M, g:ia',strtotime($a['created_at']))?></td>
        <td><span class="badge badge-<?=$a['status']?>"><span class="badge-dot"></span><?=ucfirst(str_replace('_',' ',$a['status']))?></span></td>
        <td><?php if($a['status']==='pending'):?>
            <button class="btn btn-primary btn-xs" onclick="openApprove(<?=$a['id']?>)">Approve</button>
            <?php else:?><span style="color:var(--muted);font-size:.8rem">—</span><?php endif;?></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table></div></div>
</div>

<!-- CREATE APPOINTMENT -->
<div id="sec-create" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Create Appointment</h2></div>
<div class="card" style="max-width:560px">
    <div class="card-header"><h3>Appointment Details</h3></div>
    <div class="card-body">
        <div id="create-msg"></div>
        <div class="form-group"><label>Student Matric Number *</label><input type="text" id="ca-matric" placeholder="e.g. 23/0235"></div>
        <div class="form-row">
            <div class="form-group"><label>Type</label><select id="ca-type"><option>General Consultation</option><option>Dental</option><option>Eye Check</option><option>Mental Health</option><option>Follow-up</option><option>Lab Test</option></select></div>
            <div class="form-group"><label>Priority</label><select id="ca-priority"><option value="normal">Normal</option><option value="urgent">Urgent</option><option value="emergency">Emergency</option></select></div>
        </div>
        <div class="form-group"><label>Reason / Complaint *</label><textarea id="ca-reason" rows="4" placeholder="Describe complaint…"></textarea></div>
        <button class="btn btn-primary" onclick="createAppt()" style="width:100%;justify-content:center;padding:12px"><?=icon('check',14,'white')?> Create & Approve</button>
    </div>
</div>
</div>

<!-- EMERGENCIES -->
<div id="sec-emergencies" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--danger)">Emergency Alerts</h2></div>
<div class="card" style="border-top:3px solid var(--danger)">
    <div class="card-header"><h3 style="color:var(--danger)">Open Emergencies</h3><span class="badge badge-open"><span class="badge-dot"></span><?=count($emergencies)?> open</span></div>
    <?php if(!empty($emergencies)):?>
    <div class="table-wrap"><table>
        <thead><tr><th>Student</th><th>Description</th><th>Location</th><th>Time</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach($emergencies as $e):?>
        <tr>
            <td><strong><?=htmlspecialchars($e['student_name'])?></strong><br><small style="color:var(--muted)"><?=htmlspecialchars($e['matric_number'])?></small></td>
            <td style="max-width:200px"><?=htmlspecialchars($e['description'])?></td>
            <td><?=htmlspecialchars($e['location']??'—')?></td>
            <td style="font-size:.8rem;white-space:nowrap"><?=date('d M, g:ia',strtotime($e['created_at']))?></td>
            <td><button class="btn btn-danger btn-sm" onclick="openEmrg(<?=$e['id']?>)"><?=icon('check',13,'white')?> Respond</button></td>
        </tr>
        <?php endforeach;?>
        </tbody>
    </table></div>
    <?php else:?>
    <div class="empty-state"><div class="empty-icon"><?=icon('check-circle',22,'var(--muted)')?></div><p>No open emergencies.</p><small>All clear.</small></div>
    <?php endif;?>
</div>
</div>

<!-- ALL STUDENTS -->
<div id="sec-students" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">All Patients</h2><p style="color:var(--muted);font-size:.85rem"><?=count($students)?> registered patients</p></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Matric</th><th>Department</th><th>Gender</th><th>Appointments</th></tr></thead>
    <tbody>
    <?php foreach($students as $s):?>
    <tr>
        <td><strong><?=htmlspecialchars($s['name'])?></strong></td>
        <td><?=htmlspecialchars($s['matric_number']??'—')?></td>
        <td><?=htmlspecialchars($s['department']??'—')?></td>
        <td><?=htmlspecialchars($s['gender']??'—')?></td>
        <td style="text-align:center"><?=(int)$s['appt_count']?></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table></div></div>
</div>

<!-- MODALS -->
<div class="modal-overlay" id="approveModal">
    <div class="modal" style="max-width:440px">
        <div class="modal-header"><h3>Approve Appointment</h3><button class="modal-close" onclick="closeModal('approveModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body"><input type="hidden" id="approve-id">
            <div class="form-group"><label>Notes for Student (optional)</label><textarea id="approve-notes" rows="3" placeholder="Any instructions or notes…"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('approveModal')">Cancel</button><button class="btn btn-primary" onclick="submitApprove()"><?=icon('check',14,'white')?> Approve</button></div>
    </div>
</div>
<div class="modal-overlay" id="rejectModal">
    <div class="modal" style="max-width:440px">
        <div class="modal-header"><h3>Reject Appointment</h3><button class="modal-close" onclick="closeModal('rejectModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body"><input type="hidden" id="reject-id">
            <div class="form-group"><label>Reason for Rejection *</label><textarea id="reject-notes" rows="3" placeholder="Why is this being rejected?"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('rejectModal')">Cancel</button><button class="btn btn-danger" onclick="submitReject()">Reject</button></div>
    </div>
</div>
<div class="modal-overlay" id="emrgModal">
    <div class="modal" style="max-width:440px">
        <div class="modal-header"><h3>Respond to Emergency</h3><button class="modal-close" onclick="closeModal('emrgModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body"><input type="hidden" id="emrg-id">
            <div class="form-group"><label>Response / Action Taken</label><textarea id="emrg-notes" rows="3" placeholder="What action is being taken?"></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('emrgModal')">Cancel</button><button class="btn btn-danger" onclick="submitEmrg()">Mark Responded</button></div>
    </div>
</div>

<!-- Student Record Modal -->
<div class="modal-overlay" id="studentModal">
    <div class="modal" style="max-width:750px;max-height:90vh;overflow-y:auto">
        <div class="modal-header"><h3>Patient Record & Clinical Assessment</h3><button class="modal-close" onclick="closeModal('studentModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body">
            <div id="studentBody"><div style="padding:30px;text-align:center;color:var(--muted)">Loading…</div></div>
            <div style="border-top:1px solid var(--border);margin-top:16px;padding-top:16px;display:none" id="vitals-section">
                <div style="margin-bottom:16px">
                    <div style="font-size:.75rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:12px">Vital Signs Assessment</div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                        <div class="form-group">
                            <label>Temperature (°C)</label>
                            <input type="number" id="vital-temp" placeholder="e.g. 36.5" step="0.1" min="30" max="45">
                        </div>
                        <div class="form-group">
                            <label>Weight (kg)</label>
                            <input type="number" id="vital-weight" placeholder="e.g. 70" step="0.1" min="10" max="300">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Clinical Observations & Notes</label>
                        <textarea id="vital-notes" rows="2" placeholder="Document any observations or relevant clinical information…"></textarea>
                    </div>
                    <div id="vital-msg"></div>
                </div>
            </div>
        </div>
        <div class="modal-footer" style="justify-content:space-between">
            <button class="btn btn-ghost" onclick="closeModal('studentModal')">Close Record</button>
            <button class="btn btn-primary" id="send-to-doctor-btn" onclick="sendToDoctor()" style="display:none"><?=icon('stethoscope',14,'white')?> Send to Doctor</button>
        </div>
    </div>
</div>

<link rel="stylesheet" href="css/nurse-dashboard.css">
<script src="js/nurse-dashboard.js"></script>
<?php include 'includes/dashboard_footer.php'; ?>
