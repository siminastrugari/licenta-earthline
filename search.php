<?php
include_once "config/database.php";
include_once "includes/header.php";

$searchQuery = isset($_GET['query']) ? trim($_GET['query']) : '';

if (empty($searchQuery)) {
    echo "<p>Cauta...</p>";
    exit;
}

$database = new Database();
$pdo = $database->getConnection();

$productQuery = "
    SELECT produs.ID, produs.Denumire, produs.Descriere, produs.Pret, 
           (SELECT imagini.path 
            FROM imagini_produs 
            INNER JOIN imagini ON imagini_produs.id_imagine = imagini.ID
            WHERE imagini_produs.id_produs = produs.ID
            LIMIT 1) AS Imagine
    FROM produs
    WHERE produs.Denumire LIKE :search OR produs.Descriere LIKE :search";
$stmt = $pdo->prepare($productQuery);
$searchParam = '%' . $searchQuery . '%';
$stmt->bindParam(':search', $searchParam, PDO::PARAM_STR);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Results for "<?php echo htmlspecialchars($searchQuery); ?>"</title>
    <link rel="stylesheet" href="css/produse.css">
</head>
<body>
<main>
    <h1>Rezultatele cautării: "<?php echo htmlspecialchars($searchQuery); ?>"</h1>
    <section class="products-grid">
        <?php if (count($products) > 0): ?>
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-image">
                        <a href="detaliiprodus.php?id=<?php echo $product['ID']; ?>">
                            <img src="<?php echo htmlspecialchars(!empty($product['Imagine']) ? $product['Imagine'] : 'images/placeholder.png'); ?>" alt="<?php echo htmlspecialchars($product['Denumire']); ?>">
                        </a>
                    </div>
                    <h2>
                        <a href="detaliiprodus.php?id=<?php echo $product['ID']; ?>">
                            <?php echo htmlspecialchars($product['Denumire']); ?>
                        </a>
                    </h2>
                    <p><?php echo htmlspecialchars($product['Descriere']); ?></p>
                    <p>Preț: <?php echo htmlspecialchars($product['Pret']); ?> RON</p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Nu s-au gasit produse care sa corespunda cautarii tale.</p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
