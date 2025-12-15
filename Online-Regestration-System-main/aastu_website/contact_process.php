<?php
// Update credentials as needed
$conn = new mysqli("localhost", "root", "3205", "aastu_db");
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = $conn->real_escape_string($_POST['full_name']);
    $email_address = $conn->real_escape_string($_POST['email_address']);
    $subject = $conn->real_escape_string($_POST['subject']);
    $message = $conn->real_escape_string($_POST['message']);

    $sql = "INSERT INTO contact_messages (full_name, email_address, subject, message) 
            VALUES ('$full_name', '$email_address', '$subject', '$message')";
    if ($conn->query($sql) === TRUE) {
        header("Location: contact.php?success=1");
        exit();
    } else {
        header("Location: contact.php?error=1");
        exit();
    }
}
?>