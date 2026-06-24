<?php
include_once "config/database.php";
include_once "includes/header.php";

$categoryId = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($categoryId <= 0) {
    echo "<p>Invalid category.</p>";
    exit;
}

$database = new Database();
$pdo = $database->getConnection();

$categoryQuery = "SELECT Nume FROM categorie WHERE ID = :id";
$stmt = $pdo->prepare($categoryQuery);
$stmt->bindParam(':id', $categoryId, PDO::PARAM_INT);
$stmt->execute();
$category = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$category) {
    echo "<p>Categoria nu a fost gasită.</p>";
    exit;
}


$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$page = max($page, 1);
$productsPerPage = 8;
$offset = ($page - 1) * $productsPerPage;


$totalProductsQuery = "SELECT COUNT(*) as total FROM produs WHERE produs.ID_categorie = :id";
$stmt = $pdo->prepare($totalProductsQuery);
$stmt->bindParam(':id', $categoryId, PDO::PARAM_INT);
$stmt->execute();
$totalProducts = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalProducts / $productsPerPage);


$productQuery = "
    SELECT produs.ID, produs.Denumire, produs.Descriere, produs.Pret, 
           (SELECT imagini.path 
            FROM imagini_produs 
            INNER JOIN imagini ON imagini_produs.id_imagine = imagini.ID
            WHERE imagini_produs.id_produs = produs.ID
            LIMIT 1) AS Imagine
    FROM produs
    WHERE produs.ID_categorie = :id
    LIMIT :limit OFFSET :offset";
$stmt = $pdo->prepare($productQuery);
$stmt->bindParam(':id', $categoryId, PDO::PARAM_INT);
$stmt->bindParam(':limit', $productsPerPage, PDO::PARAM_INT);
$stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products in <?php echo htmlspecialchars($category['Nume']); ?></title>
    <link rel="stylesheet" href="css/produse.css">
</head>
<body>
<header>

</header>
<main>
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
                    <p>Preț: <?php echo htmlspecialchars($product['Pret']); ?> RON</p>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p>Nu sunt produse disponibile in aceasta categorie.</p>
        <?php endif; ?>
    </section>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <nav class="pagination">
            <ul>
                <?php if ($page > 1): ?>
                    <li><a href="?id=<?php echo $categoryId; ?>&page=<?php echo $page - 1; ?>">Pagina anterioara</a></li>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li>
                        <a href="?id=<?php echo $categoryId; ?>&page=<?php echo $i; ?>"
                           class="<?php echo $i == $page ? 'active' : ''; ?>">
                            <?php echo $i; ?>
                        </a>
                    </li>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <li><a href="?id=<?php echo $categoryId; ?>&page=<?php echo $page + 1; ?>">Pagina urmatoare</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    <?php endif; ?>
</main>
</body>
</html>
