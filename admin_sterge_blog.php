<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

if (!isset($_GET['id'])) {
    die("ID articol lipsă!");
}

$id = $_GET['id'];

$database = new Database();
$pdo = $database->getConnection();

$deleteQuery = "DELETE FROM blog WHERE id = :id";
$stmt = $pdo->prepare($deleteQuery);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);

if ($stmt->execute()) {
    header("Location: admin_blog.php?success=Articol șters!");
    exit();
} else {
    echo "Eroare la ștergere!";
}
?>
