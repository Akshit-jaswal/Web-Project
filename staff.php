<?php
include "db_connect.php";

$sql = "SELECT staff_name, role, department FROM staff"; 
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rotary Techno Hospital - Staff List</title>

    <style>
        :root {
            --glass-bg: rgba(255, 255, 255, 0.1);
            --glass-border: rgba(255, 255, 255, 0.2);
            --primary-blue: #3b82f6;
            --text-white: #ffffff;
            --text-dim: #cbd5e1;
        }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            color: var(--text-white);
            margin: 0;
            padding: 40px 20px;
            /* GLASSY BLUE GRADIENT BACKGROUND */
            background: radial-gradient(circle at top left, #1e3a8a, #0f172a);
            background-attachment: fixed;
            min-height: 100vh;
        }

        .hospital-name {
            text-align: center;
            font-weight: 800;
            font-size: 3.2rem;
            color: #ffffff;
            margin-bottom: 5px;
            letter-spacing: -0.04em;
            text-shadow: 0 4px 15px rgba(0,0,0,0.4);
        }

        h1 {
            text-align: center;
            font-weight: 400;
            font-size: 1.5rem;
            color: var(--text-dim);
            margin-top: 0;
            margin-bottom: 15px;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .subtitle {
            text-align: center;
            color: var(--text-dim);
            margin-bottom: 40px;
            font-size: 1.1rem;
            opacity: 0.8;
        }

        /* Button Container */
        .nav-buttons {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 40px;
        }

        .login-btn, .back-btn {
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 12px;
            font-weight: 700;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            font-size: 15px;
            backdrop-filter: blur(10px);
        }

        .login-btn {
            background-color: var(--primary-blue);
            color: #ffffff;
            box-shadow: 0 10px 20px rgba(59, 130, 246, 0.3);
        }

        .login-btn:hover {
            background-color: #2563eb;
            transform: translateY(-3px);
            box-shadow: 0 15px 25px rgba(59, 130, 246, 0.4);
        }

        .back-btn {
            background: var(--glass-bg);
            color: #ffffff;
            border: 1px solid var(--glass-border);
        }

        .back-btn:hover {
            background: rgba(255, 255, 255, 0.2);
            transform: translateY(-3px);
        }

        .staff-box {
            max-width: 950px;
            margin: 0 auto;
        }

        /* GLASSY CARD EFFECT */
        .card {
            background: var(--glass-bg);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            padding: 25px 35px;
            margin-bottom: 20px;
            border-radius: 20px;
            border: 1px solid var(--glass-border);
            display: grid;
            grid-template-columns: 2fr 1.5fr 1fr; 
            align-items: center;
            transition: all 0.4s ease;
        }

        .card:hover {
            transform: translateY(-5px) scale(1.01);
            background: rgba(255, 255, 255, 0.15);
            border-color: rgba(255, 255, 255, 0.4);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .b-label {
            color: var(--text-dim);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.15em;
            font-weight: 600;
            display: block;
            margin-bottom: 6px;
        }

        .staff-info {
            font-weight: 700;
            font-size: 18px;
            color: #ffffff;
        }

        .staff-dept {
            color: #cbd5e1;
            font-weight: 500;
        }

        .staff-designation {
            color: #ffffff;
            background: rgba(59, 130, 246, 0.4);
            padding: 8px 16px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
            text-align: center;
            display: inline-block;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .no-data {
            text-align: center;
            padding: 50px;
            background: var(--glass-bg);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            border: 2px dashed var(--glass-border);
            color: var(--text-dim);
        }
    </style>
</head>

<body>

<div class="hospital-name">Rotary Techno Hospital</div>
<h1>Official Staff Directory</h1>
<div class="subtitle">Our world-class medical team at your service.</div>

<div class="nav-buttons">
    <a href="main.html" class="back-btn">← Back to Home</a>
    <a href="staff_login.php" class="login-btn">Secure Staff Login Portal</a>
</div>

<div class="staff-box">

<?php
if($result->num_rows > 0){
    while($row = $result->fetch_assoc()){
        echo "<div class='card'>
                <div>
                    <span class='b-label'>Staff Member</span>
                    <div class='staff-info'>{$row['staff_name']}</div>
                </div>
                <div>
                    <span class='b-label'>Department</span>
                    <div class='staff-dept'>{$row['department']}</div>
                </div>
                <div style='text-align: right;'>
                    <span class='b-label'>Designation</span>
                    <div class='staff-designation'>{$row['role']}</div>
                </div>
              </div>";
    }
}else{
    echo "<div class='no-data'>No active staff members found in the database.</div>";
}
?>

</div>

</body>
</html>