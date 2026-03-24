<?php
define('BASE_URL', '/hospital_management');
$host = 'localhost';
$username = 'root';
$password = ''; // Typically empty for local XAMPP/WAMP setups
$database = 'hospital_management';

function getDB() {
    global $host, $username, $password, $database;
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}
?>
