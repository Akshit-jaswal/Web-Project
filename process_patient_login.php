<?php
session_start();
$host = "localhost";
$db_user = "root"; 
$db_pass = ""; 
$db_name = "login_system"; 

$conn = new mysqli($host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$error_msg = ""; // Error message store karne ke liye variable

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $input_user = mysqli_real_escape_string($conn, $_POST['username']);
    $input_pass = $_POST['password']; 

    $sql = "SELECT * FROM users WHERE Email='$input_user'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $hashed_password = $row['Password']; 

        if (password_verify($input_pass, $hashed_password)) {
            $_SESSION['patient_user'] = $row['Name'];
            $_SESSION['patient_id'] = $row['ID'];
            header("Location: dashboard.php"); 
            exit();
        } else {
            $error_msg = "Invalid Password! Please try again.";
        }
    } else {
        // Browser alert ki jagah variable set kiya
        $error_msg = "User Not Registered! Please create an account.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient Portal | Rotary Techno Hospital</title>
<link rel="stylesheet" href="https://rsms.me/inter/inter.css">
<style>
:root {
  --brand-dark: #0f172a;
  --royal-blue: #002366; 
  --brand-accent: #2563eb;
  --white: #ffffff;
  --glass-heavy: rgba(255, 255, 255, 0.1);
  --glass-gloss: rgba(255, 255, 255, 0.2);
}

/* --- CUSTOM MESSAGE BOX CSS --- */
#customAlert {
  display: <?php echo !empty($error_msg) ? 'flex' : 'none'; ?>;
  position: fixed;
  top: 0; left: 0; width: 100%; height: 100%;
  background: rgba(15, 23, 42, 0.7);
  backdrop-filter: blur(8px);
  z-index: 10000;
  align-items: center;
  justify-content: center;
}
.alert-content {
  background: white;
  padding: 30px;
  border-radius: 20px;
  width: 350px;
  text-align: center;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
  border: 1px solid #e2e8f0;
}
.alert-content h3 { color: #ef4444; margin-bottom: 10px; font-size: 18px; }
.alert-content p { color: #64748b; font-size: 14px; margin-bottom: 20px; }
.close-alert-btn {
  background: var(--royal-blue);
  color: white;
  border: none;
  padding: 10px 25px;
  border-radius: 8px;
  font-weight: 700;
  cursor: pointer;
  text-transform: uppercase;
  font-size: 12px;
}
/* --- END CUSTOM CSS --- */

* { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }

body {
  height: 100vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  overflow: hidden;
  position: relative;
}

body::before {
  content: "";
  position: absolute;
  top: 0; left: 0; width: 100%; height: 100%;
  background: url('https://images.unsplash.com/photo-1576091160550-2173bdb999ef?q=80&w=2000&auto=format&fit=crop') center/cover;
  z-index: -2;
}

body::after {
  content: "";
  position: absolute;
  top: 0; left: 0; width: 100%; height: 100%;
  background: linear-gradient(rgba(10, 20, 50, 0.6), rgba(0, 35, 102, 0.3)); 
  backdrop-filter: blur(40px);
  z-index: -1;
}

.main-wrapper {
  display: flex;
  width: 100%;
  max-width: 1050px;
  height: 600px;
  background: var(--glass-heavy);
  border-radius: 30px;
  border: 1px solid rgba(255, 255, 255, 0.25);
  box-shadow: 0 40px 120px rgba(0, 0, 0, 0.5);
  overflow: hidden;
  position: relative;
}

.info-panel {
  flex: 1;
  background: rgba(0, 35, 102, 0.4);
  padding: 50px;
  color: white;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.login-panel {
  flex: 1.1;
  background: rgba(255, 255, 255, 0.98);
  padding: 60px;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.brand-logo { color: var(--royal-blue); font-size: 14px; font-weight: 900; text-transform: uppercase; letter-spacing: 4px; margin-bottom: 25px; }
h2 { color: var(--brand-dark); font-size: 28px; font-weight: 900; margin-bottom: 8px; }
.sub-text { color: #64748b; font-size: 14px; margin-bottom: 40px; }

.form-group { margin-bottom: 22px; text-align: left; }
label { display: block; font-size: 11px; font-weight: 800; color: var(--brand-dark); margin-bottom: 8px; text-transform: uppercase; }

input {
  width: 100%;
  padding: 15px 18px;
  border-radius: 10px;
  border: 1.5px solid #cbd5e1;
  font-size: 15px;
  outline: none;
  background: #fdfdfd;
}

input:focus {
  border-color: var(--brand-accent);
  background: #fff;
}

.login-btn {
  width: 100%;
  background: var(--royal-blue);
  color: white;
  padding: 16px;
  border: none;
  border-radius: 10px;
  font-size: 15px;
  font-weight: 800;
  cursor: pointer;
  text-transform: uppercase;
}

.footer-links { margin-top: 30px; font-size: 14px; color: #64748b; text-align: center; }
.footer-links a { color: var(--brand-accent); text-decoration: none; font-weight: 700; }
.back-home { margin-top: 25px; font-size: 11px; text-decoration: none; color: #94a3b8; font-weight: 800; text-transform: uppercase; text-align: center; display: block; }

@media (max-width: 900px) { .info-panel { display: none; } .main-wrapper { max-width: 450px; height: auto; } }
</style>
</head>
<body>

  <div id="customAlert">
      <div class="alert-content">
          <h3>Alert!</h3>
          <p id="alertMsg"><?php echo $error_msg; ?></p>
          <button class="close-alert-btn" onclick="document.getElementById('customAlert').style.display='none'">Dismiss</button>
      </div>
  </div>

  <div class="main-wrapper">
    <div class="info-panel">
      <h3>Digital Care</h3>
      <p>Unified secure portal for Shimla citizens.</p>
      <ul style="list-style:none; margin-top:20px; color:#e2e8f0; font-size:14px;">
        <li style="margin-bottom:15px;">✦ Instant Lab Reports</li>
        <li style="margin-bottom:15px;">✦ Doctor Booking</li>
        <li style="margin-bottom:15px;">✦ Pharmacy History</li>
      </ul>
    </div>

    <div class="login-panel">
      <span class="brand-logo">Rotary Techno</span>
      <h2>Patient Login</h2>
      <p class="sub-text">Enter your credentials to manage your health.</p>

      <form action="" method="POST">
        <div class="form-group">
          <label>Patient Email</label>
          <input type="text" name="username" placeholder="Enter your email" autocomplete="username" required>
        </div>
        
        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
        </div>

        <button type="submit" class="login-btn">Secure Login</button>
      </form>

      <div class="footer-links">
        New Patient? <a href="register.php">Register Now</a>
      </div>
      
      <a href="main.html" class="back-home">← Back to Homepage</a>
    </div>
  </div>

</body>
</html>