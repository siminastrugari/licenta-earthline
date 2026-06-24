<?php
session_start();
include_once "config/database.php";
include_once "includes/header.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$database = new Database();
$conn = $database->getConnection();
$queryUser = "SELECT ID AS user_id, Nume, Prenume, Email, Role
              FROM user
              WHERE ID = :id
              LIMIT 1";
$stmtUser = $conn->prepare($queryUser);
$stmtUser->bindValue(':id', $user_id, PDO::PARAM_INT);
$stmtUser->execute();
$userDetails = $stmtUser->fetch(PDO::FETCH_ASSOC);

$queryOrders = "SELECT ID, data_comanda, total, status
                FROM comenzi
                WHERE ID_user = :id
                ORDER BY data_comanda DESC";
$stmtOrders = $conn->prepare($queryOrders);
$stmtOrders->bindValue(':id', $user_id, PDO::PARAM_INT);
$stmtOrders->execute();
$orders = $stmtOrders->fetchAll(PDO::FETCH_ASSOC);
?>

<main style="padding: 1rem;">
    <div class="profile-container" style="max-width: 1200px; margin: 0 auto;">
        <h1>Profilul meu</h1>

        <section class="account-details" style="margin-bottom: 2rem; padding: 1rem; border: 1px solid #ddd; border-radius: 5px;">
            <h2>Detalii cont</h2>
            <?php if ($userDetails): ?>
                <p><strong>Nume:</strong> <?php echo htmlspecialchars($userDetails['Nume']); ?></p>
                <p><strong>Prenume:</strong> <?php echo htmlspecialchars($userDetails['Prenume']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($userDetails['Email']); ?></p>
            <?php else: ?>
                <p>Nu s-au găsit detalii pentru contul dumneavoastră.</p>
            <?php endif; ?>
        </section>
        <div style="margin-top: 1rem; margin-bottom: 2rem; text-align: left;">
            <a href="setari_cont.php" style="padding: 0.75rem 1.5rem; background: #00af6e; color: #fff; text-decoration: none; border-radius: 4px;">Setări cont</a>
        </div>

        <section class="order-history" style="padding: 1rem; border: 1px solid #ddd; border-radius: 5px;">
            <h2>Comenzile mele</h2>
            <?php if ($orders && count($orders) > 0): ?>
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                    <tr style="background: #f0f0f0;">
                        <th style="padding: 0.5rem; border: 1px solid #ccc;">ID Comandă</th>
                        <th style="padding: 0.5rem; border: 1px solid #ccc;">Data</th>
                        <th style="padding: 0.5rem; border: 1px solid #ccc;">Total</th>
                        <th style="padding: 0.5rem; border: 1px solid #ccc;">Status</th>
                        <th style="padding: 0.5rem; border: 1px solid #ccc;">Detalii</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach($orders as $order): ?>
                        <tr>
                            <td style="padding: 0.5rem; border: 1px solid #ccc;"><?php echo htmlspecialchars($order['ID']); ?></td>
                            <td style="padding: 0.5rem; border: 1px solid #ccc;"><?php echo htmlspecialchars($order['data_comanda']); ?></td>
                            <td style="padding: 0.5rem; border: 1px solid #ccc;"><?php echo htmlspecialchars($order['total']); ?> Lei</td>
                            <td style="padding: 0.5rem; border: 1px solid #ccc;"><?php echo htmlspecialchars($order['status']); ?></td>
                            <td style="padding: 0.5rem; border: 1px solid #ccc;">
                                <a href="comanda_detaliata.php?id=<?php echo $order['ID']; ?>" style="text-decoration: none; color: #00af6e;">Vezi detalii</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p>Nu ați plasat încă nicio comandă.</p>
            <?php endif; ?>
        </section>

    </div>
</main>

<?php include 'include/footer.php'; ?>
