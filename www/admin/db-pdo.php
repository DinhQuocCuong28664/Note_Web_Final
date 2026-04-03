<?php
$host = 'mysql-server';
$user = 'root';
$pass = 'root';
$db = 'note_app'; // Update database name

try {
    $conn = new PDO("mysql:host=$host;dbname=$db", $user, $pass);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // echo "Successfully connected to database using PDO<br><br>";
} catch(PDOException $e) {
    echo "PDO connection failed: " . $e->getMessage();
    die();
}
?>