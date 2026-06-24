<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include_once "config/database.php";
$database = new Database();
$pdo = $database->getConnection();

if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    die("ID comandă invalid.");
}

$order_id = intval($_GET['order_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $newStatus = $_POST['new_status'];
    $stmtUpdate = $pdo->prepare("UPDATE comenzi SET status = :status WHERE ID = :order_id");
    $stmtUpdate->execute([
        'status'   => $newStatus,
        'order_id' => $order_id
    ]);
    echo "<p style='color: green; text-align: center;'>Statusul a fost actualizat.</p>";
}
$stmt = $pdo->prepare("SELECT * FROM comenzi WHERE ID = :order_id");
$stmt->execute(['order_id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Comandă inexistentă.");
}

$stmtUser = $pdo->prepare("SELECT email FROM user WHERE ID = :user_id");
$stmtUser->execute(['user_id' => $order['ID_user']]);
$user = $stmtUser->fetch(PDO::FETCH_ASSOC);
$email = $user['email'] ?? 'N/A';

$stmt = $pdo->prepare("
    SELECT cp.ID_produs, cp.cantitate, cp.pret_unitar, p.Denumire 
    FROM comenzi_produse cp
    LEFT JOIN produs p ON cp.ID_produs = p.ID
    WHERE cp.ID_comanda = :order_id
");
$stmt->execute(['order_id' => $order_id]);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Detalii Comandă - Admin</title>
    <link rel="stylesheet" href="css/admin_comenzi_detalii.css">
    <style>
        body { font-family: Arial, sans-serif; }
        h1, h2 { text-align: center; }
        .order-info { width: 80%; margin: 20px auto; }
        .order-info p { line-height: 1.6; }
        .order-info form { margin-top: 10px; }
        table {
            width: 80%;
            margin: 20px auto;
            border-collapse: collapse;
        }
        table th, table td {
            border: 1px solid #ccc;
            padding: 10px;
            text-align: left;
        }
        table th {
            background-color: #f4f4f4;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
        }
        .status-label {
            display: inline-block;
            width: 120px;
        }
    </style>
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">
<main>
    <h1>Detalii Comandă</h1>
    <div class="order-info">
        <p><strong>ID Comandă:</strong> <?php echo htmlspecialchars($order['ID']); ?></p>
        <p><strong>ID Utilizator:</strong> <?php echo htmlspecialchars($order['ID_user']); ?></p>
        <p><strong>Email Client:</strong> <?php echo htmlspecialchars($email); ?></p>
        <p><strong>Data Comenzii:</strong> <?php echo htmlspecialchars($order['data_comanda']); ?></p>
        <p>
            <strong>Status Curent:</strong> <?php echo htmlspecialchars($order['status']); ?>
            <br><br>
        <form method="post" action="">
            <label for="new_status" class="status-label">Modifică Status:</label>
            <select name="new_status" id="new_status">

                <option value="plasata" <?php if($order['status'] === 'plasata') echo 'selected'; ?>>plasata</option>
                <option value="in procesare" <?php if($order['status'] === 'in procesare') echo 'selected'; ?>>in procesare</option>
                <option value="livrata" <?php if($order['status'] === 'livrata') echo 'selected'; ?>>livrata</option>
                <option value="anulata" <?php if($order['status'] === 'anulata') echo 'selected'; ?>>anulata</option>
            </select>
            <button type="submit" name="update_status">Actualizează</button>
        </form>
        </p>

        <p><strong>Adresă Livrare:</strong> <?php echo htmlspecialchars($order['adresa_livrare']); ?></p>
        <p><strong>Metoda Plată:</strong> <?php echo htmlspecialchars($order['metoda_plata']); ?></p>
        <p><strong>Total:</strong> <?php echo htmlspecialchars($order['total']); ?></p>
    </div>

    <h2>Produse Comandate</h2>
    <?php if (empty($products)): ?>
        <p style="text-align: center;">Nu există produse asociate acestei comenzi.</p>
    <?php else: ?>
        <table>
            <thead>
            <tr>
                <th>ID Produs</th>
                <th>Denumire Produs</th>
                <th>Cantitate</th>
                <th>Pret Unitar</th>
                <th>Subtotal</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($products as $product):
                $subtotal = $product['cantitate'] * $product['pret_unitar'];
                ?>
                <tr>
                    <td><?php echo htmlspecialchars($product['ID_produs']); ?></td>
                    <td><?php echo htmlspecialchars($product['Denumire'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($product['cantitate']); ?></td>
                    <td><?php echo htmlspecialchars($product['pret_unitar']); ?></td>
                    <td><?php echo htmlspecialchars($subtotal); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <a href="admin_comenzi.php" class="back-link">Înapoi la lista comenzilor</a>
</main>
</body>
</html>
