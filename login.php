<?php
session_start();
include "db_connect.php";

$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if(empty($email)) $errors['email'] = "Email is required!";
    elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors['email'] = "Invalid email format!";

    if(empty($password)) $errors['password'] = "Password is required!";

    if(empty($errors)) {
        // 🔍 Check if user exists
        $sql = "SELECT id, password FROM users WHERE email = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 0) {
            $errors['email'] = "You are not registered. Please register first!";
        } else {
            $user = $result->fetch_assoc();
            if (!password_verify($password, $user['password'])) {
                $errors['password'] = "Invalid email or password!";
            } else {
                // ✅ Correct user → login success
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['email'] = $email;
                header("Location: main.html");
                exit();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Rotary Techno Hospital | Patient Portal</title>
<style>
    :root {
        --primary-blue: #0f172a;
        --accent-blue: #3b82f6;
        /* Updated Glass Colors for Blue & Transparent Theme */
        --glass-white: rgba(224, 242, 255, 0.4); /* Translucent Blue-tinted White */
        --glass-panel: rgba(15, 23, 42, 0.88); 
    }

    * {
        box-sizing: border-box;
        font-family: 'Inter', -apple-system, sans-serif;
    }

    body {
        margin: 0;
        height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #0c1120; /* Darker base for blue theme */
        position: relative;
        overflow: hidden;
    }

    /* Brighter & More Visible Background */
    body::before {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: url('https://images.unsplash.com/photo-1576091160550-2173dba999ef?q=80&w=1920&auto=format&fit=crop') no-repeat center center fixed;
        background-size: cover;
        opacity: 0.35; 
        z-index: -2;
        filter: brightness(1.1) saturate(1.2); /* Saturated for more blue */
    }

    /* Updated Overlay for Blue & Transparent */
    body::after {
        content: "";
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: radial-gradient(circle at center, rgba(59, 130, 246, 0.3), rgba(15, 23, 42, 0.7));
        z-index: -1;
    }

    /* CONTAINER: Advanced Split Glassmorphism */
    .portal-wrapper {
        display: flex;
        width: 92%;
        max-width: 1000px;
        height: 600px;
        background: transparent;
        border-radius: 30px;
        overflow: hidden;
        /* Thinner border and shadow for transparent feel */
        box-shadow: 0 40px 100px rgba(0, 0, 0, 0.2), 0 0 0 1px rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    /* Left Side: Info Panel */
    .info-panel {
        flex: 1.1;
        background: var(--glass-panel);
        backdrop-filter: blur(25px);
        -webkit-backdrop-filter: blur(25px);
        padding: 60px;
        color: white;
        display: flex;
        flex-direction: column;
        justify-content: center;
        border-right: 1px solid rgba(255, 255, 255, 0.05);
    }

    .info-panel h2 {
        font-size: 34px;
        margin-bottom: 20px;
        font-weight: 800;
        letter-spacing: -1px;
    }

    .info-panel p {
        font-size: 16px;
        line-height: 1.7;
        opacity: 0.9;
        margin-bottom: 30px;
    }

    .info-panel ul {
        padding: 0;
        list-style: none;
    }

    .info-panel ul li {
        margin-bottom: 18px;
        font-size: 14px;
        display: flex;
        align-items: center;
        color: #f1f5f9;
    }

    .info-panel ul li::before {
        content: "✦";
        margin-right: 15px;
        color: var(--accent-blue);
    }

    /* ✅ UPDATED Right Side: Blue & Transparent Login Panel */
    .login-box {
        flex: 1;
        background: var(--glass-white);
        backdrop-filter: blur(30px); /* Increased blur for better readability */
        -webkit-backdrop-filter: blur(30px);
        padding: 60px 50px;
        display: flex;
        flex-direction: column;
        justify-content: center;
        text-align: center;
        color: white; /* Light text for dark background */
    }

    .hospital-header {
        margin-bottom: 40px;
    }

    .hospital-header h1 {
        margin: 0;
        font-size: 26px;
        color: #fff; /* White title */
        font-weight: 900;
    }

    .hospital-header p {
        margin: 5px 0 0 0;
        font-size: 11px;
        color: var(--accent-blue);
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 2px;
    }

    form { text-align: left; }

    label {
        font-size: 11px;
        font-weight: 700;
        color: #cbd5e1; /* Light label color */
        text-transform: uppercase;
        margin-bottom: 8px;
        display: block;
    }

    input {
        width: 100%;
        padding: 16px;
        margin-bottom: 20px;
        border: 1px solid rgba(255, 255, 255, 0.1); /* Transparent border */
        border-radius: 15px;
        font-size: 15px;
        outline: none;
        background: rgba(15, 23, 42, 0.5); /* Transparent Input background */
        transition: 0.3s;
        color: white;
    }

    input:focus {
        border-color: var(--accent-blue);
        box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
        background: rgba(15, 23, 42, 0.7);
    }

    /* Placeholders in transparent inputs */
    input::placeholder {
        color: rgba(255, 255, 255, 0.5);
    }

    button {
        width: 100%;
        padding: 18px;
        background: var(--accent-blue); /* Bright blue button for contrast */
        color: white;
        border: none;
        border-radius: 15px;
        font-size: 16px;
        font-weight: 700;
        cursor: pointer;
        transition: 0.3s;
        box-shadow: 0 10px 15px rgba(59, 130, 246, 0.2);
    }

    button:hover {
        background: #1d4ed8;
        transform: translateY(-1px);
    }

    .links {
        margin-top: 30px;
        padding-top: 25px;
        border-top: 1px solid rgba(255, 255, 255, 0.05);
    }

    .links a {
        color: #fff; /* White link */
        text-decoration: none;
        font-size: 13px;
        font-weight: 700;
        opacity: 0.8;
    }
    
    .links a:hover {
        opacity: 1;
        text-decoration: underline;
    }

    .error-msg {
        background: rgba(239, 68, 68, 0.1);
        color: #f87171;
        padding: 12px;
        border-radius: 12px;
        font-size: 12px;
        margin-top: -12px;
        margin-bottom: 15px;
        font-weight: 600;
        border: 1px solid rgba(239, 68, 68, 0.2);
    }

    @media (max-width: 900px) {
        .portal-wrapper { flex-direction: column; height: auto; margin: 20px; }
        .info-panel { display: none; }
    }
</style>
</head>

<body>

<div class="portal-wrapper">
    <div class="info-panel">
        <h2>Smart Clinical Solutions</h2>
        <p>Rotary Techno Hospital leads the way in precision medicine. Our digital portal ensures your health data is managed securely.</p>
        <ul>
            <li>Unified Health Records (UHR)</li>
            <li>Advanced Tele-Health Integration</li>
            <li>AI-Driven Diagnostic Analytics</li>
            <li>24/7 Priority Emergency Support</li>
        </ul>
    </div>

    <div class="login-box">
        <div class="hospital-header">
            <h1>Rotary Techno Hospital</h1>
            <p>Secure Portal Access</p>
        </div>

        <form method="POST">
            <label>Registered Email</label>
            <input type="email" name="email" placeholder="patient@rotarytechno.com" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            <?php if(isset($errors['email'])): ?>
                <div class="error-msg">⚠ <?= $errors['email'] ?></div>
            <?php endif; ?>

            <label>Security Password</label>
            <input type="password" name="password" placeholder="••••••••">
            <?php if(isset($errors['password'])): ?>
                <div class="error-msg">⚠ <?= $errors['password'] ?></div>
            <?php endif; ?>

            <button type="submit">Sign In to Account</button>
        </form>

        <div class="links">
            <a href="patient_register.php">Register New Patient Profile</a>
        </div>
    </div>
</div>

</body>
</html>