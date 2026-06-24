<?php
include_once "config/database.php";
include_once "includes/header.php";

$database = new Database();
$pdo = $database->getConnection();
$query = "SELECT * FROM categorie";
$stmt = $pdo->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<head>
    <title>Categoriile Noastre</title>
    <link rel="stylesheet" href="css/categorie.css">
</head>
<body>
<header>
</header>
<main>
    <section class="categories-grid">
        <?php foreach ($categories as $category): ?>
            <div class="category-card">
                <a href="produse.php?id=<?php echo $category['ID']; ?>">

                <div class="category-image">
                        <img src="<?php echo htmlspecialchars($category['Imagine']); ?>" alt="<?php echo htmlspecialchars($category['Nume']); ?>">
                    </div>
                    <h2><?php echo htmlspecialchars($category['Nume']); ?></h2>
                </a>
            </div>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
