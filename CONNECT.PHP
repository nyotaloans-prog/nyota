<?php
// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  die("Invalid request method.");
}

// Database connection - Localhost PHP (XAMPP default settings)
$servername = "localhost";
$username = "root";  // XAMPP default MySQL username
$password = "";      // XAMPP default MySQL password (empty)
$dbname = "records_db"; // Change to your database name

// Try to connect to MySQL server first (without database)
$conn = new mysqli($servername, $username, $password);

// Check connection
if ($conn->connect_errno) {
  die("Connection failed: " . $conn->connect_error);
}

// Select database
if (!$conn->select_db($dbname)) {
  // If database doesn't exist, create it
  $create_db = "CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci";
  if ($conn->query($create_db)) {
    $conn->select_db($dbname);
  } else {
    die("Error creating database: " . $conn->error);
  }
}

// Set charset to UTF-8 to prevent encoding issues
$conn->set_charset("utf8mb4");

// Validate and sanitize input
if (!isset($_POST['nyota']) || !isset($_POST['email']) || !isset($_POST['password'])) {
  die("All fields are required.");
}

$user = trim($_POST['nyota']);
$email = trim($_POST['email']);
$pass = $_POST['password'];

// Validate input
if (empty($user) || empty($email) || empty($pass)) {
  die("All fields are required.");
}

// Validate email format
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  die("Invalid email format.");
}

// Validate password length
if (strlen($pass) < 6) {
  die("Password must be at least 6 characters long.");
}

// Hash password for security
$hashed_pass = password_hash($pass, PASSWORD_DEFAULT);

// Check if email already exists
$check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
$check_stmt->bind_param("s", $email);
$check_stmt->execute();
$result = $check_stmt->get_result();

if ($result->num_rows > 0) {
  $check_stmt->close();
  $conn->close();
  die("Email already registered.");
}
$check_stmt->close();

// Insert into database using prepared statement to prevent SQL injection
$stmt = $conn->prepare("INSERT INTO users (nyota, email, password) VALUES (?, ?, ?)");
$stmt->bind_param("sss", $user, $email, $hashed_pass);

if ($stmt->execute()) {
  echo "Registration successful!";
} else {
  echo "Error: Registration failed. Please try again.";
}

$stmt->close();
$conn->close();
?>