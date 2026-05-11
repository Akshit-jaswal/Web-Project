<?php
session_start();
include "db_connect.php";

if(!isset($_SESSION['staff_name'])){
    header("Location: staff_login.php");
    exit;
}

// Fetch Staff Duty List
$sql_rota = "SELECT staff_name, role, department, shift_time FROM staff ORDER BY department ASC";
$res_rota = $conn->query($sql_rota);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Duty Rota | Rotary Techno Hospital</title>
    <style>
        :root {
            --glass: rgba(255, 255, 255, 0.08);
            --border: rgba(255, 255, 255, 0.12);
            --primary: #3b82f6;
            --accent: #10b981;
        }

        body {
            font-family: 'Inter', sans-serif;
            margin: 0; color: white; 
            min-height: 100vh; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            background: #0f172a;
            background-image: 
                radial-gradient(at 0% 0%, rgba(30, 58, 138, 0.4) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(15, 23, 42, 1) 0px, transparent 50%);
            overflow-x: hidden;
        }

        /* Layout for 3 Columns */
        .page-container {
            display: grid;
            grid-template-columns: 250px 1fr 250px;
            gap: 30px;
            width: 95%;
            max-width: 1400px;
            align-items: center;
        }

        .info-card {
            background: var(--glass);
            backdrop-filter: blur(20px);
            border: 1px solid var(--border);
            border-radius: 25px;
            padding: 20px;
            font-size: 13px;
            line-height: 1.6;
            color: #cbd5e1;
            animation: fadeIn 1s ease-out;
        }

        .rota-card {
            background: var(--glass);
            backdrop-filter: blur(30px);
            border-radius: 40px;
            border: 1px solid var(--border);
            padding: 40px;
            box-shadow: 0 25px 50px rgba(0,0,0,0.4);
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .header-section {
            display: flex; justify-content: space-between; align-items: center;
            margin-bottom: 30px; border-bottom: 1px solid var(--border); padding-bottom: 20px;
        }

        .back-btn {
            text-decoration: none; color: white; background: rgba(255,255,255,0.05);
            padding: 8px 15px; border-radius: 12px; font-size: 13px; font-weight: 600;
            border: 1px solid var(--border); transition: 0.3s;
        }
        .back-btn:hover { background: var(--primary); transform: translateX(-3px); }

        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; color: #60a5fa; padding: 12px; font-size: 12px; text-transform: uppercase; }
        td { padding: 15px 12px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 14px; }
        
        .dept-badge {
            background: rgba(16, 185, 129, 0.15); color: var(--accent);
            padding: 4px 10px; border-radius: 8px; font-size: 11px; font-weight: 700;
        }

        h4 { color: var(--primary); margin-top: 0; margin-bottom: 10px; text-transform: uppercase; font-size: 14px; letter-spacing: 1px;}
        ul { padding-left: 18px; margin: 0; }
        li { margin-bottom: 8px; }

    </style>
</head>
<body>

<div class="page-container">
    
    <aside class="info-card">
        <h4>Nursing Ethics</h4>
        <ul>
            <li><b>Patient First:</b> Primary duty is to the health and safety of the patient.</li>
            <li><b>Vitals Check:</b> Nurses must monitor vitals every 4 hours for ICU.</li>
            <li><b>Compassion:</b> Treat every patient with dignity and respect.</li>
        </ul>
    </aside>

    <main class="rota-card">
        <div class="header-section">
            <div>
                <h2 style="margin:0; font-size: 26px;">Staff Duty Rota</h2>
                <p style="color: #94a3b8; margin: 5px 0 0; font-size: 14px;">Real-time Shift Assignments</p>
            </div>
            <a href="staff_dashboard.php" class="back-btn">← Back</a>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Staff Name</th>
                    <th>Role</th>
                    <th>Department</th>
                    <th>Shift</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                if($res_rota && $res_rota->num_rows > 0) {
                    while($row = $res_rota->fetch_assoc()): 
                ?>
                <tr>
                    <td style="font-weight:600;"><?php echo $row['staff_name']; ?></td>
                    <td style="color: #cbd5e1;"><?php echo $row['role']; ?></td>
                    <td><span class="dept-badge"><?php echo $row['department']; ?></span></td>
                    <td style="color: #94a3b8; font-size: 13px;">
                        <?php echo !empty($row['shift_time']) ? $row['shift_time'] : '09:00 AM - 05:00 PM'; ?>
                    </td>
                </tr>
                <?php 
                    endwhile; 
                } else {
                    echo "<tr><td colspan='4' style='text-align:center;'>No records found.</td></tr>";
                }
                ?>
            </tbody>
        </table>
    </main>

    <aside class="info-card">
        <h4>Shift Protocol</h4>
        <ul>
            <li><b>Handover:</b> 15 mins early arrival is mandatory for shift handover.</li>
            <li><b>Apparel:</b> Clean scrub and ID badge must be worn at all times.</li>
            <li><b>Emergency:</b> Direct all code blue calls to the head nurse.</li>
        </ul>
    </aside>

</div>

</body>
</html>