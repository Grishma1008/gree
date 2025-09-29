<?php
session_start();

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "gree";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = $conn->prepare("SELECT id, username, password_hash FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 1) {
        $stmt->bind_result($id, $username, $hash);
        $stmt->fetch();

        if (password_verify($password, $hash)) {
            // Save session
            $_SESSION["user_id"] = $id;
            $_SESSION["username"] = $username;

            // Redirect back if requested
            if (isset($_GET['redirect']) && !empty($_GET['redirect'])) {
                header("Location: " . $_GET['redirect']);
            } else {
                header("Location: shop.php"); // default after login
            }
            exit();
        } else {
            echo "<script>alert('Invalid password.'); window.location.href='login.html';</script>";
        }
    } else {
        echo "<script>alert('No user found with that email.'); window.location.href='login.html';</script>";
    }

    $stmt->close();
}
$conn->close();
?>
