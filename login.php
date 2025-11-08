<?php
session_start();
require_once 'db_connection.php';
require_once 'config.php';

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    try {
        $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_STRING);
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            throw new Exception("Please enter both username and password.");
        }

        $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE username = ? LIMIT 1");
        if (!$stmt) {
            throw new Exception("Database query failed");
        }
        
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            
            if (password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8');
                $_SESSION['login_time'] = time();
                
                header("Location: suppliers.html");
                exit();
            } else {
                throw new Exception("Invalid credentials");
            }
        } else {
            throw new Exception("Invalid credentials");
        }
        
        $stmt->close();
    } catch (Exception $e) {
        error_log("Login error: " . $e->getMessage());
        $error_message = "Login failed. Please try again.";
    }
}

if (!empty($error_message)) {
    echo "<script>alert('" . htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8') . "'); window.history.back();</script>";
}
?>
