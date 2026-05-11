<?php
session_start();

// 1. Session Protection
if (!isset($_SESSION['patient_id'])) {
    header("Location: process_patient_login.php");
    exit();
}

$host = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "login_system";

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['patient_id'];

// --- DATA FETCHING (USER PROFILE) ---
$sql_user = "SELECT * FROM users WHERE ID = '$user_id'";
$res_user = $conn->query($sql_user);
$user_data = $res_user->fetch_assoc();

// Dashboard par dikhne wala Name jo hum use karenge
$p_name_display = $user_data['Name']; 
$p_name = mysqli_real_escape_string($conn, $p_name_display);

// ==========================================
// FIXED: PAYMENT STORAGE LOGIC (Mapped to your table structure)
// ==========================================
if (isset($_GET['payment_status']) && $_GET['payment_status'] == 'success') {
    $txn_id = mysqli_real_escape_string($conn, $_GET['txn_id']);
    $amount = mysqli_real_escape_string($conn, $_GET['amount']);
    
    // Check if this transaction already exists to avoid duplicates
    $check_dup = "SELECT id FROM payments WHERE txn_id = '$txn_id'";
    $res_dup = $conn->query($check_dup);
    
    if ($res_dup->num_rows == 0) {
        // Query modified to match your columns: patient_id, amount, txn_id, status, patient_name
        $sql_save_pay = "INSERT INTO payments (patient_id, amount, txn_id, status, patient_name) 
                         VALUES ('$user_id', '$amount', '$txn_id', 'Success', '$p_name')";
        $conn->query($sql_save_pay);
    }
}
// ==========================================

// 1. Last Visit Date
$sql_last_app = "SELECT app_date FROM appointments WHERE patient_name = '$p_name' AND app_date < CURDATE() ORDER BY app_date DESC LIMIT 1";
$res_last_app = $conn->query($sql_last_app);
$last_date = ($res_last_app && $res_last_app->num_rows > 0) ? $res_last_app->fetch_assoc()['app_date'] : "No Past Records";

// 2. Next Visit
$sql_next = "SELECT d.name AS doctor_full_name, appt.app_date, appt.app_time, appt.message 
             FROM appointments appt
             JOIN doctors d ON appt.doctor_id = d.doctor_id
             WHERE appt.patient_name = '$p_name' AND appt.app_date >= CURDATE() 
             ORDER BY appt.app_date ASC, appt.app_time ASC LIMIT 1";
$res_next = $conn->query($sql_next);
$next_visit = ($res_next && $res_next->num_rows > 0) ? $res_next->fetch_assoc() : null;

// 3. Medical Records
$sql_records = "SELECT doctor_name, prescription, created_at FROM doctor_dashboard WHERE patient_name = '$p_name' ORDER BY created_at DESC";
$res_records = $conn->query($sql_records);

// 4. Payment History
$sql_payments = "SELECT amount, txn_id, status, created_at FROM payments WHERE patient_name = '$p_name' ORDER BY created_at DESC";
$res_payments = $conn->query($sql_payments);

// --- PAYMENT STATUS CHECK (For Dashboard Badge) ---
$sql_check_payment = "SELECT id FROM payments WHERE patient_name = '$p_name' AND status = 'Success' LIMIT 1";
$res_check = $conn->query($sql_check_payment);
$has_paid = ($res_check && $res_check->num_rows > 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Patient Hub | Rotary Techno</title>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <style>
        :root {
            --bg-dark: #020617;
            --accent-glow: #3b82f6;
            --glass-bg: rgba(15, 23, 42, 0.75);
            --glass-border: rgba(255, 255, 255, 0.1);
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --success: #10b981;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }
        
        body { 
            background: 
                linear-gradient(rgba(2, 6, 23, 0.8), rgba(2, 6, 23, 0.9)), 
                url('https://images.unsplash.com/photo-1579154276502-7bc246380039?q=80&w=2070') no-repeat center center fixed;
            background-size: cover;
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            overflow-x: hidden;
        }

        .sidebar { 
            width: 280px; 
            background: rgba(2, 6, 23, 0.8); 
            backdrop-filter: blur(25px);
            border-right: 1px solid var(--glass-border);
            position: fixed; 
            height: 100vh; 
            padding: 40px 20px; 
            display: flex; 
            flex-direction: column;
            z-index: 100;
        }
        
        .sidebar-brand { 
            font-size: 22px; 
            font-weight: 900; 
            letter-spacing: 2px; 
            margin-bottom: 50px; 
            text-align: center;
            color: #fff;
            text-shadow: 0 0 15px var(--accent-glow);
        }

        .nav-link { 
            padding: 16px 20px; 
            border-radius: 12px; 
            margin-bottom: 12px; 
            cursor: pointer; 
            font-weight: 600; 
            color: var(--text-dim); 
            transition: 0.3s; 
            text-decoration: none; 
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .nav-link:hover { background: rgba(255,255,255,0.05); color: white; transform: translateX(5px); }
        .nav-link.active { background: var(--accent-glow); color: white; box-shadow: 0 0 20px rgba(59, 130, 246, 0.4); }

        .main-content { margin-left: 280px; flex: 1; padding: 40px 60px; }
        
        .header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; }
        .header h1 { font-size: 32px; font-weight: 900; letter-spacing: -1px; }
        
        .uid-badge { 
            background: rgba(255,255,255,0.05); 
            border: 1px solid var(--glass-border);
            padding: 10px 20px; border-radius: 50px; font-size: 12px; font-weight: 700; color: var(--accent-glow);
        }

        .action-card {
            background: linear-gradient(135deg, rgba(59, 130, 246, 0.4), rgba(30, 41, 59, 0.6));
            backdrop-filter: blur(10px);
            padding: 40px; 
            border-radius: 24px; 
            margin-bottom: 40px; 
            display: flex; 
            justify-content: space-between; 
            align-items: center;
            border: 1px solid var(--glass-border);
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .pay-btn { 
            background: white; color: #1e40af; padding: 16px 32px; border-radius: 12px; 
            text-decoration: none; font-weight: 800; transition: 0.3s;
        }
        .pay-btn:hover { transform: translateY(-5px); box-shadow: 0 10px 25px rgba(255,255,255,0.2); }

        .pay-btn.disabled {
            background: var(--success);
            color: white;
            cursor: default;
            pointer-events: none;
            box-shadow: none;
        }

        .stats-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 40px; }
        .stat-card {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            padding: 30px; 
            border-radius: 20px; 
            border: 1px solid var(--glass-border);
            cursor: pointer; 
            transition: 0.3s;
        }
        .stat-card:hover { 
            background: rgba(255,255,255,0.1); 
            border-color: var(--accent-glow); 
            transform: translateY(-8px); 
        }
        .stat-card label { font-size: 10px; font-weight: 800; color: var(--text-dim); text-transform: uppercase; letter-spacing: 1px; }
        .stat-card h3 { font-size: 20px; margin-top: 10px; font-weight: 800; color: #fff; }

        #history-box, #upcoming-box, #profile-box, #payment-box {
            display: none; 
            background: rgba(15, 23, 42, 0.95); 
            backdrop-filter: blur(20px);
            border: 1px solid var(--glass-border);
            border-radius: 24px; 
            padding: 40px; 
            margin-top: 30px; 
            box-shadow: 0 30px 60px rgba(0,0,0,0.6);
            animation: slideUp 0.4s ease;
        }
        @keyframes slideUp { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        .data-table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        .data-table th { text-align: left; padding: 15px; color: var(--text-dim); border-bottom: 1px solid var(--glass-border); font-size: 12px; text-transform: uppercase; }
        .data-table td { padding: 20px 15px; border-bottom: 1px solid rgba(255,255,255,0.05); font-size: 14px; color: #cbd5e1; }
        
        .close-btn { background: rgba(255,255,255,0.1); color: white; border: none; padding: 10px 20px; border-radius: 10px; cursor: pointer; font-weight: 700; transition: 0.3s; }
        .close-btn:hover { background: #ef4444; }

        .logout-btn { background: #ef4444; color: white; padding: 18px; border-radius: 14px; text-align: center; text-decoration: none; font-weight: 800; margin-top: auto; transition: 0.3s; }
        .logout-btn:hover { background: #dc2626; transform: scale(1.02); }

        .profile-card-item { padding: 25px; background: rgba(255,255,255,0.03); border-radius: 18px; border: 1px solid var(--glass-border); }
    </style>
</head>
<body>

    <aside class="sidebar">
        <div class="sidebar-brand">✚ ROTARY TECHNO</div>
        <nav style="flex: 1;">
            <a href="#" class="nav-link active" onclick="location.reload()">📊 Dashboard</a>
            <a href="#" class="nav-link" onclick="toggleBox('history-box')">📜 Records</a>
            <a href="#" class="nav-link" onclick="toggleBox('payment-box')">💰 Payments</a>
            <a href="#" class="nav-link" onclick="toggleBox('profile-box')">👤 Profile</a>
        </nav>
        <a href="logout.php" class="logout-btn">SECURE LOGOUT</a>
    </aside>

    <main class="main-content">
        <div class="header">
            <div>
                <h1>Portal Control</h1>
                <p style="color: var(--text-dim);">Authorized Access: <b><?php echo htmlspecialchars($p_name_display); ?></b></p>
            </div>
            <div class="uid-badge">#PATIENT-<?php echo $user_id; ?></div>
        </div>

        <div class="action-card">
            <div>
                <h2 style="font-size: 26px; font-weight: 900;">Billing & Invoices</h2>
                <?php if($has_paid): ?>
                    <p style="color: #fff; font-weight: 700; margin-top: 5px;">✅ You have already settled your dues. Reports are unlocked.</p>
                <?php else: ?>
                    <p style="opacity: 0.8; margin-top: 5px;">Settle pending invoices to download your laboratory reports.</p>
                <?php endif; ?>
            </div>

            <?php if($has_paid): ?>
                <span class="pay-btn disabled">PAID ✓</span>
            <?php else: ?>
                <a href="payment_gateway.php" class="pay-btn">PAY NOW &rarr;</a>
            <?php endif; ?>
        </div>

        <div class="stats-grid">
            <div class="stat-card" onclick="toggleBox('history-box')">
                <label>Last Consult</label>
                <h3 style="color: var(--accent-glow);"><?php echo ($last_date != "No Past Records") ? date('d M, Y', strtotime($last_date)) : $last_date; ?></h3>
            </div>

            <div class="stat-card" onclick="toggleBox('upcoming-box')">
                <label>Next Visit</label>
                <h3><?php echo $next_visit ? date('d M, Y', strtotime($next_visit['app_date'])) : "No Sessions"; ?></h3>
                <?php if($next_visit): ?>
                    <p style="font-size: 12px; color: var(--success); margin-top: 8px; font-weight: 700;">
                        Dr. <?php echo htmlspecialchars($next_visit['doctor_full_name']); ?>
                    </p>
                <?php endif; ?>
            </div>

            <div class="stat-card" onclick="toggleBox('payment-box')">
                <label>Billing Status</label>
                <h3 style="color: <?php echo $has_paid ? 'var(--success)' : '#f59e0b'; ?>;">
                    <?php echo $has_paid ? 'Paid ✓' : 'Pending'; ?>
                </h3>
            </div>
        </div>

        <div id="payment-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-weight: 900; color: var(--success);">Payment History</h2>
                <button onclick="toggleBox('payment-box')" class="close-btn">✕ Close</button>
            </div>
            <table class="data-table">
                <thead><tr><th>Date</th><th>Transaction ID</th><th>Amount</th><th>Status</th></tr></thead>
                <tbody>
                    <?php if ($res_payments && $res_payments->num_rows > 0): ?>
                        <?php while($pay = $res_payments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('d M, Y', strtotime($pay['created_at'])); ?></td>
                                <td style="font-family: monospace; color: var(--accent-glow); font-weight: 700;"><?php echo $pay['txn_id']; ?></td>
                                <td style="font-weight: 800; color: #fff;">₹<?php echo number_format($pay['amount'], 2); ?></td>
                                <td style="color: var(--success); font-weight: 700;"><?php echo $pay['status']; ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4" style="text-align: center; color: var(--text-dim); padding: 50px;">No transaction history found for <b><?php echo htmlspecialchars($p_name_display); ?></b>.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="profile-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                <h2 style="font-weight: 900;">Patient Profile</h2>
                <button onclick="toggleBox('profile-box')" class="close-btn">✕ Close</button>
            </div>
            <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                <div class="profile-card-item">
                    <label style="font-size: 10px; color: var(--text-dim);">FULL NAME</label>
                    <p style="font-weight: 700; font-size: 18px; margin-top: 5px;"><?php echo htmlspecialchars($p_name_display); ?></p>
                </div>
                <div class="profile-card-item">
                    <label style="font-size: 10px; color: var(--text-dim);">EMAIL ADDRESS</label>
                    <p style="font-weight: 700; font-size: 18px; margin-top: 5px;"><?php echo htmlspecialchars($user_data['Email'] ?? 'N/A'); ?></p>
                </div>
                <div class="profile-card-item">
                    <label style="font-size: 10px; color: var(--text-dim);">MOBILE NO.</label>
                    <p style="font-weight: 700; font-size: 18px; margin-top: 5px;"><?php echo htmlspecialchars($user_data['mobile'] ?? 'N/A'); ?></p>
                </div>
                <div class="profile-card-item">
                    <label style="font-size: 10px; color: var(--text-dim);">DOB</label>
                    <p style="font-weight: 700; font-size: 18px; margin-top: 5px;">
                        <?php echo !empty($user_data['dob']) ? date('d F, Y', strtotime($user_data['dob'])) : 'N/A'; ?>
                    </p>
                </div>
            </div>
        </div>

        <div id="history-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-weight: 900;">Consultation History</h2>
                <button onclick="toggleBox('history-box')" class="close-btn">✕ Close</button>
            </div>
            <table class="data-table">
                <thead><tr><th>Date</th><th>Physician</th><th>Observation</th></tr></thead>
                <tbody>
                    <?php if ($res_records && $res_records->num_rows > 0): ?>
                        <?php while($row = $res_records->fetch_assoc()): ?>
                            <tr>
                                <td style="color: var(--accent-glow); font-weight: 700;"><?php echo date('d M, Y', strtotime($row['created_at'])); ?></td>
                                <td style="font-weight: 800; color: #fff;">Dr. <?php echo htmlspecialchars($row['doctor_name']); ?></td>
                                <td style="color: #cbd5e1;"><?php echo nl2br(htmlspecialchars($row['prescription'])); ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="3" style="text-align: center; color: var(--text-dim); padding: 50px;">No medical records found for this patient.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div id="upcoming-box">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-weight: 900; color: var(--accent-glow);">Next Appointment</h2>
                <button onclick="toggleBox('upcoming-box')" class="close-btn">✕ Close</button>
            </div>
            <?php if($next_visit): ?>
                <div style="padding: 30px; background: rgba(255,255,255,0.02); border-radius: 20px; border: 1px solid var(--glass-border);">
                    <h3 style="font-size: 22px;">Meeting with Dr. <?php echo htmlspecialchars($next_visit['doctor_full_name']); ?></h3>
                    <p style="margin-top: 15px;"><b>📅 Date:</b> <?php echo date('l, d F Y', strtotime($next_visit['app_date'])); ?></p>
                    <p style="margin-top: 5px;"><b>⏰ Time:</b> <?php echo !empty($next_visit['app_time']) ? date('h:i A', strtotime($next_visit['app_time'])) : "TBD"; ?></p>
                    <div style="margin-top: 20px; padding: 15px; background: rgba(0,0,0,0.3); border-radius: 12px; color: #cbd5e1;">
                        <p style="font-size: 11px; font-weight: 800; color: var(--text-dim); margin-bottom: 5px;">NOTE</p>
                        <?php echo !empty($next_visit['message']) ? htmlspecialchars($next_visit['message']) : "Regular follow-up."; ?>
                    </div>
                </div>
            <?php else: ?>
                <p style="text-align: center; padding: 40px; color: var(--text-dim);">No upcoming sessions scheduled.</p>
            <?php endif; ?>
        </div>
    </main>

    <script>
        function toggleBox(id) {
            const boxes = ['history-box', 'upcoming-box', 'profile-box', 'payment-box'];
            const target = document.getElementById(id);
            const isOpen = target.style.display === 'block';
            boxes.forEach(b => document.getElementById(b).style.display = 'none');
            if (!isOpen) {
                target.style.display = 'block';
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }
    </script>
</body>
</html>