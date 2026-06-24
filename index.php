<?php
include_once "config/database.php";
include_once "includes/header.php";
$database = new Database();
$conn = $database->getConnection();

$query = "SELECT id, titlu, continut, imagine 
          FROM blog
          ORDER BY created_at DESC
          LIMIT 1";
$stmt = $conn->prepare($query);
$stmt->execute();
$latestArticle = $stmt->fetch(PDO::FETCH_ASSOC);
?>
<main style="padding: 1rem;">
    <div class="homepage" style="background: linear-gradient(to bottom, rgba(51,92,58,0.8), rgba(35,48,38,0.8)), url('images/background.jpg'); background-size: cover; background-position: center; background-repeat: no-repeat; padding: 3rem 1rem; margin-bottom: 2rem;">
        <h1>Schimbarea începe aici. Bine ai venit la Earthline!</h1>
        <p>„Fii schimbarea pe care o vrei în lume. Alege eco”.</p>
        <a href="categorie.php" class="btn">CUMPARA ACUM</a>
    </div>

    <?php if ($latestArticle): ?>
        <section style="display: flex; align-items: center; justify-content: center; background: #fff; padding: 3rem 1rem; margin: 2rem 0; border-radius: 5px;">
            <div style="flex: 1; max-width: 600px; padding-right: 2rem;">
                <h2 style="font-size: 2rem; margin-bottom: 1rem;">
                    <?php echo htmlspecialchars($latestArticle['titlu']); ?>
                </h2>
                <p style="font-size: 1.1rem; line-height: 1.5; margin-bottom: 2rem;">
                    <?php
                    $cleanContent = strip_tags($latestArticle['continut']);
                    $excerpt = mb_substr($cleanContent, 0, 150) . '...';
                    echo htmlspecialchars($excerpt);
                    ?>
                </p>

                <a href="blog_detaliat.php?id=<?php echo $latestArticle['id']; ?>"
                   style="background: #00af6e; color: #fff; padding: 0.75rem 1.5rem; text-decoration: none; border-radius: 4px; font-weight: bold;">
                    Citește mai mult
                </a>
            </div>
            <div style="flex: 1; max-width: 600px; text-align: center;">
                <?php if (!empty($latestArticle['imagine'])): ?>
                    <img src="<?php echo htmlspecialchars($latestArticle['imagine']); ?>"
                         alt="<?php echo htmlspecialchars($latestArticle['titlu']); ?>"
                         style="max-width: 300px; width: 100%; height: auto; border-radius: 5px;" />
                <?php else: ?>
                    <img src="images/default.jpg" alt="Imagine indisponibilă"
                         style="max-width: 300px; width: 100%; height: auto; border-radius: 5px;" />
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php
    $randomQuery = "
        SELECT produs.ID, produs.Denumire, produs.Descriere, produs.Pret, 
               (SELECT imagini.path 
                FROM imagini_produs 
                INNER JOIN imagini ON imagini_produs.id_imagine = imagini.ID
                WHERE imagini_produs.id_produs = produs.ID
                LIMIT 1) AS Imagine
        FROM produs
        ORDER BY RAND()
        LIMIT 5";
    $stmt = $conn->prepare($randomQuery);
    $stmt->execute();
    $recommendedProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <section class="recommended-products" style="padding: 2rem 1rem; background: #fff; margin: 2rem 0; border-radius: 5px;">
        <h2 style="text-align: center; margin-bottom: 1rem; color: #333;">Produse Recomandate</h2>
        <div class="products-grid" style="display: flex; flex-wrap: wrap; gap: 1rem; justify-content: center;">
            <?php if (count($recommendedProducts) > 0): ?>
                <?php foreach ($recommendedProducts as $product): ?>
                    <div class="product-card" style="background: #f9f9f9; border: 1px solid #ddd; border-radius: 5px; padding: 1rem; width: 200px; text-align: center; box-shadow: 0 0 5px rgba(0,0,0,0.1);">
                        <div class="product-image" style="width: 100%; height: 200px; overflow: hidden; display: flex; justify-content: center; align-items: center;">
                            <a href="detaliiprodus.php?id=<?php echo $product['ID']; ?>" style="display: block; width: 100%; height: 100%;">
                                <img src="<?php echo htmlspecialchars(!empty($product['Imagine']) ? $product['Imagine'] : 'images/placeholder.png'); ?>"
                                     alt="<?php echo htmlspecialchars($product['Denumire']); ?>"
                                     style="max-width: 100%; max-height: 100%; object-fit: contain;" />
                            </a>
                        </div>
                        <h3 style="font-size: 1.1rem; margin: 0.5rem 0; color: #333;">
                            <a href="detaliiprodus.php?id=<?php echo $product['ID']; ?>" style="text-decoration: none; color: inherit;">
                                <?php echo htmlspecialchars($product['Denumire']); ?>
                            </a>
                        </h3>
                        <p style="font-size: 0.9rem; color: #333;">Preț: <?php echo htmlspecialchars($product['Pret']); ?> RON</p>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="text-align: center; color: #333;">Nu sunt produse recomandate.</p>
            <?php endif; ?>
        </div>

        <div style="margin-bottom: 2rem;">
            <?php include 'categorie.php'; ?>
        </div>
    </section>
</main>

<script src="js/main.js"></script>
</body>
</html>
<?php include 'include/footer.php'; ?>
