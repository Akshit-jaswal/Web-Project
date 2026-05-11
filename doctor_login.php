<?php
ob_start();
session_start();
include "db_connect.php";

error_reporting(E_ALL);
ini_set('display_errors', 1);

$error = "";

if(isset($_POST['login'])){
    $doctor_id = (int)trim($_POST['doctor_id']);
    $password  = trim($_POST['password']);

    $stmt = $conn->prepare("SELECT doctor_id, name, password FROM doctors WHERE doctor_id = ?");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows === 1){
        $doctor = $result->fetch_assoc();
        if (password_verify($password, $doctor['password']) || $password === $doctor['password']){
            $_SESSION['doctor_id']   = $doctor['doctor_id'];
            $_SESSION['doctor_name'] = $doctor['name'];
            header("Location: doctor_dashboard.php");
            exit;
        } else {
            $error = "Invalid Password";
        }
    } else {
        $error = "Doctor ID not found";
    }
}
ob_end_flush();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Doctor Gateway | Rotary Techno Hospital</title>
<link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;800&display=swap" rel="stylesheet">
<style>
:root {
    --brand-blue: #2563eb;
    --dark-bg: #020617;
    --glass-blue: rgba(30, 64, 175, 0.2); 
    --glass-border: rgba(255, 255, 255, 0.1);
}

* { box-sizing: border-box; font-family: 'Outfit', sans-serif; transition: all 0.3s ease; }

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    /* Specific Doctor/Medical Device Background */
    background: linear-gradient(135deg, rgba(15, 23, 42, 0.85), rgba(30, 64, 175, 0.7)), 
                url('https://images.unsplash.com/photo-1576091160550-2173dba999ef?auto=format&fit=crop&q=80&w=2000');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    overflow-x: hidden;
    padding: 20px;
}

.portal-wrapper {
    display: flex;
    max-width: 1000px;
    width: 100%;
    background: rgba(255, 255, 255, 0.05);
    backdrop-filter: blur(25px);
    border: 1px solid var(--glass-border);
    border-radius: 40px;
    overflow: hidden;
    box-shadow: 0 50px 100px rgba(0,0,0,0.5);
}

.info-panel {
    flex: 1;
    padding: 60px;
    background: rgba(37, 99, 235, 0.05);
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 30px;
    border-right: 1px solid var(--glass-border);
}

.info-card {
    background: rgba(255, 255, 255, 0.03);
    padding: 25px;
    border-radius: 20px;
    border-left: 4px solid var(--brand-blue);
}

.info-card h3 { color: #60a5fa; margin: 0 0 10px 0; font-size: 1.2rem; letter-spacing: 1px; }
.info-card p { color: #cbd5e1; font-size: 0.95rem; line-height: 1.6; margin: 0; }

.login-panel {
    flex: 1;
    padding: 60px;
    text-align: center;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.login-header h2 { color: #fff; font-size: 2.5rem; font-weight: 800; margin: 0; }
.login-header p { color: #94a3b8; margin: 10px 0 40px 0; }

input {
    width: 100%;
    background: rgba(255,255,255,0.07);
    border: 1px solid var(--glass-border);
    padding: 18px 25px;
    border-radius: 15px;
    color: #fff;
    font-size: 1rem;
    margin-bottom: 20px;
}

input:focus {
    outline: none;
    border-color: var(--brand-blue);
    background: rgba(255,255,255,0.12);
    box-shadow: 0 0 20px rgba(37, 99, 235, 0.3);
}

.login-btn {
    width: 100%;
    padding: 18px;
    background: var(--brand-blue);
    color: white;
    border: none;
    border-radius: 15px;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 10px 30px rgba(37, 99, 235, 0.3);
}

.login-btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 15px 40px rgba(37, 99, 235, 0.5);
    filter: brightness(1.1);
}

.error-msg {
    color: #fca5a5;
    background: rgba(239, 68, 68, 0.15);
    padding: 12px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 0.9rem;
    border: 1px solid rgba(239, 68, 68, 0.2);
}

.footer-links { margin-top: 30px; }
.footer-links a { color: #94a3b8; text-decoration: none; font-size: 0.9rem; font-weight: 600; }
.footer-links a:hover { color: #fff; text-shadow: 0 0 10px rgba(255,255,255,0.5); }

@media (max-width: 850px) {
    .portal-wrapper { flex-direction: column; }
    .info-panel { display: none; }
}
</style>
</head>
<body>

<div class="portal-wrapper">
    <div class="info-panel">
        <div class="info-card">
            <h3>Medical Intelligence</h3>
            <p>Securely access clinical records and patient diagnostics with real-time updates.</p>
        </div>
        <div class="info-card">
            <h3>Verified Security</h3>
            <p>End-to-end encrypted portal designed for the specialists of Rotary Techno Hospital.</p>
        </div>
    </div>

    <div class="login-panel">
        <div class="login-header">
            <h2>Doctor Login</h2>
            <p>Secure Access Gateway</p>
        </div>

        <?php if($error): ?>
            <div class="error-msg"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post">
            <input type="number" name="doctor_id" placeholder="Enter Doctor ID" required>
            <input type="password" name="password" placeholder="Access Password" required>
            <button type="submit" name="login" class="login-btn">Authenticate</button>
        </form>

        <div class="footer-links">
            <a href="main.html">← Return to Main Portal</a>
        </div>
    </div>
</div>

</body>
</html>