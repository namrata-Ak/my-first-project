<?php
$host = "localhost";
$username = "root";
$password = "";
$database = "dhl_media_db";

$conn = new mysqli($host, $username, $password, $database);

if ($conn->connect_error) {
    die("Database connection failed");
}

$conn->set_charset("utf8mb4");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $mobile = trim($_POST["mobile"] ?? "");
    $subject = trim($_POST["subject"] ?? "");
    $message = trim($_POST["message"] ?? "");

    $sql = "INSERT INTO contacts
    (full_name, email, mobile, subject, message)
    VALUES (?, ?, ?, ?, ?)";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssss", $name, $email, $mobile, $subject, $message);

    if ($stmt->execute()) {
        echo "<h2>Thank You!</h2>";
        echo "<p>Your message has been submitted successfully.</p>";
        echo '<a href="index.php#contact">Go Back to Website</a>';
    } else {
        echo "Something went wrong. Please try again.";
    }

    $stmt->close();
}

$conn->close();
?>