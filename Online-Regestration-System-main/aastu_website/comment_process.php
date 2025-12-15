<?php
// Database connection
$conn = new mysqli("localhost", "root", "3205", "aastu_db"); // Change DB name if needed

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Handle POST request
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $conn->real_escape_string($_POST['commenter_name']);
    $email = $conn->real_escape_string($_POST['commenter_email']);
    $comment = $conn->real_escape_string($_POST['comment_text']);

    $sql = "INSERT INTO blog_comments (name, email, comment) VALUES ('$name', '$email', '$comment')";
    if ($conn->query($sql) === TRUE) {
        header("Location: blog.php?success=1");
        exit();
    } else {
        header("Location: blog.php?error=1");
        exit();
    }
}
?>