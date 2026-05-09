<?php
require_once 'includes/config.php';
require_once 'includes/icons.php';
requireLogin('admin');
$db=getDB(); $uid=$_SESSION['user_id'];

if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['ajax'])){
    if($_POST['ajax']==='create_staff'){
        $name=trim($_POST['name']??'');$email=trim($_POST['email']??'');
        $role=$_POST['role']??'';$pass=$_POST['password']??'';
        $dept=trim($_POST['department']??'');$phone=trim($_POST['phone']??'');
        if(!$name||!$email||!in_array($role,['nurse','doctor','pharmacist','admin'])||strlen($pass)<6)
            jsonResponse(['success'=>false,'message'=>'Fill all required fields. Password min 6 chars.']);
        $hashed=password_hash($pass,PASSWORD_BCRYPT);
        $stmt=$db->prepare("INSERT INTO users(name,email,password,role,department,phone)VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("ssssss",$name,$email,$hashed,$role,$dept,$phone);
        if($stmt->execute())jsonResponse(['success'=>true,'message'=>"Account for $name created."]);
        jsonResponse(['success'=>false,'message'=>'Email may already exist.']);
    }
    if($_POST['ajax']==='delete_user'){
        $tid=(int)$_POST['user_id'];
        if($tid===$uid)jsonResponse(['success'=>false,'message'=>'Cannot delete your own account.']);
        $db->query("DELETE FROM users WHERE id=$tid");
        jsonResponse(['success'=>true]);
    }
    if($_POST['ajax']==='update_user'){
        $tid=(int)$_POST['user_id'];$name=trim($_POST['name']??'');
        $role=$_POST['role']??'';$dept=trim($_POST['department']??'');$phone=trim($_POST['phone']??'');
        if(!$name||!$role)jsonResponse(['success'=>false,'message'=>'Name and role required.']);
        $stmt=$db->prepare("UPDATE users SET name=?,role=?,department=?,phone=? WHERE id=?");
        $stmt->bind_param("ssssi",$name,$role,$dept,$phone,$tid);$stmt->execute();
        jsonResponse(['success'=>true,'message'=>'User updated.']);
    }
    if($_POST['ajax']==='update_student'){
        $sid=(int)$_POST['student_id'];$email=trim($_POST['email']??'');
        $phone=trim($_POST['phone']??'');$blood=trim($_POST['blood_group']??'');
        $geno=trim($_POST['genotype']??'');
        if(!$email)jsonResponse(['success'=>false,'message'=>'Email required.']);
        $stmt=$db->prepare("UPDATE users SET email=?,phone=?,blood_group=?,genotype=? WHERE id=? AND role='student'");
        $stmt->bind_param("ssssi",$email,$phone,$blood,$geno,$sid);
        if($stmt->execute())jsonResponse(['success'=>true,'message'=>'Student profile updated.']);
        else jsonResponse(['success'=>false,'message'=>'Update failed.']);
    }
    if($_POST['ajax']==='chart_data'){
        $days=[];
        for($i=6;$i>=0;$i--){
            $date=date('Y-m-d',strtotime("-$i days"));$label=date('D d',strtotime("-$i days"));
            $r=$db->query("SELECT COUNT(*) cnt FROM appointments WHERE DATE(created_at)='$date'")->fetch_assoc();
            $days[]=['date'=>$label,'count'=>(int)$r['cnt']];
        }
        $statusQ=$db->query("SELECT status,COUNT(*) cnt FROM appointments GROUP BY status");
        $statuses=$statusQ->fetch_all(MYSQLI_ASSOC);
        jsonResponse(['success'=>true,'days'=>$days,'statuses'=>$statuses]);
    }
}

$stats=$db->query("SELECT
    (SELECT COUNT(*) FROM users WHERE role='student') students,
    (SELECT COUNT(*) FROM users WHERE role!='student') staff,
    (SELECT COUNT(*) FROM appointments) appointments,
    (SELECT COUNT(*) FROM appointments WHERE DATE(created_at)=CURDATE()) today,
    (SELECT COUNT(*) FROM appointments WHERE status='pending') pending,
    (SELECT COUNT(*) FROM appointments WHERE status='completed') completed,
    (SELECT COUNT(*) FROM prescriptions WHERE status='dispensed') dispensed,
    (SELECT COUNT(*) FROM emergencies WHERE status='open') emergencies")->fetch_assoc();

$allUsers=$db->query("SELECT u.*,COUNT(a.id) appt_count FROM users u LEFT JOIN appointments a ON a.student_id=u.id GROUP BY u.id ORDER BY u.role,u.name")->fetch_all(MYSQLI_ASSOC);
$students=$db->query("SELECT u.*,COUNT(a.id) appt_count FROM users u LEFT JOIN appointments a ON a.student_id=u.id WHERE u.role='student' GROUP BY u.id ORDER BY u.name")->fetch_all(MYSQLI_ASSOC);
$recentAppts=$db->query("SELECT a.*,u.name student_name,u.matric_number,n.name nurse_name FROM appointments a JOIN users u ON u.id=a.student_id LEFT JOIN users n ON n.id=a.nurse_id ORDER BY a.created_at DESC LIMIT 30")->fetch_all(MYSQLI_ASSOC);
$recentConsults=$db->query("SELECT c.created_at,c.diagnosis,u.name doctor_name,s.name student_name FROM consultations c JOIN users u ON u.id=c.doctor_id JOIN appointments a ON a.id=c.appointment_id JOIN users s ON s.id=a.student_id ORDER BY c.created_at DESC LIMIT 8")->fetch_all(MYSQLI_ASSOC);

$pageTitle='Admin Dashboard – AUC Clinic'; $activeNav='Overview';
ob_start();
?>
<button class="nav-item active" onclick="show('overview',this)"><?=icon('grid',16,'currentColor')?><span class="nav-label">Overview</span></button>
<button class="nav-item" onclick="show('analytics',this)"><?=icon('bar-chart',16,'currentColor')?><span class="nav-label">Analytics</span></button>
<button class="nav-item" onclick="show('students',this)"><?=icon('users',16,'currentColor')?><span class="nav-label">Manage Students</span></button>
<button class="nav-item" onclick="show('users',this)"><?=icon('user-tie',16,'currentColor')?><span class="nav-label">Manage Staff</span></button>
<button class="nav-item" onclick="show('add_staff',this)"><?=icon('user-plus',16,'currentColor')?><span class="nav-label">Add Staff</span></button>
<?php $sidebarNav=ob_get_clean(); include 'includes/dashboard_header.php'; ?>

<!-- OVERVIEW -->
<div id="sec-overview" class="sec">
<div style="margin-bottom:22px">
    <h2 style="font-family:'Playfair Display',serif;font-size:1.55rem;color:var(--navy)">Admin Overview</h2>
    <p style="color:var(--muted);margin-top:4px;font-size:.9rem">System-wide statistics for Adeleke University Clinic</p>
</div>
<div class="stats-grid" style="grid-template-columns:repeat(auto-fill,minmax(175px,1fr))">
    <?php foreach([
        ['users',   '#f0f4ff','#4299e1',(int)$stats['students'],  'Students',          'Registered'],
        ['user',    '#f0fff8','#38a169',(int)$stats['staff'],      'Staff',             'Clinic personnel'],
        ['calendar','#fffbf0','#d69e2e',(int)$stats['today'],      'Today',             'Appointments today'],
        ['clock',   '#fff0f2','#e53e3e',(int)$stats['pending'],    'Pending',           'Awaiting nurse'],
        ['check',   '#f0fff8','#38a169',(int)$stats['completed'],  'Completed',         'Consultations done'],
        ['pill',    '#faf5ff','#9f7aea',(int)$stats['dispensed'],  'Dispensed',         'Medications given'],
        ['activity','#fff0f2','#e53e3e',(int)$stats['emergencies'],'Emergencies',       'Open / unresolved'],
        ['clipboard','#f0f4ff','#4299e1',(int)$stats['appointments'],'Total Appts',     'All time'],
    ] as $sc):?>
    <div class="stat-card" <?=$sc[0]==='activity'&&$sc[3]>0?'style="border-color:#fed7d7"':''?>>
        <div class="stat-icon-wrap" style="background:<?=$sc[1]?>"><?=icon($sc[0],20,$sc[2])?></div>
        <div class="stat-value" <?=$sc[0]==='activity'&&$sc[3]>0?'style="color:var(--danger)"':''?>><?=$sc[3]?></div>
        <div class="stat-label"><?=$sc[4]?></div>
        <div class="stat-sub"><?=$sc[5]?></div>
    </div>
    <?php endforeach;?>
</div>

<div style="display:grid;grid-template-columns:1fr 310px;gap:20px" class="overview-grid">
    <div class="card">
        <div class="card-header"><h3>Recent Appointments</h3><button class="btn btn-ghost btn-sm" onclick="show('appointments')">View All</button></div>
        <div class="table-wrap"><table>
            <thead><tr><th>Student</th><th>Type</th><th>Date</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach(array_slice($recentAppts,0,8) as $a):?>
            <tr>
                <td><strong><?=htmlspecialchars($a['student_name'])?></strong><br><small style="color:var(--muted)"><?=htmlspecialchars($a['matric_number'])?></small></td>
                <td style="font-size:.85rem"><?=htmlspecialchars($a['appointment_type'])?></td>
                <td style="font-size:.82rem;white-space:nowrap"><?=date('d M Y',strtotime($a['created_at']))?></td>
                <td><span class="badge badge-<?=$a['status']?>"><span class="badge-dot"></span><?=ucfirst(str_replace('_',' ',$a['status']))?></span></td>
            </tr>
            <?php endforeach;?>
            </tbody>
        </table></div>
    </div>
    <div style="display:flex;flex-direction:column;gap:14px">
        <div class="card">
            <div class="card-body" style="padding:14px 16px">
                <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:10px">Quick Actions</div>
                <div style="display:flex;flex-direction:column;gap:7px">
                    <button class="btn btn-primary" style="width:100%;justify-content:center" onclick="show('add_staff')"><?=icon('user-plus',14,'white')?> Add Staff Account</button>
                    <button class="btn btn-outline" style="width:100%;justify-content:center" onclick="show('students')"><?=icon('users',14,'currentColor')?> Manage Students</button>
                    <button class="btn btn-ghost" style="width:100%;justify-content:center" onclick="show('analytics')"><?=icon('bar-chart',14,'currentColor')?> View Analytics</button>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header" style="padding:12px 16px"><h3 style="font-size:.9rem">Recent Consultations</h3></div>
            <?php if(!empty($recentConsults)):?>
            <?php foreach($recentConsults as $c):?>
            <div style="padding:10px 16px;border-bottom:1px solid var(--border)">
                <div style="font-size:.82rem;font-weight:600;color:var(--navy)"><?=htmlspecialchars($c['student_name'])?></div>
                <div style="font-size:.77rem;color:var(--muted)"><?=htmlspecialchars(substr($c['diagnosis']??'',0,45))?>…</div>
                <div style="font-size:.7rem;color:var(--muted);margin-top:2px">Dr. <?=htmlspecialchars($c['doctor_name'])?> · <?=date('d M, g:ia',strtotime($c['created_at']))?></div>
            </div>
            <?php endforeach;?>
            <?php else:?><div class="empty-state" style="padding:20px"><p>No consultations yet.</p></div><?php endif;?>
        </div>
    </div>
</div>
</div>

<!-- ANALYTICS -->
<div id="sec-analytics" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Analytics</h2></div>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px" class="chart-grid">
    <div class="card"><div class="card-header"><h3>Appointments – Last 7 Days</h3></div><div class="card-body"><canvas id="chartDays" height="200"></canvas></div></div>
    <div class="card"><div class="card-header"><h3>Status Breakdown</h3></div><div class="card-body" style="display:flex;align-items:center;justify-content:center"><canvas id="chartStatus" height="200" style="max-width:240px"></canvas></div></div>
</div>
<div class="card">
    <div class="card-header"><h3>System Summary</h3></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Metric</th><th>Count</th><th>Notes</th></tr></thead>
        <tbody>
        <?php foreach([
            ['Students Registered',$stats['students'],'All enrolled students'],
            ['Staff Accounts',$stats['staff'],'Nurses, Doctors, Pharmacists, Admins'],
            ['Total Appointments',$stats['appointments'],'All time'],
            ['Appointments Today',$stats['today'],date('d M Y')],
            ['Pending Approval',$stats['pending'],'Awaiting nurse'],
            ['Completed Consultations',$stats['completed'],'Doctor seen patient'],
            ['Medications Dispensed',$stats['dispensed'],'By pharmacist'],
            ['Open Emergencies',$stats['emergencies'],'Require attention'],
        ] as $r):?>
        <tr><td><strong><?=$r[0]?></strong></td><td style="font-weight:700;font-size:1rem;color:var(--navy)"><?=(int)$r[1]?></td><td style="color:var(--muted);font-size:.82rem"><?=$r[2]?></td></tr>
        <?php endforeach;?>
    </table></div>
</div>
</div>

<!-- MANAGE STUDENTS -->
<div id="sec-students" class="sec" style="display:none">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Manage Students</h2><p style="color:var(--muted);font-size:.85rem"><?=count($students)?> registered students</p></div>
</div>
<div id="students-msg"></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Matric / Email</th><th>Department</th><th>Blood Group</th><th>Genotype</th><th>Appointments</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($students as $s):?>
    <tr>
        <td><div style="display:flex;align-items:center;gap:10px">
            <div style="width:30px;height:30px;border-radius:50%;background:var(--accent);color:white;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;flex-shrink:0"><?=strtoupper(substr($s['name'],0,1))?></div>
            <strong><?=htmlspecialchars($s['name'])?></strong>
        </div></td>
        <td style="font-size:.82rem"><div><?=htmlspecialchars($s['matric_number']??'—')?></div><div style="color:var(--muted)"><?=htmlspecialchars($s['email']??'—')?></div></td>
        <td style="font-size:.82rem"><?=htmlspecialchars($s['department']??'—')?></td>
        <td style="font-size:.82rem"><strong><?=htmlspecialchars($s['blood_group']??'—')?></strong></td>
        <td style="font-size:.82rem;"><?=htmlspecialchars($s['genotype']??'—')?></td>
        <td style="text-align:center"><span class="badge badge-primary"><?=(int)$s['appt_count']?></span></td>
        <td><button class="btn btn-ghost btn-xs" onclick='editStudent(<?=htmlspecialchars(json_encode($s))?>)'><?=icon('edit',12,'currentColor')?> Edit</button></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table></div></div>
</div>

<!-- MANAGE USERS -->
<div id="sec-users" class="sec" style="display:none">
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
    <div><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Manage Staff</h2><p style="color:var(--muted);font-size:.85rem"><?=count(array_filter($allUsers, fn($u)=>$u['role']!=='student'))?> total staff</p></div>
    <button class="btn btn-primary" onclick="show('add_staff')"><?=icon('plus',14,'white')?> Add Staff</button>
</div>
<div id="users-msg"></div>
<div class="card"><div class="table-wrap"><table>
    <thead><tr><th>Name</th><th>Email / Matric</th><th>Role</th><th>Department</th><th>Joined</th><th>Actions</th></tr></thead>
    <tbody>
    <?php foreach($allUsers as $u): if($u['role']==='student')continue;?>
    <tr class="user-row" data-role="<?=$u['role']?>" data-id="<?=$u['id']?>">
        <td><div style="display:flex;align-items:center;gap:10px">
            <div style="width:30px;height:30px;border-radius:50%;background:var(--accent);color:white;display:flex;align-items:center;justify-content:center;font-size:.72rem;font-weight:700;flex-shrink:0"><?=strtoupper(substr($u['name'],0,1))?></div>
            <strong><?=htmlspecialchars($u['name'])?></strong>
        </div></td>
        <td style="font-size:.82rem"><?=htmlspecialchars($u['email']??$u['matric_number']??'—')?></td>
        <td><span class="badge badge-<?=$u['role']?>"><span class="badge-dot"></span><?=ucfirst($u['role'])?></span></td>
        <td style="font-size:.82rem"><?=htmlspecialchars($u['department']??'—')?></td>
        <td style="font-size:.8rem;white-space:nowrap"><?=date('d M Y',strtotime($u['created_at']))?></td>
        <td><div style="display:flex;gap:6px">
            <button class="btn btn-ghost btn-xs" onclick='editUser(<?=htmlspecialchars(json_encode($u))?>)'><?=icon('settings',12,'currentColor')?> Edit</button>
            <?php if($u['id']!==(int)$uid):?><button class="btn btn-xs" style="background:#fff5f5;color:#c53030;border:1px solid #fed7d7" onclick="deleteUser(<?=$u['id']?>,'<?=htmlspecialchars(addslashes($u['name']))?>','<?=$u['role']?>')"><?=icon('x',11,'currentColor')?></button><?php endif;?>
        </div></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table></div></div>
</div>

<!-- ADD STAFF -->
<div id="sec-add_staff" class="sec" style="display:none">
<div style="margin-bottom:20px"><h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Add Staff Account</h2></div>
<div style="display:grid;grid-template-columns:1fr 260px;gap:20px;align-items:start" class="staff-grid">
    <div class="card">
        <div class="card-header"><h3>Staff Details</h3></div>
        <div class="card-body">
            <div id="staff-msg"></div>
            <div class="form-row">
                <div class="form-group"><label>Full Name *</label><input type="text" id="s-name" placeholder="e.g. Dr. Bello Ahmed"></div>
                <div class="form-group"><label>Role *</label><select id="s-role"><option value="nurse">Nurse</option><option value="doctor">Doctor</option><option value="pharmacist">Pharmacist</option><option value="admin">Admin</option></select></div>
            </div>
            <div class="form-group"><label>Email Address *</label><input type="email" id="s-email" placeholder="staff@auc.edu.ng"></div>
            <div class="form-row">
                <div class="form-group"><label>Department</label><input type="text" id="s-dept" placeholder="e.g. Clinic"></div>
                <div class="form-group"><label>Phone</label><input type="text" id="s-phone" placeholder="e.g. 08012345678"></div>
            </div>
            <div class="form-group"><label>Password * (min. 6 characters)</label><input type="password" id="s-pass" placeholder="Secure password"></div>
            <button class="btn btn-primary" onclick="createStaff()" style="width:100%;justify-content:center;padding:12px"><?=icon('user-plus',14,'white')?> Create Staff Account</button>
        </div>
    </div>
    <div class="card">
        <div class="card-body" style="padding:16px">
            <div style="font-size:.72rem;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--muted);margin-bottom:12px">Role Permissions</div>
            <?php foreach([['Nurse','Approve appointments, manage queue, handle emergencies.'],['Doctor','Conduct consultations, diagnose, prescribe medications.'],['Pharmacist','View prescriptions, dispense medications.'],['Admin','Full system access. Manage all users and records.']] as $r):?>
            <div style="margin-bottom:11px;padding-bottom:11px;border-bottom:1px solid var(--border)">
                <div style="font-size:.84rem;font-weight:600;color:var(--navy);margin-bottom:2px"><?=$r[0]?></div>
                <div style="font-size:.77rem;color:var(--muted);line-height:1.5"><?=$r[1]?></div>
            </div>
            <?php endforeach;?>
        </div>
    </div>
</div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal-overlay" id="editModal">
    <div class="modal" style="max-width:460px">
        <div class="modal-header"><h3>Edit User</h3><button class="modal-close" onclick="closeModal('editModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body">
            <input type="hidden" id="edit-id">
            <div class="form-group"><label>Full Name *</label><input type="text" id="edit-name"></div>
            <div class="form-row">
                <div class="form-group"><label>Role *</label><select id="edit-role"><?php foreach(['nurse','doctor','pharmacist','admin'] as $r):?><option value="<?=$r?>"><?=ucfirst($r)?></option><?php endforeach;?></select></div>
                <div class="form-group"><label>Department</label><input type="text" id="edit-dept"></div>
            </div>
            <div class="form-group"><label>Phone</label><input type="text" id="edit-phone"></div>
            <div id="edit-msg"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('editModal')">Cancel</button><button class="btn btn-primary" onclick="submitEdit()"><?=icon('check',14,'white')?> Save Changes</button></div>
    </div>
</div>

<!-- EDIT STUDENT MODAL -->
<div class="modal-overlay" id="editStudentModal">
    <div class="modal" style="max-width:460px">
        <div class="modal-header"><h3>Edit Student Profile</h3><button class="modal-close" onclick="closeModal('editStudentModal')"><?=icon('x',14,'currentColor')?></button></div>
        <div class="modal-body">
            <input type="hidden" id="estud-id">
            <div class="form-group">
                <label>Full Name</label>
                <input type="text" id="estud-name" disabled style="background:var(--cream);cursor:not-allowed">
                <small style="color:var(--muted);font-size:0.75rem;margin-top:4px;display:block">Cannot be changed. Contact clinic administration for name changes.</small>
            </div>
            <div class="form-row">
                <div class="form-group"><label>Email Address *</label><input type="email" id="estud-email"></div>
                <div class="form-group"><label>Phone Number</label><input type="tel" id="estud-phone"></div>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label>Blood Group</label>
                    <select id="estud-blood">
                        <option value="">— Select —</option>
                        <?php foreach(['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $bg):?>
                        <option value="<?=$bg?>"><?=$bg?></option>
                        <?php endforeach;?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Genotype</label>
                    <select id="estud-geno">
                        <option value="">— Select —</option>
                        <?php foreach(['AA','AS','AC','SS'] as $gn):?>
                        <option value="<?=$gn?>"><?=$gn?></option>
                        <?php endforeach;?>
                    </select>
                </div>
            </div>
            <div id="estud-msg"></div>
        </div>
        <div class="modal-footer"><button class="btn btn-ghost" onclick="closeModal('editStudentModal')">Cancel</button><button class="btn btn-primary" onclick="submitEditStudent()"><?=icon('check',14,'white')?> Save Changes</button></div>
    </div>
</div>

<link rel="stylesheet" href="css/admin-dashboard.css">
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script src="js/admin-dashboard.js"></script>
<?php include 'includes/dashboard_footer.php'; ?>
