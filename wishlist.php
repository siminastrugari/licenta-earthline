<?php
include_once "config/database.php";
include_once "includes/header.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo "<p>Trebuie sa te conectezi pentru a accesa wishlist-ul.</p>";
    exit;
}

$userId = $_SESSION['user_id'];

$database = new Database();
$pdo = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = intval($_POST['product_id'] ?? 0);

    if ($action === 'add_to_wishlist' && $productId > 0) {
        $stmt = $pdo->prepare("INSERT INTO wishlist (ID_user, ID_produs) 
                               VALUES (:user_id, :product_id) 
                               ON DUPLICATE KEY UPDATE ID_produs = ID_produs");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);

        if ($stmt->execute()) {
            header("Location: wishlist.php?success=Product added to wishlist!");
            exit;
        } else {
            echo "Error: Could not add product to wishlist.";
        }
    } elseif ($action === 'delete' && $productId > 0) {
        $stmt = $pdo->prepare("DELETE FROM wishlist WHERE ID_user = :user_id AND ID_produs = :product_id");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);
        $stmt->execute();
        header("Location: wishlist.php?success=Product removed from wishlist!");
        exit;
    } elseif ($action === 'add_to_cos' && $productId > 0) {

        $stmt = $pdo->prepare("
            INSERT INTO cos (ID_user, ID_produs, cantitate) 
            VALUES (:user_id, :product_id, 1) 
            ON DUPLICATE KEY UPDATE cantitate = cantitate + 1
        ");
        $stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindParam(':product_id', $productId, PDO::PARAM_INT);

        if ($stmt->execute()) {
            header("Location: wishlist.php?success=Product added to cos!");
            exit;
        } else {
            echo "Error: Could not add product to cos.";
        }
    }
}
$stmt = $pdo->prepare("
    SELECT produs.ID, produs.Denumire, produs.Pret, 
           (SELECT imagini.path 
            FROM imagini_produs 
            INNER JOIN imagini ON imagini_produs.id_imagine = imagini.ID
            WHERE imagini_produs.id_produs = produs.ID LIMIT 1) AS Imagine
    FROM wishlist
    INNER JOIN produs ON wishlist.ID_produs = produs.ID
    WHERE wishlist.ID_user = :user_id
");
$stmt->bindParam(':user_id', $userId, PDO::PARAM_INT);
$stmt->execute();
$wishlistItems = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Wishlist</title>
    <link rel="stylesheet" href="css/wishlist.css">
</head>
<body>
<header>
    <?php include_once "includes/header.php"; ?>
</header>

<main>
    <!-- Success message -->
    <div id="successMessage" class="success-message">
        <?php echo isset($_GET['success']) ? htmlspecialchars($_GET['success']) : ''; ?>
    </div>

    <section class="wishlist-container">
        <h1>My Wishlist</h1>

        <?php if (count($wishlistItems) > 0): ?>
            <?php foreach ($wishlistItems as $item): ?>
                <div class="wishlist-card">
                    <div class="wishlist-image">
                        <img src="<?php echo htmlspecialchars($item['Imagine'] ?: 'images/placeholder.png'); ?>"
                             alt="<?php echo htmlspecialchars($item['Denumire']); ?>">
                    </div>
                    <div class="wishlist-info">
                        <p class="product-title"><?php echo htmlspecialchars($item['Denumire']); ?></p>
                        <p class="product-price"><?php echo htmlspecialchars($item['Pret']); ?> LEI</p>
                        <div class="wishlist-actions">
                            <form method="post" action="wishlist.php" class="inline-form">
                                <input type="hidden" name="product_id" value="<?php echo $item['ID']; ?>">
                                <button type="submit" name="action" value="delete" class="delete-btn">🗑️</button>
                            </form>
                            <form method="post" action="cos.php" class="inline-form">
                                <input type="hidden" name="product_id" value="<?php echo $item['ID']; ?>">
                                <button type="submit" name="action" value="add_to_cos" class="add-btn">Adauga🛒</button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="empty-message">Your wishlist is empty. Start adding your favorite products!</p>
        <?php endif; ?>
    </section>
</main>

<footer>
    <?php include_once "include/footer.php"; ?>
</footer>
</body>
</html>
