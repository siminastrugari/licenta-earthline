<?php
include_once "config/database.php";
include_once "includes/header.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$productId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($productId <= 0) {
    echo "<p>Invalid product.</p>";
    exit;
}

$database = new Database();
$pdo = $database->getConnection();


$productQuery = "
    SELECT p.*, 
           (SELECT i.path 
            FROM imagini_produs ip
            INNER JOIN imagini i ON ip.id_imagine = i.ID
            WHERE ip.id_produs = p.ID
            LIMIT 1
           ) AS main_image
    FROM produs p
    WHERE p.ID = :id
";
$stmt = $pdo->prepare($productQuery);
$stmt->bindParam(':id', $productId, PDO::PARAM_INT);
$stmt->execute();
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "<p>Product not found.</p>";
    exit;
}
$imageQuery = "
    SELECT i.path 
    FROM imagini_produs ip
    INNER JOIN imagini i ON ip.id_imagine = i.ID
    WHERE ip.id_produs = :id
";
$imageStmt = $pdo->prepare($imageQuery);
$imageStmt->bindParam(':id', $productId, PDO::PARAM_INT);
$imageStmt->execute();
$images = $imageStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title><?php echo htmlspecialchars($product['Denumire']); ?> - Product Details</title>
    <link rel="stylesheet" href="css/detaliiprodus.css?v=1">
</head>
<body style="background: url('images/background3.jpg') no-repeat center center fixed; background-size: cover;">
<header>
</header>
<main>
    <section class="product-details">
        <div class="product-main">
            <div class="product-images">
                <img
                        id="mainImage"
                        src="<?php echo htmlspecialchars(!empty($product['main_image']) ? $product['main_image'] : 'images/placeholder.png'); ?>"
                        alt="<?php echo htmlspecialchars($product['Denumire']); ?>"
                >

                <?php if (count($images) > 0): ?>
                    <div class="additional-images">
                        <?php foreach ($images as $image): ?>
                            <img
                                    src="<?php echo htmlspecialchars($image['path']); ?>"
                                    alt="Additional Image"
                                    onclick="changeMainImage(this.src)"
                            >
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="product-info">
                <h2><?php echo htmlspecialchars($product['Denumire']); ?></h2>
                <p><?php echo htmlspecialchars($product['Descriere']); ?></p>
                <p>Preț: <strong><?php echo htmlspecialchars($product['Pret']); ?> RON</strong></p>
                <div class="buttons-row">
                    <form method="post" action="wishlist.php">
                        <input type="hidden" name="product_id" value="<?php echo $product['ID']; ?>">
                        <input type="hidden" name="action" value="add_to_wishlist">
                        <button type="submit">Add to Wishlist</button>
                    </form>

                    <form method="post" action="cos.php">
                        <input type="hidden" name="product_id" value="<?php echo $product['ID']; ?>">
                        <input type="hidden" name="action" value="add_to_cos">
                        <button type="submit">Adaugă în Coș</button>
                    </form>
                </div>

            </div>
        </div>
    </section>

    <section class="reviews-section">
        <h3>Recenzii:</h3>
        <?php
        $reviewsQuery = "
            SELECT r.rating, r.review_text, r.created_at, u.Nume AS user_name
            FROM reviews r
            INNER JOIN user u ON r.user_id = u.id
            WHERE r.product_id = :productId
            ORDER BY r.created_at DESC
        ";
        $stmt = $pdo->prepare($reviewsQuery);
        $stmt->bindParam(':productId', $productId, PDO::PARAM_INT);
        $stmt->execute();
        $reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($reviews) {
            echo '<div class="reviews-list">';
            foreach ($reviews as $review) {
                // Convert numeric rating to star icons
                $starCount = (int)$review['rating'];
                $maxStars = 5;
                $starsHTML = '';
                for ($i = 1; $i <= $maxStars; $i++) {
                    if ($i <= $starCount) {
                        $starsHTML .= '<span class="star star-filled">&#9733;</span>';
                    } else {
                        $starsHTML .= '<span class="star star-empty">&#9733;</span>';
                    }
                }
                echo '<div class="review">';
                echo '<div class="review-header">';
                echo '<span class="review-author">' . htmlspecialchars($review['user_name']) . '</span>';
                echo '<span class="review-rating">' . $starsHTML . '</span>';
                echo '</div>';
                echo '<div class="review-text">' . htmlspecialchars($review['review_text']) . '</div>';
                echo '<div class="review-date">Data: ' . htmlspecialchars($review['created_at']) . '</div>';
                echo '</div>';
            }
            echo '</div>';
        } else {
            echo "<p>Nu există recenzii pentru acest produs.</p>";
        }
        ?>

        <?php
        if (!isset($_SESSION['user_id'])) {
            echo "<p>Trebuie să te autentifici pentru a lăsa un review.</p>";
        } else {
            $userId = $_SESSION['user_id'];
            // Join comenzi and comenzi_produse to determine eligibility
            $orderCheckQuery = "
                SELECT c.ID
                FROM comenzi c
                INNER JOIN comenzi_produse cp ON c.ID = cp.id_comanda
                WHERE c.ID_user = :userId
                  AND cp.id_produs = :productId
                  AND c.status = 'livrata'
                LIMIT 1
            ";
            $stmt = $pdo->prepare($orderCheckQuery);
            $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
            $stmt->bindParam(':productId', $productId, PDO::PARAM_INT);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                echo '<p><a href="review_form.php?id=' . $productId . '">Adaugă un review</a></p>';
            } else {
                echo "<p></p>";
            }
        }
        ?>
    </section>

</main>
<script>
    function changeMainImage(newSrc) {
        const mainImage = document.getElementById('mainImage');
        mainImage.src = newSrc;
    }
</script>

</body>
</html>
