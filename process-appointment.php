<?php
// Database connection
$servername = "localhost";
$username = "root"; 
$password = "";     
$dbname = "login_system";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Input sanitization
    $patient_name = mysqli_real_escape_string($conn, $_POST['patient_name'] ?? '');
    $age          = mysqli_real_escape_string($conn, $_POST['age'] ?? '');
    $gender       = mysqli_real_escape_string($conn, $_POST['gender'] ?? '');
    $phone        = mysqli_real_escape_string($conn, $_POST['phone'] ?? '');
    $department   = mysqli_real_escape_string($conn, $_POST['department'] ?? '');
    $app_date     = mysqli_real_escape_string($conn, $_POST['app_date'] ?? '');
    $app_time     = mysqli_real_escape_string($conn, $_POST['app_time'] ?? '');
    $message      = mysqli_real_escape_string($conn, $_POST['message'] ?? ''); 

    /* IMPORTANT: Dashboard pe Doctor ka naam dikhane ke liye 
       hume ek doctor_id assign karni hogi. 
       Yahan main default '1' de raha hoon, aap ise form se bhi le sakte hain.
    */
    $doctor_id = $_POST['doctor_id'] ?? '1'; 

    $sql = "INSERT INTO appointments (patient_name, age, gender, phone, department, app_date, app_time, message, doctor_id) 
            VALUES ('$patient_name', '$age', '$gender', '$phone', '$department', '$app_date', '$app_time', '$message', '$doctor_id')";

    if ($conn->query($sql) === TRUE) {
        // Success Message UI
        echo '
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>Success | Rotary Techno Hospital</title>
            <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;700&display=swap" rel="stylesheet">
            <style>
                body {
                    background: #0f172a;
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    height: 100vh;
                    margin: 0;
                    font-family: "Inter", sans-serif;
                    color: white;
                }
                .success-card {
                    background: rgba(255, 255, 255, 0.1);
                    backdrop-filter: blur(10px);
                    padding: 50px;
                    border-radius: 20px;
                    text-align: center;
                    border: 1px solid rgba(255,255,255,0.2);
                    box-shadow: 0 20px 50px rgba(0,0,0,0.3);
                }
                .icon {
                    font-size: 50px;
                    color: #22c55e;
                    margin-bottom: 20px;
                }
                h2 { margin: 0 0 10px; color: #fff; }
                p { color: #cbd5e1; font-size: 14px; }
                .loader {
                    margin-top: 20px;
                    height: 4px;
                    width: 100%;
                    background: rgba(255,255,255,0.1);
                    border-radius: 10px;
                    overflow: hidden;
                }
                .progress {
                    height: 100%;
                    width: 0;
                    background: #2563eb;
                    animation: load 3s linear forwards;
                }
                @keyframes load {
                    to { width: 100%; }
                }
            </style>
            <meta http-equiv="refresh" content="3;url=main.html">
        </head>
        <body>
            <div class="success-card">
                <div class="icon">✓</div>
                <h2>Request Submitted Successfully!</h2>
                <p>Your appointment has been recorded. Redirecting you back...</p>
                <div class="loader"><div class="progress"></div></div>
            </div>
        </body>
        </html>';
    } else {
        echo "Error: " . $sql . "<br>" . $conn->error;
    }
}
$conn->close();
?>