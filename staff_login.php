<?php
session_start();
include "db_connect.php";

$msg = "";

if(isset($_POST['login'])){

    $name = trim($_POST['staff_name']);
    $pass = trim($_POST['password']);

    // STAFF TABLE SE MATCH
    $sql = "SELECT * FROM staff 
            WHERE staff_name='$name' 
            AND password='$pass'";

    $result = $conn->query($sql);

    if($result->num_rows == 1){

        $row = $result->fetch_assoc();

        // SESSION CREATE
        $_SESSION['staff_name'] = $row['staff_name'];
        $_SESSION['role']       = $row['role'];
        $_SESSION['staff_id']   = $row['staff_id'];

        // REDIRECT DASHBOARD
        header("Location: staff_dashboard.php");
        exit;
    }
    else{
        $msg = "Invalid Staff Name or Password";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rotary Techno Hospital - Staff Login</title>

    <style>
        :root {
            --glass-bg: rgba(15, 23, 42, 0.7); /* Deep blue glassy tint */
            --glass-border: rgba(255, 255, 255, 0.2);
            --primary-blue: #3b82f6;
            --text-white: #ffffff;
            --text-dim: #cbd5e1;
        }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            margin: 0;
            padding: 0;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            
            /* BACKGROUND WITH STAFF RELATED IMAGE AND GLASSY BLUE OVERLAY */
            background: linear-gradient(rgba(30, 58, 138, 0.8), rgba(15, 23, 42, 0.9)), 
                        url('https://images.unsplash.com/photo-1576091160550-2173dba999ef?ixlib=rb-1.2.1&auto=format&fit=crop&w=1350&q=80');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            overflow: hidden;
        }

        .container {
            display: flex;
            gap: 25px;
            max-width: 900px;
            width: 90%;
            animation: fadeIn 0.8s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* GLASSY LOGIN BOX */
        .login-box {
            background: var(--glass-bg);
            backdrop-filter: blur(25px);
            -webkit-backdrop-filter: blur(25px);
            padding: 45px;
            border-radius: 28px;
            border: 1px solid var(--glass-border);
            width: 380px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.6);
            flex: 1;
        }

        /* INFO BOX */
        .info-box {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(12px);
            padding: 40px;
            border-radius: 28px;
            border: 1px dashed var(--glass-border);
            flex: 1.2;
            display: flex;
            flex-direction: column;
            justify-content: center;
            color: var(--text-dim);
        }

        .info-box h3 {
            color: #ffffff;
            margin-bottom: 15px;
            font-size: 1.7rem;
            text-shadow: 0 2px 4px rgba(0,0,0,0.3);
        }

        .info-box p {
            font-size: 15px;
            line-height: 1.7;
            margin-bottom: 12px;
        }

        h2 {
            color: #ffffff;
            text-align: center;
            font-weight: 700;
            margin-bottom: 30px;
            letter-spacing: -0.02em;
            font-size: 2rem;
        }

        input {
            width: 100%;
            padding: 15px;
            margin-bottom: 20px;
            background: rgba(255, 255, 255, 0.1);
            border: 1px solid var(--glass-border);
            border-radius: 14px;
            color: #fff;
            box-sizing: border-box;
            outline: none;
            transition: all 0.3s ease;
            font-size: 15px;
        }

        input::placeholder {
            color: #94a3b8;
        }

        input:focus {
            background: rgba(255, 255, 255, 0.18);
            border-color: var(--primary-blue);
            box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.3);
        }

        button {
            width: 100%;
            padding: 15px;
            background: var(--primary-blue);
            color: #ffffff;
            border: none;
            border-radius: 14px;
            font-weight: 700;
            font-size: 17px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.4);
        }

        button:hover {
            background: #2563eb;
            transform: translateY(-2px);
            box-shadow: 0 20px 25px -5px rgba(59, 130, 246, 0.5);
        }

        .msg {
            color: #ff9494;
            text-align: center;
            margin-top: 20px;
            font-size: 14px;
            background: rgba(255, 0, 0, 0.15);
            padding: 12px;
            border-radius: 10px;
            display: <?php echo $msg ? 'block' : 'none'; ?>;
        }

        /* REDIRECT LINK TO staff.php */
        .back-link {
            display: block;
            text-align: center;
            margin-top: 25px;
            color: var(--text-dim);
            text-decoration: none;
            font-size: 14px;
            font-weight: 500;
            transition: color 0.3s;
        }

        .back-link:hover {
            color: #ffffff;
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container { flex-direction: column; align-items: center; padding: 20px; }
            .info-box { display: none; }
            .login-box { width: 100%; padding: 30px; }
        }
    </style>
</head>

<body>

<div class="container">
    
    <div class="info-box">
        <h3>Staff Security Portal</h3>
        <p><b>Rotary Techno Hospital</b> cares for its staff and patients. This portal is for official hospital management use.</p>
        <p>• Access to patient records and scheduling is restricted.</p>
        <p>• Keep your password confidential and change it periodically.</p>
        <p>• System logs all login attempts for security auditing.</p>
        <p style="margin-top: 20px; font-size: 13px; color: var(--primary-blue); font-weight: 600;">System Status: Secure & Online</p>
    </div>

    <div class="login-box">
        <h2>Staff Login</h2>

        <form method="POST">
            <input type="text" name="staff_name" placeholder="Username / Staff Name" required>
            <input type="password" name="password" placeholder="Password" required>
            <button name="login">Authorize & Login</button>
        </form>

        <div class="msg"><?php echo $msg; ?></div>

        <a href="staff.php" class="back-link">View Staff Directory Directory</a>
    </div>

</div>

</body>
</html>