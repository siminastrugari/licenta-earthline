<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

$database = new Database();
$pdo = $database->getConnection();

$query = "SELECT * FROM produs ORDER BY ID DESC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$produse = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<head>
    <title>Admin - Produse</title>
    <link rel="stylesheet" href="css/admin_produsee.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">
<header>
    <h1>Gestionare Produse</h1>
    <a href="admin_dashboard.php" class="dashboard-btn">Înapoi la Dashboard</a>
</header>

<a href="admin_adauga_produs.php">Adaugă un Produs</a>

<table>
    <thead>
    <tr>
        <th>ID</th>
        <th>Denumire</th>
        <th>Preț</th>
        <th>Acțiuni</th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($produse as $produs): ?>
        <tr>
            <td><?php echo $produs['ID']; ?></td>
            <td><?php echo htmlspecialchars($produs['Denumire']); ?></td>
            <td><?php echo htmlspecialchars($produs['Pret']); ?> RON</td>
            <td>
                <a href="admin_editeaza_produs.php?id=<?php echo $produs['ID']; ?>">Editează</a>
                <a href="admin_sterge_produs.php?id=<?php echo $produs['ID']; ?>" onclick="return confirm('Sigur ștergi acest produs?');">Șterge</a>
            </td>
        </tr>
    <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
