<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

$database = new Database();
$pdo = $database->getConnection();


if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Produs invalid!");
}

$id = intval($_GET['id']);


$deleteQuery = "DELETE FROM produs WHERE ID = :id";
$stmt = $pdo->prepare($deleteQuery);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);

if ($stmt->execute()) {
    header("Location: admin_produse.php?success=Produsul a fost șters!");
    exit();
} else {
    echo "Eroare la ștergerea produsului!";
}
?>
