<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
include_once "config/database.php";
$database = new Database();
$pdo = $database->getConnection();
$stmt = $pdo->prepare("
    SELECT c.ID, 
           c.data_comanda, 
           c.status, 
           c.adresa_livrare, 
           c.metoda_plata, 
           c.total,
           u.email AS user_email
    FROM comenzi c
    LEFT JOIN user u ON c.ID_user = u.ID
    ORDER BY c.ID DESC
");
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin - Comenzi</title>
    <link rel="stylesheet" href="css/admincomenzi.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">
<header>
    <a href="admin_dashboard.php" class="dashboard-btn">Înapoi la Dashboard</a>
</header>

<main>
    <h1>Lista Comenzilor</h1>
    <?php if (empty($orders)): ?>
        <p style="text-align: center;">Nu există comenzi.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>ID Comandă</th>
                <th>Email Utilizator</th>
                <th>Total</th>
                <th>Adresă Livrare</th>
                <th>Metoda Plată</th>
                <th>Data Comandă</th>
                <th>Status</th>
                <th>Acțiuni</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($orders as $order): ?>
                <tr>
                    <td><?php echo htmlspecialchars($order['ID']); ?></td>
                    <td><?php echo htmlspecialchars($order['user_email'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($order['total']); ?></td>
                    <td><?php echo htmlspecialchars($order['adresa_livrare']); ?></td>
                    <td><?php echo htmlspecialchars($order['metoda_plata']); ?></td>
                    <td><?php echo htmlspecialchars($order['data_comanda']); ?></td>
                    <td><?php echo htmlspecialchars($order['status']); ?></td>
                    <td>
                        <a href="admin_comenzi_detalii.php?order_id=<?php echo $order['ID']; ?>">Detalii</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>
<footer>
</footer>
</body>
</html>
