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

// Get User Data
$sql_user = "SELECT Name, Email FROM users WHERE ID = '$user_id'";
$res_user = $conn->query($sql_user);
$user_data = $res_user->fetch_assoc();

// PHP Logic: Check for Prescription
$p_name = mysqli_real_escape_string($conn, $user_data['Name']);
$sql_check = "SELECT * FROM doctor_dashboard WHERE patient_name = '$p_name' LIMIT 1";
$res_check = $conn->query($sql_check);
$has_bill = ($res_check && $res_check->num_rows > 0);

// Generate a random Transaction ID for the success screen
$generated_txn_id = "RTN" . strtoupper(bin2hex(random_bytes(4)));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Secure Checkout | Rotary Techno</title>
    <link rel="stylesheet" href="https://rsms.me/inter/inter.css">
    <style>
        :root {
            --bg-dark: #020617;
            --accent-blue: #3b82f6;
            --glass-bg: rgba(15, 23, 42, 0.75);
            --glass-border: rgba(255, 255, 255, 0.08);
            --text-main: #f8fafc;
            --text-dim: #94a3b8;
            --success: #10b981;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }

        body {
            background-color: var(--bg-dark);
            background-image: 
                radial-gradient(at 0% 0%, rgba(59, 130, 246, 0.15) 0px, transparent 50%),
                radial-gradient(at 100% 100%, rgba(30, 41, 59, 0.4) 0px, transparent 50%);
            color: var(--text-main);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .checkout-container {
            width: 100%;
            max-width: 480px;
            background: var(--glass-bg);
            backdrop-filter: blur(40px);
            border: 1px solid var(--glass-border);
            border-radius: 32px;
            padding: 45px;
            box-shadow: 0 50px 100px -20px rgba(0,0,0,0.8);
        }

        .invoice-card {
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 24px;
            padding: 28px;
            margin-bottom: 35px;
        }

        .row { display: flex; justify-content: space-between; margin-bottom: 12px; }
        .row:last-child { margin-bottom: 0; padding-top: 18px; border-top: 1px solid var(--glass-border); margin-top: 18px; }

        .label { color: var(--text-dim); font-size: 11px; font-weight: 700; text-transform: uppercase; }
        .total-value { font-size: 26px; color: var(--accent-blue); font-weight: 900; }

        .pay-now-btn {
            width: 100%;
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            color: white;
            border: none;
            padding: 20px;
            border-radius: 20px;
            font-size: 16px;
            font-weight: 800;
            cursor: pointer;
            text-transform: uppercase;
            box-shadow: 0 20px 40px -10px rgba(37, 99, 235, 0.4);
            transition: 0.3s;
        }

        .pay-now-btn:hover { transform: translateY(-2px); filter: brightness(1.1); }

        /* MODAL STYLING */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(2, 6, 23, 0.9);
            backdrop-filter: blur(15px);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            background: #0f172a;
            width: 90%;
            max-width: 400px;
            padding: 35px;
            border-radius: 28px;
            border: 1px solid var(--glass-border);
            text-align: center;
            position: relative;
        }

        .card-section, .success-section { display: none; margin-top: 10px; }

        .input-group { text-align: left; margin-bottom: 18px; }
        .input-group label { display: block; font-size: 10px; color: var(--text-dim); margin-bottom: 6px; letter-spacing: 1px; }
        .input-group input { 
            width: 100%; background: rgba(255,255,255,0.05); border: 1px solid var(--glass-border);
            padding: 14px; border-radius: 12px; color: white; outline: none; font-size: 14px;
        }
        .input-group input:focus { border-color: var(--accent-blue); }

        .success-icon { font-size: 70px; color: var(--success); margin-bottom: 20px; }
        .close-modal { position: absolute; top: 20px; right: 25px; cursor: pointer; color: var(--text-dim); font-size: 18px; }

    </style>
</head>
<body>

    <div class="checkout-container">
        <div class="checkout-header" style="text-align: center; margin-bottom: 35px;">
            <div style="font-size: 48px; margin-bottom: 15px;">🛡️</div>
            <h1 style="letter-spacing: -1px;">Secure Checkout</h1>
            <p style="opacity: 0.7;">Patient ID #PAT-<?php echo $user_id; ?></p>
        </div>

        <?php if ($has_bill): ?>
            <div class="invoice-card">
                <div class="row">
                    <span class="label">Patient Name</span>
                    <span style="font-weight: 700;"><?php echo htmlspecialchars($user_data['Name']); ?></span>
                </div>
                <div class="row">
                    <span class="label" style="color: #fff;">Grand Total</span>
                    <span class="total-value">₹499.00</span>
                </div>
            </div>

            <button class="pay-now-btn" onclick="openPayment()">Complete Payment</button>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; border: 1px dashed var(--glass-border); border-radius: 20px;">
                <p style="color: var(--text-dim); font-size: 14px;">No Pending Bills to Pay.</p>
            </div>
        <?php endif; ?>

        <a href="patient_dashboard.php" style="display:block; text-align:center; margin-top:25px; color:var(--text-dim); text-decoration:none; font-size: 13px;">← Return to Dashboard</a>
    </div>

    <div id="paymentModal" class="modal-overlay">
        <div class="modal-content">
            <span class="close-modal" onclick="closeModal()">✕</span>
            
            <div id="step-card" class="card-section" style="display: block;">
                <h3 style="margin-bottom: 20px; font-weight: 800;">Debit / Credit Card</h3>
                <div class="input-group">
                    <label>CARD HOLDER NAME</label>
                    <input type="text" placeholder="Full name as on card" required>
                </div>
                <div class="input-group">
                    <label>CARD NUMBER</label>
                    <input type="text" placeholder="0000 0000 0000 0000" maxlength="19" required>
                </div>
                <div style="display:flex; gap:15px;">
                    <div class="input-group" style="flex: 1;">
                        <label>EXPIRY</label>
                        <input type="text" placeholder="MM/YY" maxlength="5" required>
                    </div>
                    <div class="input-group" style="flex: 1;">
                        <label>CVV</label>
                        <input type="password" placeholder="***" maxlength="3" required>
                    </div>
                </div>
                <button class="pay-now-btn" style="padding:15px; font-size: 14px;" onclick="processPayment()">Confirm & Pay ₹499.00</button>
            </div>

            <div id="step-success" class="success-section">
                <div class="success-icon">✓</div>
                <h2 style="color:var(--success); font-weight: 900;">Payment Done!</h2>
                <p style="margin:15px 0; font-size: 15px;">Amount Paid: <b>₹499.00</b></p>
                <p style="font-size:11px; color:var(--text-dim); letter-spacing: 1px;">TXN ID: <span id="display-txn"><?php echo $generated_txn_id; ?></span></p>
                
                <button class="pay-now-btn" style="margin-top:25px; width:100%; background: rgba(255,255,255,0.1); box-shadow: none;" 
                        onclick="finishPayment()">Finish</button>
            </div>
        </div>
    </div>

    <script>
        function openPayment() {
            document.getElementById('paymentModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('paymentModal').style.display = 'none';
            document.getElementById('step-card').style.display = 'block';
            document.getElementById('step-success').style.display = 'none';
        }

        function processPayment() {
            const btn = document.querySelector('#step-card .pay-now-btn');
            btn.innerHTML = "Processing...";
            btn.disabled = true;

            setTimeout(() => {
                document.getElementById('step-card').style.display = 'none';
                document.getElementById('step-success').style.display = 'block';
            }, 1500);
        }

        // Logic to redirect with payment data
        function finishPayment() {
            const txnId = "<?php echo $generated_txn_id; ?>";
            const amount = "499.00";
            // Redirect to dashboard with success flags
            window.location.href = `patient_dashboard.php?payment_status=success&txn_id=${txnId}&amount=${amount}`;
        }
    </script>

</body>
</html>