<?php

// =====================================================
// INFERNO LEGEND
// Database Configuration
// =====================================================

// Database server
$host = "localhost";

// MySQL username
$username = "root";

// MySQL password
// XAMPP default is usually empty
$password = "";

// Database name
$database = "inferno_legend";

// Create database connection
$conn = new mysqli(
    $host,
    $username,
    $password,
    $database
);

// Check connection
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Set UTF-8 character encoding
$conn->set_charset("utf8mb4");

?>