<?php
require_once 'db_connection.php';

$error_message = '';
$success_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
        $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            throw new Exception("All fields are required.");
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Invalid email format.");
        }

        if (strlen($password) < 8) {
            throw new Exception("Password must be at least 8 characters long.");
        }

        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1");
        if (!$stmt) {
            throw new Exception("Database query failed");
        }
        
        $stmt->bind_param("ss", $email, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            throw new Exception("Email or username already exists.");
        }

        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        if (!$stmt) {
            throw new Exception("Database insert failed");
        }
        
        $stmt->bind_param("sss", $username, $email, $hashed_password);

        if ($stmt->execute()) {
            $success_message = "Registration successful! Redirecting to login...";
            header("refresh:2;url=login.html");
        } else {
            throw new Exception("Registration failed");
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Signup error: " . $e->getMessage());
        $error_message = $e->getMessage();
    }
}

if (!empty($error_message)) {
    echo "<script>alert('" . htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') . "'); window.history.back();</script>";
} elseif (!empty($success_message)) {
    echo "<script>alert('" . htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8') . "');</script>";
}
?>
