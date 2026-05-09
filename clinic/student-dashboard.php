<?php
require_once 'includes/config.php';
require_once 'includes/icons.php';
requireLogin('student');

$db  = getDB();
$uid = $_SESSION['user_id'];

// ── AJAX ──────────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajax'])) {

    if ($_POST['ajax'] === 'book') {
        $type   = trim($_POST['type']   ?? 'General Consultation');
        $reason = trim($_POST['reason'] ?? '');
        $dur    = trim($_POST['duration'] ?? '');
        if (!$reason) jsonResponse(['success'=>false,'message'=>'Please describe your complaint.']);
        $full = $reason . ($dur ? " [Duration: $dur]" : '');
        $num  = generateAppNumber();
        $stmt = $db->prepare("INSERT INTO appointments (student_id,appointment_number,appointment_type,reason,status) VALUES(?,?,?,?,'pending')");
        $stmt->bind_param("isss", $uid, $num, $type, $full);
        if ($stmt->execute()) {
            $db->query("INSERT INTO notifications(user_id,title,message) SELECT id,'New Appointment','A student submitted a new appointment request.' FROM users WHERE role='nurse'");
            jsonResponse(['success'=>true,'message'=>'Appointment booked! Awaiting nurse approval.']);
        }
        jsonResponse(['success'=>false,'message'=>'Failed. Please try again.']);
    }

    if ($_POST['ajax'] === 'cancel') {
        $aid  = (int)($_POST['appt_id'] ?? 0);
        $stmt = $db->prepare("UPDATE appointments SET status='cancelled' WHERE id=? AND student_id=? AND status='pending'");
        $stmt->bind_param("ii", $aid, $uid);
        $stmt->execute();
        jsonResponse($stmt->affected_rows > 0 ? ['success'=>true] : ['success'=>false,'message'=>'Cannot cancel this appointment.']);
    }

    if ($_POST['ajax'] === 'emergency') {
        $desc = trim($_POST['description'] ?? '');
        $loc  = trim($_POST['location']    ?? '');
        $canWalk = $_POST['can_walk'] ?? 'unknown';
        $symptoms = trim($_POST['symptoms'] ?? '');
        $allergies = trim($_POST['allergies'] ?? '');
        if (!$desc) jsonResponse(['success'=>false,'message'=>'Please describe the emergency.']);
        $stmt = $db->prepare("INSERT INTO emergencies(student_id,description,location,can_walk,symptoms,allergies) VALUES(?,?,?,?,?,?)");
        $stmt->bind_param("isssss", $uid, $desc, $loc, $canWalk, $symptoms, $allergies);
        $stmt->execute();
        $eid = $db->insert_id;
        $db->query("INSERT INTO notifications(user_id,title,message,route_type,route_id) SELECT id,'EMERGENCY ALERT','A student has submitted an emergency request.','emergency',$eid FROM users WHERE role IN('nurse','doctor')");
        jsonResponse(['success'=>true,'message'=>'Emergency alert sent. Help is on the way.']);
    }

    if ($_POST['ajax'] === 'get_rx') {
        $rxId = (int)($_POST['rx_id'] ?? 0);
        $stmt = $db->prepare("SELECT p.*,c.diagnosis,c.symptoms,c.doctor_notes,u.name as doctor_name FROM prescriptions p JOIN consultations c ON c.id=p.consultation_id JOIN users u ON u.id=p.doctor_id WHERE p.id=? AND p.student_id=?");
        $stmt->bind_param("ii", $rxId, $uid);
        $stmt->execute();
        $rx = $stmt->get_result()->fetch_assoc();
        if (!$rx) jsonResponse(['success'=>false,'message'=>'Not found.']);
        $iStmt = $db->prepare("SELECT * FROM prescription_items WHERE prescription_id=?");
        $iStmt->bind_param("i", $rxId);
        $iStmt->execute();
        jsonResponse(['success'=>true,'rx'=>$rx,'items'=>$iStmt->get_result()->fetch_all(MYSQLI_ASSOC)]);
    }

    if ($_POST['ajax'] === 'update_profile') {
        $phone = trim($_POST['phone'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $blood_group = trim($_POST['blood_group'] ?? '');
        $genotype = trim($_POST['genotype'] ?? '');
        
        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            jsonResponse(['success'=>false,'message'=>'Valid email is required.']);
        }
        
        // Check if email is already used by another user
        $chkStmt = $db->prepare("SELECT id FROM users WHERE email=? AND id!=?");
        $chkStmt->bind_param("si", $email, $uid);
        $chkStmt->execute();
        if ($chkStmt->get_result()->num_rows > 0) {
            jsonResponse(['success'=>false,'message'=>'Email is already in use.']);
        }
        
        $stmt = $db->prepare("UPDATE users SET phone=?, email=?, blood_group=?, genotype=? WHERE id=?");
        $stmt->bind_param("ssssi", $phone, $email, $blood_group, $genotype, $uid);
        if ($stmt->execute()) {
            $_SESSION['email'] = $email;
            jsonResponse(['success'=>true,'message'=>'Profile updated successfully.']);
        }
        jsonResponse(['success'=>false,'message'=>'Update failed. Please try again.']);
    }
}

// ── Data ──────────────────────────────────────────────────────────────────────
$stats = $db->query("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='approved') approved, SUM(status='completed') completed FROM appointments WHERE student_id=$uid")->fetch_assoc();

$appts = $db->query("SELECT a.*,u.name nurse_name FROM appointments a LEFT JOIN users u ON u.id=a.nurse_id WHERE a.student_id=$uid ORDER BY a.created_at DESC")->fetch_all(MYSQLI_ASSOC);

$latestApproved = null;
foreach ($appts as $a) { if ($a['status']==='approved'){$latestApproved=$a;break;} }

$rxQ = $db->query("SELECT p.*,c.diagnosis,u.name doctor_name FROM prescriptions p JOIN consultations c ON c.id=p.consultation_id JOIN users u ON u.id=p.doctor_id WHERE p.student_id=$uid ORDER BY p.created_at DESC");
$prescriptions = $rxQ->fetch_all(MYSQLI_ASSOC);

$profStmt = $db->prepare("SELECT * FROM users WHERE id=?");
$profStmt->bind_param("i",$uid);
$profStmt->execute();
$profile = $profStmt->get_result()->fetch_assoc();

$emrgStmt = $db->prepare("SELECT * FROM emergencies WHERE student_id=? ORDER BY created_at DESC LIMIT 5");
$emrgStmt->bind_param("i",$uid);
$emrgStmt->execute();
$myEmrg = $emrgStmt->get_result()->fetch_all(MYSQLI_ASSOC);

// ── Layout ────────────────────────────────────────────────────────────────────
$pageTitle = 'Student Dashboard – AUC Clinic';
$activeNav = 'Overview';
$pendCount = (int)($stats['pending'] ?? 0);

ob_start();
?>
<button class="nav-item active" onclick="show('overview',this)">
    <?= icon('grid',16,'currentColor') ?><span class="nav-label">Overview</span>
</button>
<button class="nav-item" onclick="show('book',this)">
    <?= icon('plus-circle',16,'currentColor') ?><span class="nav-label">Book Appointment</span>
</button>
<button class="nav-item" onclick="show('appointments',this)">
    <?= icon('calendar',16,'currentColor') ?><span class="nav-label">My Appointments</span>
    <?php if($pendCount>0):?><span class="nav-badge"><?=$pendCount?></span><?php endif;?>
</button>
<button class="nav-item" onclick="show('emergency',this)">
    <?= icon('triangle-alert',16,'currentColor') ?><span class="nav-label">Emergency Request</span>
</button>
<button class="nav-item" onclick="show('profile',this)">
    <?= icon('user',16,'currentColor') ?><span class="nav-label">My Profile</span>
</button>
<?php
$sidebarNav = ob_get_clean();
include 'includes/dashboard_header.php';
?>

<!-- ══ OVERVIEW ══════════════════════════════════════════════════════════════ -->
<div id="sec-overview" class="sec">

    <div style="margin-bottom:22px">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.55rem;color:var(--navy)">
            Good <?= date('H')<12?'morning':(date('H')<17?'afternoon':'evening') ?>, <?= htmlspecialchars(explode(' ',$_SESSION['name'])[0]) ?>
        </h2>
        <p style="color:var(--muted);margin-top:4px;font-size:0.9rem">Here's a summary of your clinic activity at Adeleke University</p>
    </div>

    <?php if($latestApproved):?>
    <div class="alert-banner navy" style="cursor:pointer;margin-bottom:22px" onclick="show('appointments')">
        <div style="flex:1">
            <div style="font-weight:700;font-size:1.05rem">You have an approved appointment</div>
            <div style="font-size:0.875rem;opacity:0.8;margin-top:3px"><?= htmlspecialchars($latestApproved['appointment_type']) ?></div>
            <span style="display:inline-flex;align-items:center;gap:6px;margin-top:10px;background:rgba(56,161,105,0.25);color:#9ae6b4;font-size:0.68rem;font-weight:700;padding:4px 13px;border-radius:20px;text-transform:uppercase;letter-spacing:0.06em">
                <span style="width:6px;height:6px;border-radius:50%;background:#9ae6b4;display:inline-block"></span> CONFIRMED
            </span>
        </div>
        <?= icon('chevron-right',20,'rgba(255,255,255,0.4)') ?>
    </div>
    <?php endif;?>

    <div class="stats-grid">
        <?php
        $statCards = [
            ['icon'=>'calendar','bg'=>'#fff0f2','ic'=>'#e53e3e','val'=>(int)$stats['total'],  'label'=>'Total Appointments','sub'=>'All records'],
            ['icon'=>'clock',   'bg'=>'#fffbf0','ic'=>'#d69e2e','val'=>(int)$stats['pending'], 'label'=>'Pending',           'sub'=>'Awaiting nurse approval'],
            ['icon'=>'check',   'bg'=>'#f0fff8','ic'=>'#38a169','val'=>(int)$stats['approved'],'label'=>'Approved',          'sub'=>'Confirmed by nurse'],
            ['icon'=>'clipboard','bg'=>'#f0f4ff','ic'=>'#4299e1','val'=>(int)$stats['completed'],'label'=>'Completed',       'sub'=>'Consultations done'],
        ];
        foreach($statCards as $sc):?>
        <div class="stat-card">
            <div class="stat-icon-wrap" style="background:<?=$sc['bg']?>">
                <?= icon($sc['icon'],20,$sc['ic']) ?>
            </div>
            <div class="stat-value"><?=$sc['val']?></div>
            <div class="stat-label"><?=$sc['label']?></div>
            <div class="stat-sub"><?=$sc['sub']?></div>
        </div>
        <?php endforeach;?>
    </div>

    <?php if(!empty($appts)):?>
    <div class="card" style="margin-bottom:20px">
        <div class="card-header">
            <h3>Recent Appointments</h3>
            <button class="btn btn-ghost btn-sm" onclick="show('appointments')">View All</button>
        </div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Ref No.</th><th>Type</th><th>Date</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach(array_slice($appts,0,5) as $a):?>
                <tr>
                    <td><strong><?=htmlspecialchars($a['appointment_number'])?></strong></td>
                    <td><?=htmlspecialchars($a['appointment_type'])?></td>
                    <td><?=date('d M Y',strtotime($a['created_at']))?></td>
                    <td><span class="badge badge-<?=$a['status']?>"><span class="badge-dot"></span><?=ucfirst(str_replace('_',' ',$a['status']))?></span></td>
                </tr>
                <?php endforeach;?>
                </tbody>
            </table>
        </div>
    </div>
    <?php else:?>
    <div class="card" style="margin-bottom:20px">
        <div class="empty-state">
            <div class="empty-icon"><?=icon('calendar',22,'var(--muted)')?></div>
            <p>No appointments yet.</p>
            <small>Book your first clinic appointment below.</small>
            <br><button class="btn btn-primary" style="margin-top:14px" onclick="show('book')">Book Appointment</button>
        </div>
    </div>
    <?php endif;?>


</div>

<!-- ══ MY APPOINTMENTS ═══════════════════════════════════════════════════════ -->
<div id="sec-appointments" class="sec" style="display:none">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px">
        <div>
            <h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">My Appointments</h2>
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px"><?=(int)$stats['total']?> total &middot; <?=(int)$stats['pending']?> pending</p>
        </div>
        <button class="btn btn-primary" onclick="show('book')"><?=icon('plus',14,'white')?> New Appointment</button>
    </div>

    <div style="display:flex;gap:6px;margin-bottom:16px;flex-wrap:wrap">
        <?php foreach(['all'=>'All','pending'=>'Pending','approved'=>'Approved','completed'=>'Completed','cancelled'=>'Cancelled'] as $k=>$v):?>
        <button class="filter-btn <?=$k==='all'?'active':''?>" onclick="filterAppts('<?=$k?>',this)"><?=$v?></button>
        <?php endforeach;?>
    </div>

    <div class="card">
        <div class="table-wrap">
        <?php if(!empty($appts)):?>
            <table>
                <thead><tr><th>Ref</th><th>Type</th><th>Reason</th><th>Date</th><th>Status</th><th>Nurse Notes</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach($appts as $a):?>
                <tr class="appt-row" data-status="<?=$a['status']?>">
                    <td><strong><?=htmlspecialchars($a['appointment_number'])?></strong></td>
                    <td style="white-space:nowrap"><?=htmlspecialchars($a['appointment_type'])?></td>
                    <td style="max-width:160px;color:var(--muted);font-size:0.82rem"><?=htmlspecialchars(substr($a['reason']??'',0,55))?><?=strlen($a['reason']??'')>55?'…':''?></td>
                    <td style="white-space:nowrap;font-size:0.82rem"><?=date('d M Y',strtotime($a['created_at']))?></td>
                    <td><span class="badge badge-<?=$a['status']?>"><span class="badge-dot"></span><?=ucfirst(str_replace('_',' ',$a['status']))?></span></td>
                    <td style="font-size:0.8rem;color:var(--muted);max-width:140px"><?=htmlspecialchars($a['nurse_notes']??'—')?></td>
                    <td>
                    <?php if($a['status']==='pending'):?>
                        <button class="btn btn-xs" style="background:#fff5f5;color:#c53030;border:1px solid #fed7d7" onclick="cancelAppt(<?=$a['id']?>,'<?=htmlspecialchars($a['appointment_number'])?>')">Cancel</button>
                    <?php else:?><span style="color:var(--muted);font-size:0.8rem">—</span><?php endif;?>
                    </td>
                </tr>
                <?php endforeach;?>
                </tbody>
            </table>
        <?php else:?>
            <div class="empty-state">
                <div class="empty-icon"><?=icon('calendar',22,'var(--muted)')?></div>
                <p>No appointments found.</p>
            </div>
        <?php endif;?>
        </div>
    </div>
</div>

<!-- ══ BOOK APPOINTMENT ═══════════════════════════════════════════════════════ -->
<div id="sec-book" class="sec" style="display:none">
    <div style="margin-bottom:22px">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">Book Appointment</h2>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px">Fill in the form to request a clinic visit.</p>
    </div>
    <div style="display:grid;grid-template-columns:1fr 290px;gap:20px;align-items:start" class="two-col">
        <div class="card">
            <div class="card-header"><h3>Appointment Details</h3></div>
            <div class="card-body">
                <div id="book-msg"></div>
                <div class="form-group">
                    <label>Appointment Type</label>
                    <select id="appt-type">
                        <option>General Consultation</option>
                        <option>Dental</option>
                        <option>Eye Check</option>
                        <option>Mental Health</option>
                        <option>Follow-up Consultation</option>
                        <option>Lab Test / Investigation</option>
                        <option>Physiotherapy</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Describe Your Complaint *</label>
                    <textarea id="appt-reason" rows="5" placeholder="Describe your symptoms or reason for visit in detail…" oninput="document.getElementById('rcount').textContent=this.value.length"></textarea>
                    <div style="text-align:right;font-size:0.72rem;color:var(--muted);margin-top:3px"><span id="rcount">0</span> chars</div>
                </div>
                <div class="form-group">
                    <label>Duration of Symptoms</label>
                    <select id="appt-dur">
                        <option value="">— Select —</option>
                        <option>Less than a day</option>
                        <option>1–3 days</option>
                        <option>4–7 days</option>
                        <option>More than a week</option>
                        <option>More than a month</option>
                    </select>
                </div>
                <button class="btn btn-primary" id="book-btn" onclick="bookAppt()" style="width:100%;justify-content:center;padding:12px">
                    <?=icon('send',15,'white')?> Submit Appointment Request
                </button>
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px">
            <div class="card">
                <div class="card-body" style="padding:16px">
                    <div style="font-size:0.72rem;font-weight:700;text-transform:uppercase;letter-spacing:0.07em;color:var(--muted);margin-bottom:12px">How It Works</div>
                    <?php foreach([['1','Submit request','Fill and submit this form.'],['2','Nurse reviews','Nurse approves your visit.'],['3','See the doctor','Doctor conducts consultation.'],['4','Collect medication','Pick up drugs at the pharmacy.']] as $s):?>
                    <div style="display:flex;gap:10px;margin-bottom:12px">
                        <div style="width:22px;height:22px;border-radius:50%;background:var(--accent);color:white;font-size:0.7rem;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0"><?=$s[0]?></div>
                        <div>
                            <div style="font-size:0.84rem;font-weight:600;color:var(--navy)"><?=$s[1]?></div>
                            <div style="font-size:0.77rem;color:var(--muted)"><?=$s[2]?></div>
                        </div>
                    </div>
                    <?php endforeach;?>
                </div>
            </div>
            <div class="card" style="border-left:3px solid #d69e2e">
                <div class="card-body" style="padding:14px">
                    <div style="font-size:0.72rem;font-weight:700;color:#d69e2e;text-transform:uppercase;margin-bottom:5px">Note</div>
                    <div style="font-size:0.8rem;color:var(--muted);line-height:1.5">For life-threatening emergencies use the <strong style="color:var(--danger)">Emergency Request</strong> option.</div>
                </div>
            </div>
        </div>
    </div>
</div>



<!-- ══ MY PROFILE ════════════════════════════════════════════════════════════ -->
<div id="sec-profile" class="sec" style="display:none">
    <div style="margin-bottom:22px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:14px">
        <div>
            <h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--navy)">My Profile</h2>
            <p style="color:var(--muted);font-size:0.85rem;margin-top:3px">View and update your personal information.</p>
        </div>
        <button class="btn btn-primary" id="edit-profile-btn" onclick="toggleEditProfile()"><?=icon('edit',14,'white')?> Edit Profile</button>
    </div>
    <div id="profile-msg"></div>
    <div style="display:grid;grid-template-columns:240px 1fr;gap:20px;align-items:start" class="two-col">
        <div class="card">
            <div class="card-body" style="text-align:center;padding:26px 18px">
                <?php $ini2=''; foreach(explode(' ',trim($profile['name'])) as $pt) $ini2.=strtoupper($pt[0]??''); $ini2=substr($ini2,0,2);?>
                <div style="width:68px;height:68px;border-radius:50%;background:var(--accent);color:white;font-family:'Playfair Display',serif;font-size:1.5rem;font-weight:700;display:flex;align-items:center;justify-content:center;margin:0 auto 13px"><?=$ini2?></div>
                <div style="font-family:'Playfair Display',serif;font-size:1rem;color:var(--navy);font-weight:600"><?=htmlspecialchars($profile['name'])?></div>
                <div style="font-size:0.78rem;color:var(--muted);margin-top:3px"><?=htmlspecialchars($profile['matric_number']??'')?></div>
                <span class="badge badge-student" style="margin-top:10px">Student</span>
                <div style="border-top:1px solid var(--border);margin-top:16px;padding-top:16px;text-align:left">
                    <?php foreach([['Department',$profile['department']??'—'],['Gender',$profile['gender']??'—'],['Blood Group',$profile['blood_group']??'—'],['Genotype',$profile['genotype']??'—']] as $r):?>
                    <div style="margin-bottom:10px">
                        <div style="font-size:0.68rem;text-transform:uppercase;color:var(--muted);font-weight:700;letter-spacing:0.07em"><?=$r[0]?></div>
                        <div style="font-size:0.875rem;color:var(--text);font-weight:500"><?=htmlspecialchars($r[1])?></div>
                    </div>
                    <?php endforeach;?>
                </div>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3>Personal Information</h3></div>
            <div class="card-body">
                <!-- View Mode -->
                <div id="profile-view" style="display:grid;grid-template-columns:1fr 1fr;gap:16px" class="info-grid">
                    <?php foreach([['Full Name',$profile['name']],['Matric Number',$profile['matric_number']??'—'],['Email',$profile['email']??'—'],['Phone',$profile['phone']??'—'],['Department',$profile['department']??'—'],['Gender',$profile['gender']??'—'],['Blood Group',$profile['blood_group']??'—'],['Genotype',$profile['genotype']??'—']] as $f):?>
                    <div style="border-bottom:1px solid var(--border);padding-bottom:12px">
                        <div style="font-size:0.68rem;text-transform:uppercase;letter-spacing:0.07em;color:var(--muted);font-weight:700;margin-bottom:3px"><?=$f[0]?></div>
                        <div style="font-size:0.9rem;color:var(--text);font-weight:500"><?=htmlspecialchars($f[1])?></div>
                    </div>
                    <?php endforeach;?>
                </div>
                
                <!-- Edit Mode -->
                <div id="profile-edit" style="display:none">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Email Address *</label>
                            <input type="email" id="prof-email" value="<?=htmlspecialchars($profile['email']??'')?>">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="tel" id="prof-phone" value="<?=htmlspecialchars($profile['phone']??'')?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Blood Group</label>
                            <select id="prof-blood">
                                <option value="">— Select —</option>
                                <?php foreach(['O+','O-','A+','A-','B+','B-','AB+','AB-'] as $bg):?>
                                <option value="<?=$bg?>" <?=$profile['blood_group']===$bg?'selected':''?>><?=$bg?></option>
                                <?php endforeach;?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Genotype</label>
                            <select id="prof-geno">
                                <option value="">— Select —</option>
                                <?php foreach(['AA','AS','AC','SS'] as $gn):?>
                                <option value="<?=$gn?>" <?=$profile['genotype']===$gn?'selected':''?>><?=$gn?></option>
                                <?php endforeach;?>
                            </select>
                        </div>
                    </div>
                    <p style="font-size:0.8rem;color:var(--muted);margin-bottom:16px">Note: Your name, matric number, department, and gender cannot be changed. Contact the administrator if changes are needed.</p>
                    <div style="display:flex;gap:8px">
                        <button class="btn btn-primary" onclick="saveProfile()" style="flex:1;justify-content:center"><?=icon('check',14,'white')?> Save Changes</button>
                        <button class="btn btn-ghost" onclick="toggleEditProfile()" style="flex:1;justify-content:center">Cancel</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ══ EMERGENCY ═════════════════════════════════════════════════════════════ -->
<div id="sec-emergency" class="sec" style="display:none">
    <div style="margin-bottom:22px">
        <h2 style="font-family:'Playfair Display',serif;font-size:1.35rem;color:var(--danger)">Emergency Request</h2>
        <p style="color:var(--muted);font-size:0.85rem;margin-top:3px">For life-threatening situations only. Staff are alerted immediately.</p>
    </div>
    <div style="display:grid;grid-template-columns:1fr 270px;gap:20px;align-items:start" class="two-col">
        <div class="card" style="border-top:3px solid var(--danger)">
            <div class="card-header"><h3 style="color:var(--danger)">Send Emergency Alert</h3></div>
            <div class="card-body">
                <div id="emrg-msg"></div>
                <div class="form-group">
                    <label>Describe the Emergency *</label>
                    <textarea id="emrg-desc" rows="4" placeholder="Describe the situation, symptoms, or injury in detail…"></textarea>
                </div>
                <div class="form-group">
                    <label>Your Current Location *</label>
                    <input type="text" id="emrg-loc" placeholder="e.g. Block C, Room 212, Male Hostel">
                </div>
                <div class="form-group">
                    <label>Can you walk/move? *</label>
                    <div style="display:flex;gap:10px;margin-top:6px">
                        <label style="display:flex;align-items:center;gap:6px;margin:0;font-weight:400;cursor:pointer">
                            <input type="radio" name="walk" id="walk-yes" value="yes"> Yes
                        </label>
                        <label style="display:flex;align-items:center;gap:6px;margin:0;font-weight:400;cursor:pointer">
                            <input type="radio" name="walk" id="walk-no" value="no"> No
                        </label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Current Symptoms</label>
                    <input type="text" id="emrg-symptoms" placeholder="e.g. severe headache, chest pain, fever, etc.">
                </div>
                <div class="form-group">
                    <label>Drug Allergies (if any)</label>
                    <input type="text" id="emrg-allergies" placeholder="e.g. Penicillin, Aspirin">
                </div>
                <button class="btn btn-danger" id="emrg-btn" onclick="sendEmrg()" style="width:100%;justify-content:center;padding:12px">
                    <?=icon('triangle-alert',15,'white')?> Send Emergency Alert Now
                </button>
            </div>
        </div>
        <div style="display:flex;flex-direction:column;gap:14px">
            <div class="card" style="border-left:3px solid var(--danger)">
                <div class="card-body" style="padding:16px">
                    <div style="font-size:0.72rem;font-weight:700;color:var(--danger);text-transform:uppercase;margin-bottom:10px">Emergency Contacts</div>
                    <div style="font-size:0.875rem;color:var(--text);line-height:2">
                        <div><?=icon('phone',13,'var(--muted)')?> <strong>Clinic:</strong> 08000000000</div>
                        <div><?=icon('shield',13,'var(--muted)')?> <strong>Security:</strong> 08000000001</div>
                        <div><?=icon('activity',13,'var(--muted)')?> <strong>Ambulance:</strong> 0800 111 2222</div>
                    </div>
                </div>
            </div>
            <?php if(!empty($myEmrg)):?>
            <div class="card">
                <div class="card-header" style="padding:12px 16px"><h3 style="font-size:0.9rem">Recent Alerts</h3></div>
                <?php foreach($myEmrg as $e):?>
                <div style="padding:11px 16px;border-bottom:1px solid var(--border)">
                    <div style="font-size:0.82rem;color:var(--text)"><?=htmlspecialchars(substr($e['description'],0,55))?>…</div>
                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:5px">
                        <span class="badge badge-<?=$e['status']?>"><span class="badge-dot"></span><?=ucfirst($e['status'])?></span>
                        <span style="font-size:0.7rem;color:var(--muted)"><?=date('d M, g:ia',strtotime($e['created_at']))?></span>
                    </div>
                </div>
                <?php endforeach;?>
            </div>
            <?php endif;?>
        </div>
    </div>
</div>

<!-- ══ MODALS ════════════════════════════════════════════════════════════════ -->
<div class="modal-overlay" id="rxModal">
    <div class="modal" style="max-width:600px">
        <div class="modal-header">
            <h3>Prescription Details</h3>
            <button class="modal-close" onclick="closeModal('rxModal')"><?=icon('x',14,'currentColor')?></button>
        </div>
        <div class="modal-body" id="rxBody"><div style="padding:30px;text-align:center;color:var(--muted)">Loading…</div></div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('rxModal')">Close</button>
            <button class="btn btn-primary" onclick="window.print()"><?=icon('printer',14,'white')?> Print</button>
        </div>
    </div>
</div>

<div class="modal-overlay" id="cancelModal">
    <div class="modal" style="max-width:400px">
        <div class="modal-header">
            <h3>Cancel Appointment</h3>
            <button class="modal-close" onclick="closeModal('cancelModal')"><?=icon('x',14,'currentColor')?></button>
        </div>
        <div class="modal-body">
            <p style="font-size:0.9rem">Are you sure you want to cancel appointment <strong id="cancel-ref"></strong>?<br>This cannot be undone.</p>
            <input type="hidden" id="cancel-id">
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal('cancelModal')">Keep It</button>
            <button class="btn btn-danger" onclick="doCancel()">Yes, Cancel</button>
        </div>
    </div>
</div>

<link rel="stylesheet" href="css/student-dashboard.css">

<script src="js/student-dashboard.js"></script>

<?php include 'includes/dashboard_footer.php'; ?>
