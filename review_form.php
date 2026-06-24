<?php
session_start();
include_once "config/database.php";

if (!isset($_SESSION['user_id'])) {
    echo "Trebuie să te autentifici.";
    exit;
}

$database = new Database();
$pdo = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userId = $_SESSION['user_id'];
    $productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
    $rating = isset($_POST['rating']) ? intval($_POST['rating']) : 0;
    $reviewText = isset($_POST['review_text']) ? trim($_POST['review_text']) : '';

    if ($productId <= 0 || $rating < 1 || $rating > 5 || empty($reviewText)) {
        die("Datele trimise nu sunt complete sau sunt invalide.");
    }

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

    if ($stmt->rowCount() === 0) {
        die("Nu poți adăuga review pentru acest produs deoarece nu ai nicio comandă livrată pentru el.");
    }
    $insertReviewQuery = "INSERT INTO reviews (user_id, product_id, rating, review_text) VALUES (:userId, :productId, :rating, :reviewText)";
    $stmt = $pdo->prepare($insertReviewQuery);
    $stmt->bindParam(':userId', $userId, PDO::PARAM_INT);
    $stmt->bindParam(':productId', $productId, PDO::PARAM_INT);
    $stmt->bindParam(':rating', $rating, PDO::PARAM_INT);
    $stmt->bindParam(':reviewText', $reviewText, PDO::PARAM_STR);

    if ($stmt->execute()) {

        header("Location: detaliiprodus.php?id=" . $productId);
        exit;
    } else {
        echo "A apărut o problemă la trimiterea review-ului. Te rugăm să încerci din nou.";
    }
} else {

    $productId = isset($_GET['id']) ? intval($_GET['id']) : 0;
    if ($productId <= 0) {
        echo "Produs invalid.";
        exit;
    }
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Adaugă un review</title>
        <link rel="stylesheet" href="css/review_form.css">
    </head>
    <body>
    <h3>Lasă un review pentru acest produs</h3>
    <form action="review_form.php" method="post" class="review-form">
        <input type="hidden" name="product_id" value="<?php echo $productId; ?>">

        <label for="rating">Notează produsul:</label>
        <div class="star-rating">
            <input type="radio" id="star5" name="rating" value="5" required />
            <label for="star5" title="5 stele"></label>

            <input type="radio" id="star4" name="rating" value="4" />
            <label for="star4" title="4 stele"></label>

            <input type="radio" id="star3" name="rating" value="3" />
            <label for="star3" title="3 stele"></label>

            <input type="radio" id="star2" name="rating" value="2" />
            <label for="star2" title="2 stele"></label>

            <input type="radio" id="star1" name="rating" value="1" />
            <label for="star1" title="1 stea"></label>
        </div>

        <br>
        <label for="review_text">Opinia ta:</label>
        <textarea id="review_text" name="review_text" rows="4" placeholder="Scrie review-ul aici..." required></textarea>

        <br>
        <button type="submit">Trimite review</button>
    </form>
    </body>
    </html>
    <?php
}
?>
