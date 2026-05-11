<?php
session_start();
include "db_connect.php";

// Redirect if not logged in
if(!isset($_SESSION['staff_name'])){
    header("Location: staff_login.php");
    exit;
}

$s_name = $_SESSION['staff_name'];

// Staff details (Sidebar)
$sql_staff = "SELECT staff_name, role, department FROM staff WHERE staff_name = '$s_name'";
$res_staff = $conn->query($sql_staff);
$row = $res_staff->fetch_assoc();

/** * JOIN LOGIC: 
 * appointments table (a) se Name/Issue.
 * doctor_dashboard table (d) se Prescription status.
 */
$sql_patients = "SELECT a.patient_name, a.message, d.prescription 
                 FROM appointments a 
                 LEFT JOIN doctor_dashboard d ON a.patient_name = d.patient_name 
                 ORDER BY a.id DESC LIMIT 5";
$res_patients = $conn->query($sql_patients);

date_default_timezone_set('Asia/Kolkata');
$hour = date('H');
$greet = ($hour < 12) ? "Good Morning" : (($hour < 17) ? "Good Afternoon" : "Good Evening");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Portal | Rotary Techno Hospital</title>
    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.08);
            --border: rgba(255, 255, 255, 0.12);
            --primary: #3b82f6;
            --accent: #10b981;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0; color: white; min-height: 100vh; padding: 40px 20px;
            background: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(30, 58, 138, 0.5) 0px, transparent 50%),
                radial-gradient(at 100% 0%, rgba(59, 130, 246, 0.3) 0px, transparent 50%),
                radial-gradient(at 50% 100%, rgba(15, 23, 42, 1) 0px, transparent 50%);
        }

        .dashboard-wrapper {
            max-width: 1150px; margin: 0 auto;
            display: grid; grid-template-columns: 320px 1fr; gap: 30px;
        }

        .profile-sidebar, .glass-card {
            background: var(--glass); backdrop-filter: blur(30px);
            border: 1px solid var(--border); border-radius: 30px; padding: 30px;
        }

        .avatar {
            width: 90px; height: 90px; background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            border-radius: 25px; margin: 0 auto 20px;
            display: flex; align-items: center; justify-content: center;
            font-size: 35px; font-weight: 800;
        }

        .patient-item {
            display: flex; align-items: center; justify-content: space-between;
            padding: 15px 0; border-bottom: 1px solid var(--border);
        }

        .badge-waiting {
            color: #f87171; background: rgba(248,113,113,0.1); 
            padding: 5px 12px; border-radius: 8px; font-size: 12px; font-weight: 600;
        }
        .badge-attended {
            color: var(--accent); background: rgba(16,185,129,0.1); 
            padding: 5px 12px; border-radius: 8px; font-size: 12px; font-weight: 600;
        }

        .action-btn {
            background: var(--primary); color: white; text-decoration: none;
            padding: 12px 20px; border-radius: 12px; font-size: 14px; font-weight: 600;
            display: block; text-align: center; margin-top: 10px; transition: 0.3s;
        }
        
        .action-btn.active-rota {
            background: #6366f1;
            box-shadow: 0 0 15px rgba(99, 102, 241, 0.4);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .action-btn.logout { 
            background: rgba(239, 68, 68, 0.15); 
            color: #f87171; 
            border: 1px solid rgba(239, 68, 68, 0.3); 
        }
        .action-btn:hover { transform: translateY(-2px); filter: brightness(1.1); }

        h3 { margin: 0; color: #60a5fa; }
    </style>
</head>
<body>

<div class="dashboard-wrapper">
    <aside class="profile-sidebar" style="text-align: center;">
        <div class="avatar"><?php echo substr($row['staff_name'] ?? 'S', 0, 1); ?></div>
        <h2 style="margin: 10px 0;"><?php echo $row['staff_name']; ?></h2>
        <p style="color: #94a3b8; font-size: 14px; margin-bottom: 25px;"><?php echo $row['role']; ?> | <?php echo $row['department']; ?></p>
        
        <div style="border-top: 1px solid var(--border); padding-top: 20px;">
            <a href="logout.php" class="action-btn logout">Terminate Session</a>
        </div>
    </aside>

    <main style="display: flex; flex-direction: column; gap: 25px;">
        <div class="glass-card">
            <h1><?php echo $greet; ?>, <span style="color: var(--primary);"><?php echo $row['staff_name']; ?></span></h1>
            <p style="color: #94a3b8;">Hospital Management System | Active Duty Tracker</p>
        </div>

        <div style="display: grid; grid-template-columns: 1.2fr 0.8fr; gap: 25px;">
            <div class="glass-card">
                <h3>Active Patient Records</h3>
                <div style="margin-top: 15px;">
                    <?php
                    if($res_patients && $res_patients->num_rows > 0){
                        while($p_row = $res_patients->fetch_assoc()){
                            // Checking prescription in doctor_dashboard table
                            $is_attended = (!empty($p_row['prescription']) && strlen(trim($p_row['prescription'])) > 0);
                            $status = ($is_attended) ? "Attended" : "Waiting";
                            $class = ($is_attended) ? "badge-attended" : "badge-waiting";

                            echo "<div class='patient-item'>
                                    <div>
                                        <div style='font-weight:600;'>{$p_row['patient_name']}</div>
                                        <div style='color: #94a3b8; font-size: 12px;'>Issue: {$p_row['message']}</div>
                                    </div>
                                    <span class='{$class}'>{$status}</span>
                                  </div>";
                        }
                    } else {
                        echo "<p style='color:#94a3b8;'>No records found.</p>";
                    }
                    ?>
                </div>
            </div>

            <div class="glass-card">
                <h3>System Console</h3>
                <p style="font-size: 13px; color: #94a3b8;">Manage shifts and personnel schedules.</p>
                <a href="staff.php" class="action-btn">Full Staff List</a>
                
                <a href="duty_rota.php" class="action-btn active-rota">Duty Rota (Active)</a>
                
                <a href="staff_dashboard.php" class="action-btn" style="background: rgba(255,255,255,0.05); border: 1px solid var(--border);">Sync Dashboard</a>
            </div>
        </div>
    </main>
</div>

</body>
</html>