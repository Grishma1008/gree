<?php
session_start();

$conn = new mysqli("localhost", "root", "", "gree");
if ($conn->connect_error) die("Connection failed: " . $conn->connect_error);

// Define allowed admin emails (hardcoded)
$adminEmails = ["xyz@gmail.com", "abcd2@gmail.com"];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    // Check if entered email is an admin
    if (!in_array($email, $adminEmails)) {
        echo "<script>alert('Access denied. You are not an admin.'); window.location.href='admin_login.html';</script>";
        exit();
    }

    // Continue with user lookup
    $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows == 1) {
        $stmt->bind_result($id, $username, $hash);
        $stmt->fetch();

        if (password_verify($password, $hash)) {
            $_SESSION["admin_id"] = $id;
            $_SESSION["admin_name"] = $username;
            header("Location: admin_panel.php");
            exit();
        } else {
            echo "<script>alert('Wrong password.'); window.location.href='admin_login.html';</script>";
        }
    } else {
        echo "<script>alert('Admin account not found.'); window.location.href='admin_login.html';</script>";
    }

    $stmt->close();
    $conn->close();
}
?>
