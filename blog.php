<?php
session_start();
include "config/database.php";
include_once "includes/header.php";
$database = new Database();
$pdo = $database->getConnection();

$query = "SELECT * FROM blog ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Blog</title>
    <link rel="stylesheet" href="css/blog.css">
</head>
<body>
<main>
    <?php if (count($posts) > 0): ?>
        <div class="blog-container">
            <?php foreach ($posts as $post): ?>
                <div class="blog-card">
                    <?php if (!empty($post['imagine'])): ?>
                        <img src="<?php echo htmlspecialchars($post['imagine']); ?>" alt="Imagine articol">
                    <?php endif; ?>

                    <h2><?php echo htmlspecialchars($post['titlu']); ?></h2>
                    <p><?php echo substr(htmlspecialchars($post['continut']), 0, 150) . '...'; ?></p>

                    <a href="blog_detaliat.php?id=<?php echo $post['id']; ?>" class="btn">Citește mai mult</a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p>Nu s-au găsit articole.</p>
    <?php endif; ?>
</main>

</body>
</html>
