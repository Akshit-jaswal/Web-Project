<?php
session_start();
include "db_connect.php"; 

$error = "";

if(isset($_SESSION['admin_username'])){
    echo "<script>window.location.href='admin_dashboard.php';</script>";
    exit;
}

if($_SERVER["REQUEST_METHOD"] == "POST"){
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if($username && $password){
        $stmt = $conn->prepare("SELECT password FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->store_result();

        if($stmt->num_rows > 0){
            $stmt->bind_result($hashed_password);
            $stmt->fetch();

            // Pehle Hashed check karega, agar wo fail hua toh Simple Text check karega
            if(password_verify($password, $hashed_password) || $password === $hashed_password){
                $_SESSION['admin_username'] = $username;
                // PHP Header ki jagah JS Redirect (More Reliable)
                echo "<script>window.location.href='admin_dashboard.php';</script>";
                exit;
            } else {
                $error = "Invalid Password!";
            }
        } else {
            $error = "Admin Username Not Found!";
        }
        $stmt->close();
    } else {
        $error = "Please enter both credentials!";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Login | Rotary Techno Hospital</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="stylesheet" href="https://rsms.me/inter/inter.css">
<style>
:root {
    --accent-blue: #3b82f6;
    --error-red: #ff4d4d;
    --glass-white: rgba(255, 255, 255, 0.12);
    --glass-border: rgba(255, 255, 255, 0.25);
}

* { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Inter', sans-serif; }

body {
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    background: url('https://images.unsplash.com/photo-1551076805-e1869033e561?auto=format&fit=crop&w=2000&q=80') no-repeat center center fixed;
    background-size: cover;
    position: relative;
    padding: 20px;
    overflow: hidden;
}

body::before {
    content: "";
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.4);
    backdrop-filter: blur(8px);
    z-index: 0;
}

.main-container {
    position: relative;
    z-index: 1;
    display: flex;
    max-width: 950px;
    width: 100%;
    gap: 30px;
    align-items: stretch;
}

.info-box {
    flex: 1.2;
    background: var(--glass-white);
    backdrop-filter: blur(25px);
    border: 1px solid var(--glass-border);
    border-radius: 30px;
    padding: 50px;
    color: #fff;
    display: flex;
    flex-direction: column;
    justify-content: center;
    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.37);
}

.info-box h1 { font-size: 36px; margin-bottom: 20px; font-weight: 900; color: #fff; letter-spacing: -1px; }
.info-box p { font-size: 16px; line-height: 1.8; opacity: 0.85; margin-bottom: 25px; }

.login-box {
    background: rgba(255, 255, 255, 0.08); 
    backdrop-filter: blur(30px);
    padding: 60px 45px;
    border-radius: 30px;
    width: 100%;
    max-width: 420px;
    box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.4);
    text-align: center;
    border: 1px solid var(--glass-border);
}

.login-box h2 {
    color: #fff;
    font-size: 28px;
    font-weight: 800;
    margin-bottom: 40px;
    text-transform: uppercase;
    letter-spacing: 2px;
}

input[type="text"], input[type="password"] {
    width: 100%;
    padding: 16px 20px;
    margin: 12px 0;
    border-radius: 15px;
    border: 1px solid rgba(255, 255, 255, 0.2);
    font-size: 15px;
    color: #fff;
    background: rgba(255, 255, 255, 0.05);
    outline: none;
    transition: 0.3s;
}

input::placeholder { color: rgba(255, 255, 255, 0.6); }

input:focus {
    background: rgba(255, 255, 255, 0.12);
    border-color: #fff;
    box-shadow: 0 0 15px rgba(255, 255, 255, 0.1);
}

button {
    width: 100%;
    padding: 16px;
    background: #fff;
    color: #0f172a;
    border: none;
    border-radius: 15px;
    font-size: 16px;
    font-weight: 800;
    cursor: pointer;
    margin-top: 30px;
    transition: 0.4s;
    text-transform: uppercase;
    letter-spacing: 1px;
}

button:hover {
    background: var(--accent-blue);
    color: #fff;
    transform: translateY(-3px);
    box-shadow: 0 10px 20px rgba(59, 130, 246, 0.4);
}

.error {
    background: rgba(239, 68, 68, 0.2);
    color: #ffa3a3;
    padding: 14px;
    border-radius: 12px;
    margin-bottom: 25px;
    font-size: 14px;
    border: 1px solid rgba(239, 68, 68, 0.3);
}

.link-box { margin-top: 35px; }
.link-box a { color: rgba(255, 255, 255, 0.7); text-decoration: none; font-size: 14px; transition: 0.3s; }
.link-box a:hover { color: #fff; text-decoration: underline; }

@media (max-width: 900px) {
    .info-box { display: none; }
    .main-container { justify-content: center; }
}
</style>
</head>
<body>

<div class="main-container">
    <div class="info-box">
        <h1>Management Portal</h1>
        <p>Authorize your session to access core infrastructure.</p>
        <div style="background: rgba(255,255,255,0.05); padding: 20px; border-radius: 15px; font-size: 14px; border: 1px solid rgba(255,255,255,0.1);">
            <p style="margin-bottom: 10px;">🛡️ End-to-End Encryption Active</p>
            <p>🛡️ Restricted Administrative Access Only</p>
        </div>
    </div>

    <div class="login-box">
        <h2>Admin Login</h2>

        <?php if(!empty($error)): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit">Unlock System</button>
        </form>

        <div class="link-box">
            <a href="main.html">← Back to Main Portal</a>
        </div>
    </div>
</div>

</body>
</html>