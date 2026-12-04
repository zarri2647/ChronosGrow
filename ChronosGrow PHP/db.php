<?php
// Database connection details

$servername = "localhost";  // Usually localhost for local development
$username = "root"; // Your MySQL username
$password = ""; // Your MySQL password
$dbname = "pomodoro_db";     // Name of your database

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check if connection was successful
if ($conn->connect_error) {
    die("Failed to connect to the DB: " . $conn->connect_error);
}

// Perform some operations...

// Close connection when done
$conn->close();

