<?php
session_start();
include "db_connect.php";

/* --- AJAX HANDLERS --- */

// 1. Approve Name Change Request
if(isset($_POST['approve_name_change'])){
    $doc_id = mysqli_real_escape_string($conn, $_POST['doc_id']);
    $new_name = mysqli_real_escape_string($conn, $_POST['new_name']);
    $update_settings = $conn->prepare("UPDATE doctor_settings SET current_name = ?, requested_name = '', request_status = 'Approved' WHERE doctor_id = ?");
    $update_settings->bind_param("ss", $new_name, $doc_id);
    if($update_settings->execute()){
        $conn->query("UPDATE doctors SET name = '$new_name' WHERE doctor_id = '$doc_id'");
        echo "Success";
    } else { echo "Error"; }
    exit;
}

// 2. Assign/Update Doctor
if(isset($_POST['assign_doctor'])){
    $app_id = mysqli_real_escape_string($conn, $_POST['app_id']);
    $doc_id = mysqli_real_escape_string($conn, $_POST['doc_id']);
    $stmt = $conn->prepare("UPDATE appointments SET doctor_id = ? WHERE id = ?");
    $stmt->bind_param("si", $doc_id, $app_id);
    echo $stmt->execute() ? "Success" : "Error";
    exit;
}

// 3. Edit Doctor Name AND Password
if(isset($_POST['update_doc_name'])){
    $new_name = mysqli_real_escape_string($conn, $_POST['new_name']);
    $new_pass = mysqli_real_escape_string($conn, $_POST['new_pass'] ?? '');
    $doc_id = mysqli_real_escape_string($conn, $_POST['doc_id']);
    if(!empty($new_pass)) {
        $stmt = $conn->prepare("UPDATE doctors SET name = ?, password = ? WHERE doctor_id = ?");
        $stmt->bind_param("sss", $new_name, $new_pass, $doc_id);
    } else {
        $stmt = $conn->prepare("UPDATE doctors SET name = ? WHERE doctor_id = ?");
        $stmt->bind_param("ss", $new_name, $doc_id);
    }
    echo $stmt->execute() ? "Success" : "Error";
    exit;
}

// 4. Update Appointment Status
if(isset($_POST['update_appointment_status'])){
    $id = $_POST['app_id'];
    $status = $_POST['new_status']; 
    $doc_id = $_POST['doc_id'] ?? null; 
    $res = $conn->query("SELECT patient_name, app_date, message FROM appointments WHERE id = '$id'");
    $row = $res->fetch_assoc();
    $p_name = $row['patient_name'] ?? 'Guest';
    $a_date = $row['app_date'];
    $p_msg  = $row['message'] ?? '';
    $d_name = "TBD";
    if($doc_id) {
        $d_res = $conn->query("SELECT name FROM doctors WHERE doctor_id = '$doc_id'");
        if($d_row = $d_res->fetch_assoc()) { $d_name = "Dr. " . $d_row['name']; }
    }
    if($status == 'Approved') {
        $stmt_db = $conn->prepare("INSERT INTO admin_dashboard (patient_name, doctor_name, app_date, status, message) VALUES (?, ?, ?, ?, ?)");
        $stmt_db->bind_param("sssss", $p_name, $d_name, $a_date, $status, $p_msg);
        $stmt_db->execute();
        if($doc_id) { $conn->query("UPDATE appointments SET doctor_id = '$doc_id' WHERE id = $id"); }
    }
    $stmt = $conn->prepare("UPDATE appointments SET status = ? WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    echo $stmt->execute() ? "Success" : "Error";
    exit;
}

if(isset($_POST['logout'])){
    session_unset(); session_destroy();
    header("Location: main.html"); exit;
}

if(!isset($_SESSION['admin_username'])){
    header("Location: admin_login.php"); exit;
}

$admin = $_SESSION['admin_username'];

/* --- FETCH DATA (The Guaranteed Fix for 0) --- */

// Patients Count
$q_patients = $conn->query("SELECT COUNT(*) as total FROM users");
$count_patients = ($q_patients) ? $q_patients->fetch_assoc()['total'] : 0;

// Doctors Count
$q_doctors = $conn->query("SELECT COUNT(*) as total FROM doctors");
$count_doctors = ($q_doctors) ? $q_doctors->fetch_assoc()['total'] : 0;

// Today's Appointments Count
$today = date('Y-m-d');
$q_today = $conn->query("SELECT COUNT(*) as total FROM appointments WHERE DATE(app_date) = '$today'");
$count_today_appointments = ($q_today) ? $q_today->fetch_assoc()['total'] : 0;

// Fetch Lists
$patients = [];
$res_p = $conn->query("SELECT Name, Email, mobile, dob, gender FROM users");
if($res_p) { while($row = $res_p->fetch_assoc()) { $patients[] = $row; } }

$doctors_data = [];
$res_d = $conn->query("SELECT DISTINCT name, doctor_id, password FROM doctors");
if($res_d) { while($row = $res_d->fetch_assoc()) { $doctors_data[] = $row; } }

$appointments = [];
$res_a = $conn->query("SELECT a.*, d.name as doctor_name, 
                       (SELECT status FROM payments WHERE patient_name = a.patient_name ORDER BY id DESC LIMIT 1) as payment_status 
                       FROM appointments a 
                       LEFT JOIN doctors d ON a.doctor_id = d.doctor_id 
                       ORDER BY a.app_date DESC");
if($res_a) { while($row = $res_a->fetch_assoc()) { $appointments[] = $row; } }

$staff_data = [];
$res_s = $conn->query("SELECT * FROM staff ORDER BY id DESC");
if($res_s) { while($row = $res_s->fetch_assoc()) { $staff_data[] = $row; } }

$payments_list = [];
$res_pay = $conn->query("SELECT * FROM payments ORDER BY id DESC");
if($res_pay) { while($row = $res_pay->fetch_assoc()) { $payments_list[] = $row; } }

/* --- FORM HANDLERS --- */
if(isset($_POST['add_doctor'])){
    $name = mysqli_real_escape_string($conn, trim($_POST['doctor_name']));
    $id   = mysqli_real_escape_string($conn, trim($_POST['doctor_id']));
    $pass = mysqli_real_escape_string($conn, trim($_POST['password']));
    if($name && $id && $pass){
        $stmt = $conn->prepare("INSERT INTO doctors (name, doctor_id, password) VALUES (?,?,?)");
        $stmt->bind_param("sss", $name, $id, $pass);
        $stmt->execute();
        header("Location: ".$_SERVER['PHP_SELF']); exit;
    }
}

if(isset($_POST['add_staff'])){
    $s_name = mysqli_real_escape_string($conn, $_POST['staff_name']);
    $s_id = $_POST['staff_id']; 
    $s_pass = $_POST['staff_password'];
    $s_role = $_POST['staff_role'];
    $assigned_doc = $_POST['assigned_doctor_id'];
    if(!empty($s_name) && ctype_digit($s_id) && $assigned_doc != ""){
        $stmt = $conn->prepare("INSERT INTO staff (staff_name, staff_id, password, staff_role, assigned_doctor, created_at) VALUES (?,?,?,?,?, NOW())");
        $stmt->bind_param("sssss", $s_name, $s_id, $s_pass, $s_role, $assigned_doc);
        $stmt->execute();
        header("Location: ".$_SERVER['PHP_SELF']); exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HMS PRO | Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #2563eb; --emerald: #10b981; --sidebar-dark: #0f172a; --text-heading: #1e293b; --glass-bg: rgba(255, 255, 255, 0.95); --glass-border: rgba(255, 255, 255, 0.4); }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background-color: #0f172a; background-image: radial-gradient(at 0% 0%, rgba(37, 99, 235, 0.3) 0px, transparent 50%), radial-gradient(at 100% 0%, rgba(29, 78, 216, 0.2) 0px, transparent 50%), linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); background-attachment: fixed; display: flex; min-height: 100vh; color: #334155; }
        .sidebar { width: 270px; background: rgba(15, 23, 42, 0.9); backdrop-filter: blur(20px); border-right: 1px solid rgba(255, 255, 255, 0.1); color: white; padding: 40px 24px; position: fixed; height: 100vh; z-index: 1000; }
        .brand { font-size: 1.5rem; font-weight: 800; margin-bottom: 50px; display: flex; align-items: center; gap: 12px; }
        .nav-group { margin-bottom: 30px; }
        .nav-label { font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 15px; display: block; }
        .nav-item { padding: 14px 16px; border-radius: 12px; cursor: pointer; color: #94a3b8; font-weight: 600; font-size: 14px; transition: 0.3s; display: flex; align-items: center; gap: 12px; margin-bottom: 5px; }
        .nav-item:hover { color: white; background: rgba(255,255,255,0.05); }
        .nav-item.active { background: var(--primary); color: white; box-shadow: 0 10px 20px -5px rgba(59, 130, 246, 0.4); }
        .main-content { margin-left: 270px; width: calc(100% - 270px); padding: 40px 50px; }
        .header-section { display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px; }
        .welcome-text h1 { font-size: 26px; font-weight: 800; color: #ffffff; }
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card { background: var(--glass-bg); padding: 25px; border-radius: 20px; border: 1px solid var(--glass-border); display: flex; align-items: center; gap: 20px; transition: 0.3s; cursor: pointer; }
        .stat-card:hover { transform: translateY(-5px); }
        .stat-card h4 { font-size: 28px; color: var(--primary); font-weight: 800; }
        .panel { background: var(--glass-bg); backdrop-filter: blur(15px); border-radius: 24px; padding: 35px; display: none; border: 1px solid var(--glass-border); box-shadow: 0 20px 40px rgba(0,0,0,0.1); animation: fadeIn 0.4s ease-out; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .panel-title { font-size: 19px; font-weight: 800; margin-bottom: 25px; color: var(--text-heading); display: flex; align-items: center; gap: 12px; }
        .panel-title::before { content: ''; width: 4px; height: 20px; background: var(--primary); border-radius: 4px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; font-size: 11px; font-weight: 800; color: #64748b; text-transform: uppercase; border-bottom: 1px solid rgba(0,0,0,0.05); }
        td { padding: 18px 15px; font-size: 14px; border-bottom: 1px solid rgba(0,0,0,0.03); }
        .badge { padding: 6px 14px; border-radius: 8px; font-size: 11px; font-weight: 700; }
        .badge-blue { background: #eff6ff; color: #2563eb; cursor: pointer; border: none; }
        .badge-green { background: #ecfdf5; color: #059669; }
        .badge-yellow { background: #fffbeb; color: #d97706; }
        .btn-action { background: var(--sidebar-dark); color: white; border: none; padding: 12px 20px; border-radius: 12px; font-weight: 700; cursor: pointer; width: 100%; }
        .logout-btn { background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(255, 255, 255, 0.1); color: #ef4444; padding: 12px; border-radius: 12px; font-weight: 700; cursor: pointer; width: 100%; }
        .glass-blue-box { background: rgba(37, 99, 235, 0.2) !important; padding: 25px; border-radius: 15px; }
        .doc-select { padding: 6px; border-radius: 8px; border: 1px solid #e2e8f0; font-size: 12px; font-weight: 600; background: #f8fafc; }
        #editModal { display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background: rgba(15, 23, 42, 0.7); backdrop-filter: blur(8px); }
        .modal-content { background: white; margin: 10% auto; padding: 30px; border-radius: 20px; width: 400px; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25); text-align: center; }
        .modal-input { width: 100%; padding: 12px; margin: 10px 0; border: 1px solid #e2e8f0; border-radius: 10px; font-size: 16px; outline: none; }
        .modal-btn { padding: 10px 20px; border-radius: 8px; border: none; font-weight: 700; cursor: pointer; transition: 0.2s; }
        .btn-save { background: var(--primary); color: white; margin-right: 10px; }
        .btn-cancel { background: #f1f5f9; color: #64748b; }
    </style>
</head>
<body>

<div id="editModal">
    <div class="modal-content">
        <h3>Edit Doctor Details</h3>
        <input type="hidden" id="edit_doc_id">
        <input type="text" id="edit_doc_name" class="modal-input" placeholder="Name">
        <input type="text" id="edit_doc_pass" class="modal-input" placeholder="New Password">
        <div style="display: flex; justify-content: center; margin-top: 10px;">
            <button class="modal-btn btn-save" onclick="saveNewName()">Update Info</button>
            <button class="modal-btn btn-cancel" onclick="closeModal()">Cancel</button>
        </div>
    </div>
</div>

<aside class="sidebar">
    <div class="brand"><i>✚</i> HMS <span>PRO</span></div>
    <div class="nav-group">
        <span class="nav-label">Main Menu</span>
        <div id="nav-p" class="nav-item active" onclick="switchTab(event, 'p-tab', 'nav-p')">👥 Patients Database</div>
        <div id="nav-d" class="nav-item" onclick="switchTab(event, 'd-tab', 'nav-d')">🩺 Medical Team</div>
        <div id="nav-a" class="nav-item" onclick="switchTab(event, 'a-tab', 'nav-a')">📅 Appointments</div>
        <div id="nav-pay" class="nav-item" onclick="switchTab(event, 'pay-tab', 'nav-pay')">💰 Payments & Billing</div>
    </div>
    <div class="nav-group">
        <span class="nav-label">Management</span>
        <div id="nav-add-d" class="nav-item" onclick="switchTab(event, 'add-d', 'nav-add-d')">👤 Add New Doctor</div>
        <div id="nav-add-s" class="nav-item" onclick="switchTab(event, 'add-s', 'nav-add-s')">📋 Add New Staff</div>
    </div>
    <div style="position: absolute; bottom: 40px; width: 220px;">
        <form method="post"><button name="logout" class="logout-btn">Sign Out Dashboard</button></form>
    </div>
</aside>

<main class="main-content">
    <div class="header-section">
        <div class="welcome-text"><h1>Executive Dashboard</h1><p>Admin: <strong><?=htmlspecialchars($admin)?></strong></p></div>
        <div style="background: rgba(255, 255, 255, 0.1); padding: 10px 20px; border-radius: 12px; color: white;">🗓 <?=date('l, d M Y')?></div>
    </div>

    <div class="stats-grid">
        <div class="stat-card" onclick="document.getElementById('nav-p').click()">
            <div><h4><?= (int)$count_patients ?></h4><p>Total Patients</p></div>
        </div>
        <div class="stat-card" onclick="document.getElementById('nav-d').click()">
            <div><h4><?= (int)$count_doctors ?></h4><p>Active Doctors</p></div>
        </div>
        <div class="stat-card" onclick="document.getElementById('nav-a').click()">
            <div><h4><?= (int)$count_today_appointments ?></h4><p>Today's Appointments</p></div>
        </div>
    </div>

    <div id="p-tab" class="panel">
        <div class="panel-title">Patient Registry</div>
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Gender</th></tr></thead>
            <tbody>
                <?php foreach($patients as $p): ?>
                <tr>
                    <td><strong><?=$p['Name']?></strong></td>
                    <td><?=$p['Email']?></td>
                    <td><?=$p['mobile']?></td>
                    <td><span class="badge" style="background:#f1f5f9;"><?=$p['gender']?></span></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="d-tab" class="panel">
        <div class="panel-title">Medical Team</div>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 20px; margin-bottom: 40px;">
            <?php foreach($doctors_data as $d): ?>
            <div style="border: 1px solid rgba(0,0,0,0.05); padding: 20px; border-radius: 15px; text-align: center; background: white;">
                <h4><?=htmlspecialchars($d['name'])?></h4>
                <p style="font-size: 11px; color:#64748b; margin-bottom:15px;">ID: <?=$d['doctor_id']?></p>
                <button class="badge badge-blue" onclick="openEditModal('<?=$d['doctor_id']?>', '<?=addslashes($d['name'])?>', '<?=addslashes($d['password'])?>')">Edit Profile</button>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="panel-title">Staff Members</div>
        <table>
            <thead><tr><th>Name</th><th>Role</th><th>Under Doctor</th></tr></thead>
            <tbody>
                <?php foreach($staff_data as $s): ?>
                <tr>
                    <td><strong><?=$s['staff_name']?></strong> (ID: <?=$s['staff_id']?>)</td>
                    <td><span class="badge" style="background:#f1f5f9;"><?=$s['staff_role']?></span></td>
                    <td>Dr. <?=$s['assigned_doctor']?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="a-tab" class="panel">
        <div class="panel-title">Appointment Queue</div>
        <table>
            <thead><tr><th>Patient</th><th>Doctor</th><th>Date</th><th>Payment</th><th>Status</th><th>Assign</th></tr></thead>
            <tbody>
                <?php foreach($appointments as $a): $status = $a['status'] ?? 'Pending'; ?>
                <tr>
                    <td><strong><?=$a['patient_name']?></strong></td>
                    <td><?= ($status == 'Pending') ? '---' : 'Dr. '.$a['doctor_name'] ?></td>
                    <td><?=$a['app_date']?></td>
                    <td><span class="badge <?=$a['payment_status']=='Paid'?'badge-green':'badge-yellow'?>"><?=$a['payment_status'] ?? 'Unpaid'?></span></td>
                    <td><span class="badge <?=$status=='Approved'?'badge-green':'badge-blue'?>"><?=$status?></span></td>
                    <td>
                        <?php if($status == 'Pending'): ?>
                        <select id="doc_select_<?=$a['id']?>" class="doc-select">
                            <option value="">Select Doctor</option>
                            <?php foreach($doctors_data as $d): ?><option value="<?=$d['doctor_id']?>"><?=$d['name']?></option><?php endforeach; ?>
                        </select>
                        <button onclick="approveWithDoctor(<?=$a['id']?>)" style="background:var(--emerald); color:white; border:none; padding:5px 10px; border-radius:5px; cursor:pointer;">Assign</button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="pay-tab" class="panel">
        <div class="panel-title">Financial Transactions</div>
        <table>
            <thead><tr><th>Ref ID</th><th>Patient</th><th>Amount</th><th>Status</th><th>Timestamp</th></tr></thead>
            <tbody>
                <?php foreach($payments_list as $pay): ?>
                <tr>
                    <td>#<?=$pay['id']?></td>
                    <td><strong><?=$pay['patient_name']?></strong></td>
                    <td>₹<?=$pay['amount']?></td>
                    <td><span class="badge <?=$pay['status']=='Paid'?'badge-green':'badge-yellow'?>"><?=$pay['status']?></span></td>
                    <td><?=$pay['created_at']?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="add-d" class="panel">
        <div class="glass-blue-box" style="max-width:450px; margin:auto;">
            <h3 style="color:white; margin-bottom:20px;">Register New Doctor</h3>
            <form method="post">
                <input type="text" name="doctor_name" placeholder="Full Name" class="btn-action" style="background:white; color:black; margin-bottom:10px;" required>
                <input type="text" name="doctor_id" placeholder="Doctor ID" class="btn-action" style="background:white; color:black; margin-bottom:10px;" required>
                <input type="password" name="password" placeholder="Password" class="btn-action" style="background:white; color:black; margin-bottom:15px;" required>
                <button type="submit" name="add_doctor" class="btn-action">Create Account</button>
            </form>
        </div>
    </div>

    <div id="add-s" class="panel">
        <div class="glass-blue-box" style="max-width:500px; margin:auto;">
            <h3 style="color:white; margin-bottom:20px;">Onboard New Staff</h3>
            <form method="post">
                <input type="text" name="staff_name" placeholder="Staff Name" class="btn-action" style="background:white; color:black; margin-bottom:10px;" required>
                <input type="text" name="staff_id" placeholder="Staff ID" class="btn-action" style="background:white; color:black; margin-bottom:10px;" required>
                <input type="password" name="staff_password" placeholder="Password" class="btn-action" style="background:white; color:black; margin-bottom:10px;" required>
                <select name="staff_role" class="btn-action" style="background:white; color:black; margin-bottom:10px;">
                    <option value="Nurse">Nurse</option>
                    <option value="Receptionist">Receptionist</option>
                    <option value="Security">Security</option>
                </select>
                <select name="assigned_doctor_id" class="btn-action" style="background:white; color:black; margin-bottom:20px;">
                    <option value="General">General (All Doctors)</option>
                    <?php foreach($doctors_data as $d): ?><option value="<?=$d['name']?>">Dr. <?=$d['name']?></option><?php endforeach; ?>
                </select>
                <button type="submit" name="add_staff" class="btn-action" style="background:var(--emerald);">Save Staff Member</button>
            </form>
        </div>
    </div>
</main>

<script>
    function switchTab(evt, tabId, navId) {
        let contents = document.getElementsByClassName("panel");
        for (let i = 0; i < contents.length; i++) contents[i].style.display = "none";
        let triggers = document.getElementsByClassName("nav-item");
        for (let i = 0; i < triggers.length; i++) triggers[i].classList.remove("active");
        
        document.getElementById(tabId).style.display = "block";
        const activeNav = evt ? evt.currentTarget : document.getElementById(navId);
        if(activeNav) activeNav.classList.add("active");
        
        localStorage.setItem('activeTab', tabId);
        localStorage.setItem('activeNav', navId);
    }

    window.onload = function() {
        const lastTab = localStorage.getItem('activeTab') || 'p-tab';
        const lastNav = localStorage.getItem('activeNav') || 'nav-p';
        switchTab(null, lastTab, lastNav);
    };

    function approveWithDoctor(id) {
        const docId = document.getElementById('doc_select_' + id).value;
        if(!docId) { alert("Please select a doctor first!"); return; }
        const fd = new FormData();
        fd.append('update_appointment_status', '1');
        fd.append('app_id', id);
        fd.append('new_status', 'Approved');
        fd.append('doc_id', docId);
        fetch(window.location.href, { method: 'POST', body: fd }).then(() => location.reload());
    }

    function openEditModal(id, name, pass) {
        document.getElementById('edit_doc_id').value = id;
        document.getElementById('edit_doc_name').value = name;
        document.getElementById('edit_doc_pass').value = pass;
        document.getElementById('editModal').style.display = 'block';
    }
    
    function closeModal() { document.getElementById('editModal').style.display = 'none'; }
    
    function saveNewName() {
        const fd = new FormData();
        fd.append('update_doc_name', '1');
        fd.append('doc_id', document.getElementById('edit_doc_id').value);
        fd.append('new_name', document.getElementById('edit_doc_name').value);
        fd.append('new_pass', document.getElementById('edit_doc_pass').value);
        fetch(window.location.href, { method: 'POST', body: fd }).then(() => location.reload());
    }
</script>
</body>
</html>