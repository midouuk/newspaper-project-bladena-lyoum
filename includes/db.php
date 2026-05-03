<?php
// Create a new MySQLi connection object
$conn = new mysqli('localhost', 'root', '', 'newspaper_db');

// Check if the connection was successful; terminate if it failed
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set the character encoding to UTF-8 to support Arabic text
$conn->set_charset('utf8mb4');
