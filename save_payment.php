<?php
// 1. Database Connection
$servername = "localhost";
$username = "root"; 
$password = "";     
$dbname = "login_system";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 2. Form se data receive karna (Aapke inputs ke names ke hisaab se)
    // patient_name ko escape kar rahe hain taki special characters se error na aaye
    $patient_name = mysqli_real_escape_string($conn, $_POST['patient_name'] ?? '');
    
    // Agar user logged in hai toh session se ID uthayenge, nahi toh 0
    session_start();
    $patient_id   = $_SESSION['patient_id'] ?? 0; 
    
    // Baki payment ki cheezein (Aap ise form se ya manually fix kar sakte hain)
    $amount       = "500.00"; // Aap ise $_POST['amount'] bhi kar sakte hain
    $txn_id       = "TXN" . strtoupper(bin2hex(random_bytes(4))); // Unique Transaction ID
    $status       = "Success";

    // 3. INSERT QUERY (Aapke table structure ke columns ke mutabik)
    // created_at automatic current_timestamp() le lega
    $sql = "INSERT INTO payments (patient_id, amount, txn_id, status, patient_name) 
            VALUES ('$patient_id', '$amount', '$txn_id', '$status', '$patient_name')";

    if ($conn->query($sql) === TRUE) {
        // Success Message UI
        echo '
        <!DOCTYPE html>
        <html lang="en">
        <head>
            <meta charset="UTF-8">
            <meta http-equiv="refresh" content="3;url=main.html">
            <title>Payment Recorded</title>
            <style>
                body { background: #0f172a; display: flex; justify-content: center; align-items: center; height: 100vh; font-family: sans-serif; color: white; }
                .card { background: rgba(255,255,255,0.1); padding: 40px; border-radius: 15px; text-align: center; border: 1px solid rgba(255,255,255,0.2); }
                h2 { color: #22c55e; margin-bottom: 10px; }
            </style>
        </head>
        <body>
            <div class="card">
                <h2>✓ Name & Payment Saved!</h2>
                <p>Patient: <b>'.htmlspecialchars($patient_name).'</b></p>
                <p>Transaction ID: '.$txn_id.'</p>
                <p style="font-size: 12px; color: #94a3b8;">Redirecting back...</p>
            </div>
        </body>
        </html>';
    } else {
        echo "Error: " . $conn->error;
    }
}
$conn->close();
?>