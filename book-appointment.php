<?php
session_start();

// --- DATABASE CONNECTION ---
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "login_system"; 

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Check session
$session_email = $_SESSION['user_email'] ?? $_SESSION['email'] ?? null;

// REDIRECT IF NO SESSION
if (!$session_email) {
    header("Location: login.php");
    exit();
}

// Default empty values
$p_name = "";
$p_age = "";
$p_gender = "";
$p_phone = "";
$is_registered = false;

$email = $conn->real_escape_string($session_email);
$sql = "SELECT Name, dob, gender, mobile FROM users WHERE Email = '$email' LIMIT 1";
$result = $conn->query($sql);

// REDIRECT IF USER NOT IN DB
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    
    $p_name = $row['Name'] ?? "";
    $p_gender = $row['gender'] ?? "";
    $p_phone = $row['mobile'] ?? "";

    if (!empty($row['dob'])) {
        $birthDate = new DateTime($row['dob']);
        $today = new DateTime('today');
        $p_age = $birthDate->diff($today)->y;
    }

    if (!empty($p_name)) {
        $is_registered = true;
    }
} else {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Professional Appointment Booking | Rotary Techno Hospital</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
    --brand-dark: #0f172a;
    --royal-blue: #1e293b; 
    --brand-accent: #2563eb;
    --error-red: #ef4444;
    --glass-bg: rgba(255, 255, 255, 0.1);
    --glass-card: rgba(255, 255, 255, 0.9);
}

* { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 40px 20px;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #002366 100%);
}

.master-wrapper {
    display: flex; width: 100%; max-width: 1100px; 
    background: var(--glass-bg);
    backdrop-filter: blur(25px); 
    border-radius: 30px; 
    border: 1px solid rgba(255, 255, 255, 0.15);
    box-shadow: 0 40px 100px rgba(0,0,0,0.6); 
    overflow: hidden;
}

.info-panel {
    flex: 1; padding: 60px; 
    background: rgba(255, 255, 255, 0.05); 
    color: white;
    display: flex; flex-direction: column; justify-content: center; 
    border-right: 1px solid rgba(255, 255, 255, 0.1);
}

.info-panel h3 { font-size: 36px; font-weight: 800; margin-bottom: 20px; }
.info-panel p { font-size: 16px; opacity: 0.8; margin-bottom: 30px; line-height: 1.6; }
.feature-item { display: flex; align-items: center; gap: 12px; margin-bottom: 15px; font-size: 14px; }
.feature-item span { color: #3b82f6; font-weight: 900; }

.form-pane { flex: 1.2; padding: 50px 60px; background: var(--glass-card); position: relative; }

#error-box {
    display: none;
    background: #fef2f2;
    border: 1px solid #fee2e2;
    color: var(--error-red);
    padding: 12px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 20px;
    text-align: center;
}

.form-header h2 { color: #0f172a; font-size: 26px; font-weight: 800; text-transform: uppercase; }
.form-header p { color: #64748b; margin-bottom: 25px; font-size: 14px; }
.form-group { margin-bottom: 18px; }
label { display: block; font-size: 11px; font-weight: 800; color: #475569; margin-bottom: 6px; text-transform: uppercase; }

input, select, textarea { 
    width: 100%; padding: 13px 16px; border-radius: 12px; 
    border: 1px solid #cbd5e1; font-size: 14px; outline: none; background: #fff;
}

textarea { resize: none; height: 70px; }

.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.btn-container { display: grid; grid-template-columns: 1.5fr 1fr; gap: 12px; margin-top: 20px; }

.submit-btn {
    background: var(--brand-accent); color: white; border: none; padding: 16px;
    font-size: 14px; font-weight: 800; border-radius: 12px; cursor: pointer; text-transform: uppercase;
}
.clear-btn {
    background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; padding: 16px;
    font-size: 14px; font-weight: 800; border-radius: 12px; cursor: pointer; text-transform: uppercase;
}

.footer-links { display: flex; justify-content: space-between; margin-top: 25px; }
.back-link, .login-link { text-decoration: none; color: #64748b; font-size: 13px; font-weight: 600; transition: 0.3s; }
.login-link:hover, .back-link:hover { color: var(--brand-accent); }
</style>
</head>
<body>

<div class="master-wrapper">
    <div class="info-panel">
        <h3>Trusted Care, <br>Modern Science.</h3>
        <p>Providing high-tech medical solutions with Shimla's most experienced specialists.</p>
        <div class="feature-item"><span>●</span> 24/7 Emergency Response</div>
        <div class="feature-item"><span>●</span> Digital Health Records</div>
        <div class="feature-item"><span>●</span> ISO Certified Standards</div>
    </div>

    <div class="form-pane">
        <div id="error-box">User data not found. Please fill manually.</div>

        <div class="form-header">
            <h2>Book Appointment</h2>
            <p>Review and confirm your scheduling details.</p>
        </div>

        <form action="process-appointment.php" method="POST" id="appointmentForm" onsubmit="return validateSubmission()">
            
            <div class="form-group">
                <label>Patient Full Name</label>
                <input type="text" name="patient_name" id="p_name" value="<?php echo htmlspecialchars($p_name); ?>" required <?php echo ($is_registered) ? 'readonly' : ''; ?>>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Calculated Age</label>
                    <input type="number" name="age" id="p_age" value="<?php echo htmlspecialchars($p_age); ?>" required <?php echo ($is_registered) ? 'readonly' : ''; ?>>
                </div>
                <div class="form-group">
                    <label>Gender</label>
                    <select id="p_gender_ui" required <?php echo ($is_registered) ? 'disabled' : ''; ?> onchange="updateHiddenGender(this.value)">
                        <option value="">Select Gender</option>
                        <option value="Male" <?php if($p_gender == 'Male') echo 'selected'; ?>>Male</option>
                        <option value="Female" <?php if($p_gender == 'Female') echo 'selected'; ?>>Female</option>
                    </select>
                    <input type="hidden" name="gender" id="hidden_gender" value="<?php echo htmlspecialchars($p_gender); ?>">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Mobile Number</label>
                    <input type="tel" name="phone" id="p_phone" value="<?php echo htmlspecialchars($p_phone); ?>" required>
                </div>
                <div class="form-group">
                    <label>Specialty</label>
                    <select name="department" id="p_dept" required>
                        <option value="general">General Medicine</option>
                        <option value="cardiology">Cardiology</option>
                        <option value="orthopedics">Orthopedics</option>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Reason for Appointment (Message)</label>
                <textarea name="message" id="p_message" placeholder="Describe your health concern..." required></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Preferred Date</label>
                    <input type="date" name="app_date" id="p_date" required min="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="form-group">
                    <label>Preferred Time</label>
                    <input type="time" name="app_time" id="p_time" required>
                </div>
            </div>

            <div class="btn-container">
                <button type="submit" class="submit-btn">Confirm Appointment</button>
                <button type="button" class="clear-btn" onclick="hardClearForm()">Clear Form</button>
            </div>
            
            <div class="footer-links">
                <a href="main.html" class="back-link">← Return to Portal</a>
                <a href="login.php" class="login-link">Login</a>
            </div>
        </form>
    </div>
</div>

<script>
const db_is_reg = <?php echo ($is_registered) ? 'true' : 'false'; ?>;
const db_name = "<?php echo $p_name; ?>";
const db_age = "<?php echo $p_age; ?>";

function updateHiddenGender(val) {
    document.getElementById("hidden_gender").value = val;
}

function hardClearForm() {
    const fields = ["p_name", "p_age", "p_phone", "p_message", "p_date", "p_time", "hidden_gender"];
    fields.forEach(f => {
        const el = document.getElementById(f);
        if(el) el.value = "";
    });
    
    document.getElementById("p_name").readOnly = false;
    document.getElementById("p_age").readOnly = false;
    
    const genderSelect = document.getElementById("p_gender_ui");
    genderSelect.disabled = false;
    genderSelect.selectedIndex = 0;
    
    document.getElementById("error-box").style.display = "none";
}

function validateSubmission() {
    if (db_is_reg) {
        const curName = document.getElementById("p_name").value;
        const curAge = document.getElementById("p_age").value;
        
        if (curName !== db_name || curAge != db_age) {
            const err = document.getElementById("error-box");
            err.style.display = "block";
            err.innerHTML = "Profile mismatch detected. Please reset form or login again.";
            window.scrollTo(0,0);
            return false;
        }
    }
    return true;
}
</script>

</body>
</html>