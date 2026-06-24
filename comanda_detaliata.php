<?php
session_start();
include_once "config/database.php";
include_once "includes/header.php";


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$database = new Database();
$conn = $database->getConnection();


if (isset($_GET['id'])) {
    $order_id = intval($_GET['id']);


    $queryOrder = "SELECT ID, ID_user, data_comanda, total, status 
                   FROM comenzi 
                   WHERE ID = :id 
                   LIMIT 1";
    $stmtOrder = $conn->prepare($queryOrder);
    $stmtOrder->bindValue(':id', $order_id, PDO::PARAM_INT);
    $stmtOrder->execute();
    $order = $stmtOrder->fetch(PDO::FETCH_ASSOC);

    if (!$order) {
        echo "<p>Comanda nu a fost găsită.</p>";
        exit;
    }

    if ($order['ID_user'] != $_SESSION['user_id']) {
        echo "<p>Nu aveți permisiunea de a vizualiza această comandă.</p>";
        exit;
    }

    $queryItems = "SELECT 
                       cp.cantitate, 
                       cp.pret_unitar, 
                       p.Denumire AS product_name
                   FROM comenzi_produse cp
                   JOIN produs p ON cp.ID_produs = p.ID
                   WHERE cp.ID_comanda = :order_id";
    $stmtItems = $conn->prepare($queryItems);
    $stmtItems->bindValue(':order_id', $order_id, PDO::PARAM_INT);
    $stmtItems->execute();
    $orderItems = $stmtItems->fetchAll(PDO::FETCH_ASSOC);

} else {
    echo "<p>ID-ul comenzii nu este specificat.</p>";
    exit;
}
?>

<main style="padding: 1rem;">
    <div class="order-details-container" style="max-width: 1200px; margin: 0 auto;">
        <h1>Detalii Comandă</h1>
        <p><strong>Data comenzii:</strong> <?php echo htmlspecialchars($order['data_comanda']); ?></p>
        <p><strong>Total:</strong> <?php echo htmlspecialchars($order['total']); ?> Lei</p>
        <p><strong>Status:</strong> <?php echo htmlspecialchars($order['status']); ?></p>

        <h2>Produse comandate:</h2>
        <?php if ($orderItems && count($orderItems) > 0): ?>
            <table style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
                <thead>
                <tr style="background-color: #f0f0f0;">
                    <th style="padding: 0.5rem; border: 1px solid #ccc;">Produs</th>
                    <th style="padding: 0.5rem; border: 1px solid #ccc;">Cantitate</th>
                    <th style="padding: 0.5rem; border: 1px solid #ccc;">Preț unitar</th>
                    <th style="padding: 0.5rem; border: 1px solid #ccc;">Subtotal</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach($orderItems as $item):
                    // Calculăm subtotalul pentru fiecare produs
                    $subtotal = $item['cantitate'] * $item['pret_unitar'];
                    ?>
                    <tr>
                        <td style="padding: 0.5rem; border: 1px solid #ccc;">
                            <?php echo htmlspecialchars($item['product_name']); ?>
                        </td>
                        <td style="padding: 0.5rem; border: 1px solid #ccc; text-align: center;">
                            <?php echo htmlspecialchars($item['cantitate']); ?>
                        </td>
                        <td style="padding: 0.5rem; border: 1px solid #ccc; text-align: center;">
                            <?php echo htmlspecialchars($item['pret_unitar']); ?> Lei
                        </td>
                        <td style="padding: 0.5rem; border: 1px solid #ccc; text-align: center;">
                            <?php echo htmlspecialchars($subtotal); ?> Lei
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Nu s-au găsit produse pentru această comandă.</p>
        <?php endif; ?>
    </div>
</main>

<?php include_once "include/footer.php"; ?>
