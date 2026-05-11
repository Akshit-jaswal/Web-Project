<?php
session_start();
include "db_connect.php"; // Aapki db connection file ka naam

if (isset($_SESSION['patient_id']) && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $patient_id = $_SESSION['patient_id'];
    $amount = 499.00;
    $txn_id = "RTN" . strtoupper(bin2hex(random_bytes(4)));
    $status = "Success";

    // Yaha aap apni table ke hisaab se query likhein
    // Example: payments table mein entry daalna
    $stmt = $conn->prepare("INSERT INTO payments (patient_id, amount, txn_id, status) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("idss", $patient_id, $amount, $txn_id, $status);
    
    if ($stmt->execute()) {
        echo "success";
    } else {
        echo "error";
    }
    $stmt->close();
}
?>