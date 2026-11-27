<?php
session_start();
include('db.php');

// Auto Create Table for Admin Inquiry Management (Support Ticket System)
$conn->query("CREATE TABLE IF NOT EXISTS contact_queries (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    subject VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    status VARCHAR(20) DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize user input to prevent SQL & Header injection
    $name = $conn->real_escape_string(trim($_POST["name"] ?? ''));
    $email_from = filter_var(trim($_POST["email"] ?? ''), FILTER_SANITIZE_EMAIL);
    $subject = $conn->real_escape_string(trim($_POST["subject"] ?? ''));
    $text = $conn->real_escape_string(trim($_POST["message"] ?? ''));

    // Basic validation
    if (empty($name) || !filter_var($email_from, FILTER_VALIDATE_EMAIL) || empty($text) || empty($subject)) {
        $_SESSION['error'] = "Invalid input! Please fill all details correctly.";
        header("Location: contact.php");
        exit();
    }

    // 1. Insert Query into Database for Admin Panel
    $sql = "INSERT INTO contact_queries (name, email, subject, message) VALUES ('$name', '$email_from', '$subject', '$text')";
    if ($conn->query($sql) === TRUE) {
        
        // 2. Send Email Notification
        $to = 'support@travelcore.com'; // Change to your actual admin email
        $headers = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type:text/html;charset=UTF-8\r\n";
        $headers .= "From: <$email_from>\r\n";
        
        $email_message = "<h3>New Support Query</h3><p><strong>Name:</strong> $name</p><p><strong>Email:</strong> $email_from</p><p><strong>Subject:</strong> $subject</p><p><strong>Message:</strong><br>$text</p>";
        @mail($to, "Website Inquiry: " . $subject, $email_message, $headers);

        $_SESSION['success'] = "Thank you! Your message has been recorded. Our team will contact you soon.";
    } else {
        $_SESSION['error'] = "Failed to submit query. Please try again.";
    }
    header("Location: contact.php");
    exit();
}
?>
