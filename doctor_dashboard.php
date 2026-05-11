<?php
session_start();
include "db_connect.php";

if(isset($_GET['logout'])){
    session_unset(); session_destroy();
    header("Location: main.html"); exit;
}

if (!isset($_SESSION['doctor_name'])) {
    header("Location: doctor_login.php"); exit;
}

$doctorName = $_SESSION['doctor_name'];
$cleanDrName = str_replace('Dr. ', '', $doctorName);
$searchName = "%" . trim($cleanDrName) . "%";

/* ---- Handle Name Change Request ---- */
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_name_change'){
    $new_name = mysqli_real_escape_string($conn, $_POST['new_name'] ?? '');
    $doc_res = $conn->query("SELECT doctor_id FROM doctors WHERE name LIKE '$searchName' LIMIT 1");
    $doc_row = $doc_res->fetch_assoc();
    $doc_id = $doc_row['doctor_id'] ?? 'N/A';

    if($new_name){
        $stmt = $conn->prepare("INSERT INTO doctor_settings (doctor_id, current_name, requested_name, request_status) VALUES (?, ?, ?, 'Pending')");
        $stmt->bind_param("sss", $doc_id, $doctorName, $new_name);
        if($stmt->execute()){ echo "success"; } else { echo "error"; }
        $stmt->close();
    }
    exit;
}

/* ---- Logic: Save Prescription ---- */
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_prescription'){
    $p_name = $_POST['patient_name'] ?? '';
    $prescription = $_POST['prescription'] ?? '';
    $app_id = $_POST['app_id'] ?? ''; 

    if($doctorName && $p_name && $prescription){
        $stmt = $conn->prepare("INSERT INTO doctor_dashboard (doctor_name, patient_name, prescription) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $doctorName, $p_name, $prescription);
        if($stmt->execute()){
            $conn->query("UPDATE admin_dashboard SET status = 'Attended' WHERE id = '$app_id'");
            echo "success";
        } else { echo "error"; }
        $stmt->close();
    }
    exit;
}

/* ---- Stats Calculation ---- */
$pending_query = $conn->prepare("SELECT COUNT(*) as total FROM admin_dashboard WHERE doctor_name LIKE ? AND DATE(app_date) = CURDATE() AND (status IS NULL OR status != 'Attended')");
$pending_query->bind_param("s", $searchName);
$pending_query->execute();
$pending_count = $pending_query->get_result()->fetch_assoc()['total'];

$completed_query = $conn->prepare("SELECT COUNT(*) as total FROM doctor_dashboard WHERE doctor_name LIKE ? AND DATE(created_at) = CURDATE()");
$completed_query->bind_param("s", $searchName);
$completed_query->execute();
$completed_count = $completed_query->get_result()->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Doctor Dashboard | HMS Elite</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root { --primary: #6366f1; --bg: #030712; --card: #111827; --border: rgba(255, 255, 255, 0.1); --text-p: #f9fafb; --text-s: #9ca3af; }
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Plus Jakarta Sans', sans-serif; }
        body { background: var(--bg); color: var(--text-p); display: flex; min-height: 100vh; overflow-x: hidden; }

        /* Sidebar */
        .sidebar { width: 260px; background: #090e1a; border-right: 1px solid var(--border); padding: 40px 20px; position: fixed; height: 100vh; display: flex; flex-direction: column; z-index: 100; }
        .logo { font-size: 22px; font-weight: 800; color: var(--primary); margin-bottom: 40px; }
        .nav-item { padding: 14px 18px; border-radius: 12px; color: var(--text-s); cursor: pointer; transition: 0.3s; margin-bottom: 8px; font-weight: 600; font-size: 14px; }
        .nav-item.active { background: rgba(99, 102, 241, 0.1); color: var(--primary); }
        .nav-item:hover { background: rgba(255,255,255,0.05); color: #fff; }

        /* Main Content */
        .main-content { margin-left: 260px; flex: 1; min-height: 100vh; display: flex; flex-direction: column; }
        
        /* Tab Contents */
        .tab-content { display: none; padding: 40px 50px; flex: 1; }
        .tab-content.active { display: block; animation: fadeIn 0.4s ease; }
        
        /* Specific Centering for Settings Tab */
        #settings.active { display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }

        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

        /* Stats & Cards */
        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 35px; }
        .stat-box { background: var(--card); border: 1px solid var(--border); padding: 25px; border-radius: 24px; text-align: left; }
        .stat-box small { font-size: 11px; font-weight: 700; color: var(--text-s); text-transform: uppercase; }
        .stat-box h2 { font-size: 32px; margin-top: 5px; font-weight: 800; }

        .content-card { background: var(--card); border: 1px solid var(--border); border-radius: 24px; padding: 30px; margin-bottom: 30px; width: 100%; text-align: left; }
        .section-title { font-size: 18px; font-weight: 800; margin-bottom: 20px; color: var(--primary); display: flex; align-items: center; gap: 10px; }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; padding: 15px; color: var(--text-s); font-size: 11px; text-transform: uppercase; border-bottom: 1px solid var(--border); }
        td { padding: 18px 15px; border-bottom: 1px solid var(--border); font-size: 14px; }

        .settings-input { width: 100%; padding: 14px; background: #0b0f1a; border: 1px solid var(--border); color: #fff; border-radius: 12px; margin-top: 8px; margin-bottom: 20px; outline: none; transition: 0.3s; }
        .settings-input:focus { border-color: var(--primary); }

        .btn-main { background: var(--primary); color: #fff; border: none; padding: 12px 24px; border-radius: 12px; cursor: pointer; font-weight: 700; transition: 0.3s; }
        .btn-main:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(99, 102, 241, 0.3); }

        /* Modal */
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); backdrop-filter: blur(8px); z-index: 2000; align-items: center; justify-content: center; }
        .modal-body { background: #fff; width: 90%; max-width: 550px; padding: 35px; border-radius: 28px; color: #111827; }
        .rx-textarea { width: 100%; height: 250px; padding: 15px; border: 1px solid #ddd; border-radius: 12px; margin: 15px 0; font-size: 15px; resize: none; outline: none; }

        .logout { margin-top: auto; color: #f87171; text-decoration: none; font-weight: 700; padding: 15px; }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="logo">ELITE HMS</div>
        <nav style="flex: 1;">
            <div class="nav-item active" onclick="showTab('dashboard', this)">● Dashboard</div>
            <div class="nav-item" onclick="showTab('settings', this)">○ Profile Settings</div>
        </nav>
        <a href="?logout=1" class="logout">Sign Out</a>
    </aside>

    <main class="main-content">
        <div id="dashboard" class="tab-content active">
            <header style="margin-bottom: 30px;">
                <h1 style="font-weight: 800;">Dr. <?= htmlspecialchars($doctorName) ?></h1>
                <p style="color: var(--text-s);">Clinic Overview | <?php echo date('d M, Y'); ?></p>
            </header>

            <div class="stats-grid">
                <div class="stat-box"><small>Today's Pending</small><h2 style="color:#fbbf24"><?= $pending_count ?></h2></div>
                <div class="stat-box"><small>Today's Done</small><h2 style="color:#10b981"><?= $completed_count ?></h2></div>
                <div class="stat-box"><small>Total OPD</small><h2><?= ($pending_count + $completed_count) ?></h2></div>
            </div>

            <div class="content-card">
                <div class="section-title">Today's Live Queue</div>
                <table>
                    <thead><tr><th>Patient Name</th><th>Reason</th><th>Action</th></tr></thead>
                    <tbody>
                        <?php
                        $stmt = $conn->prepare("SELECT id, patient_name, message FROM admin_dashboard WHERE doctor_name LIKE ? AND DATE(app_date) = CURDATE() AND (status IS NULL OR status != 'Attended') ORDER BY id ASC");
                        $stmt->bind_param("s", $searchName); $stmt->execute(); $res = $stmt->get_result();
                        if($res->num_rows > 0){
                            while($row = $res->fetch_assoc()){
                                echo "<tr data-id='".$row['id']."' data-name='".htmlspecialchars($row['patient_name'])."'>
                                        <td style='font-weight:700;'>".htmlspecialchars($row['patient_name'])."</td>
                                        <td style='color:var(--text-s)'>".htmlspecialchars($row['message'])."</td>
                                        <td><button class='btn-main consult-btn'>Consult</button></td></tr>";
                            }
                        } else { echo "<tr><td colspan='3' style='text-align:center; padding:30px; color:var(--text-s)'>No patients pending.</td></tr>"; }
                        ?>
                    </tbody>
                </table>
            </div>

            <div class="content-card" style="border-style: dashed; background: rgba(255,255,255,0.02);">
                <div class="section-title" style="color:var(--text-s)">Upcoming Appointments</div>
                <table>
                    <thead><tr><th>Date</th><th>Patient Name</th></tr></thead>
                    <tbody>
                        <?php
                        $stmt_up = $conn->prepare("SELECT app_date, patient_name FROM admin_dashboard WHERE doctor_name LIKE ? AND DATE(app_date) > CURDATE() ORDER BY app_date ASC LIMIT 5");
                        $stmt_up->bind_param("s", $searchName); $stmt_up->execute(); $res_up = $stmt_up->get_result();
                        if($res_up->num_rows > 0){
                            while($row_up = $res_up->fetch_assoc()){
                                echo "<tr><td style='color:var(--primary); font-weight:700;'>".date('d M, Y', strtotime($row_up['app_date']))."</td><td>".htmlspecialchars($row_up['patient_name'])."</td></tr>";
                            }
                        } else { echo "<tr><td colspan='2' style='text-align:center; color:var(--text-s)'>No future bookings.</td></tr>"; }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div id="settings" class="tab-content">
            <div class="content-card" style="max-width: 500px; box-shadow: 0 20px 50px rgba(0,0,0,0.5);">
                <div class="section-title">Account Settings</div>
                
                <div style="margin-bottom: 25px; padding-bottom: 15px; border-bottom: 1px solid var(--border);">
                    <p style="font-size: 12px; color: var(--text-s); margin-bottom: 5px;">Active Profile</p>
                    <p style="font-size: 20px; font-weight: 800; color: #fff;">Dr. <?= htmlspecialchars($doctorName) ?></p>
                </div>

                <div>
                    <label for="new_name_input" style="font-size: 14px; font-weight: 600; color: var(--text-p);">Request Name Change</label>
                    <p style="font-size: 11px; color: var(--text-s); margin-bottom: 10px;">Submitted requests are reviewed by the administration.</p>
                    
                    <input type="text" id="new_name_input" class="settings-input" placeholder="Enter your full new name">
                    
                    <button class="btn-main" style="width: 100%;" onclick="submitNameChange()">Submit Request</button>
                </div>
            </div>
        </div>
    </main>

    <div class="modal" id="pModal">
        <div class="modal-body">
            <h3 id="pNameDisp"></h3>
            <div style="font-family:serif; font-size:35px; color:var(--primary); font-weight:900; margin-top:10px;">Rx</div>
            <textarea id="pText" class="rx-textarea" placeholder="Medicines and instructions..."></textarea>
            <div style="display:flex; gap:10px;">
                <button id="saveBtn" style="flex:2;" class="btn-main">ISSUE PRESCRIPTION</button>
                <button onclick="document.getElementById('pModal').style.display='none'" style="flex:1; background:#f1f5f9; border:none; border-radius:10px; cursor:pointer; font-weight:700;">CANCEL</button>
            </div>
        </div>
    </div>

    <script>
        function showTab(id, el) {
            document.querySelectorAll('.tab-content').forEach(t => t.classList.remove('active'));
            document.querySelectorAll('.nav-item').forEach(n => n.classList.remove('active'));
            document.getElementById(id).classList.add('active');
            el.classList.add('active');
        }

        let activeP = { id: null, name: "" };
        document.addEventListener('click', (e) => {
            if(e.target.classList.contains('consult-btn')) {
                const row = e.target.closest('tr');
                activeP.id = row.getAttribute('data-id');
                activeP.name = row.getAttribute('data-name');
                document.getElementById('pNameDisp').innerText = "Patient: " + activeP.name;
                document.getElementById('pModal').style.display = 'flex';
            }
        });

        document.getElementById('saveBtn').addEventListener('click', () => {
            const rx = document.getElementById('pText').value.trim();
            if(!rx) return alert("Write something!");
            const xhr = new XMLHttpRequest();
            xhr.open("POST", "", true);
            xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhr.onload = function() { if(this.responseText.trim() === "success") location.reload(); };
            xhr.send("action=save_prescription&patient_name="+encodeURIComponent(activeP.name)+"&prescription="+encodeURIComponent(rx)+"&app_id="+activeP.id);
        });

        function submitNameChange() {
            const name = document.getElementById('new_name_input').value.trim();
            if(!name) return alert("Please enter the new name.");
            const xhr = new XMLHttpRequest();
            xhr.open("POST", "", true);
            xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
            xhr.onload = function() { if(this.responseText.trim() === "success") { alert("Request Sent!"); document.getElementById('new_name_input').value = ""; } };
            xhr.send("action=request_name_change&new_name=" + encodeURIComponent(name));
        }
    </script>
</body>
</html>