<?php
session_start();
include "config/database.php";

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Articol inexistent.");
}

$database = new Database();
$pdo = $database->getConnection();

$query = "SELECT * FROM blog WHERE id = :id";
$stmt = $pdo->prepare($query);
$stmt->bindValue(':id', (int)$_GET['id'], PDO::PARAM_INT);
$stmt->execute();

$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    die("Articolul nu a fost găsit.");
}

function convertYoutubeToEmbed($url) {
    if (empty($url)) {
        return '';
    }

    if (preg_match('/youtube\.com\/watch\?v=([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    if (preg_match('/youtu\.be\/([a-zA-Z0-9_-]+)/', $url, $matches)) {
        return "https://www.youtube.com/embed/" . $matches[1];
    }

    return '';
}

function renderArticleContent($content) {
    $lines = preg_split("/\r\n|\n|\r/", trim($content));
    $inList = false;
    $listType = '';

    foreach ($lines as $line) {
        $line = trim($line);

        if ($line === '') {
            continue;
        }

        if (preg_match('/^##\s+(.+)/u', $line, $matches)) {
            if ($inList) {
                echo "</" . $listType . ">";
                $inList = false;
            }

            echo "<h2>" . htmlspecialchars($matches[1]) . "</h2>";
            continue;
        }

        if (preg_match('/^###\s+(.+)/u', $line, $matches)) {
            if ($inList) {
                echo "</" . $listType . ">";
                $inList = false;
            }

            echo "<h3>" . htmlspecialchars($matches[1]) . "</h3>";
            continue;
        }

        if (preg_match('/^[-*•]\s+(.+)/u', $line, $matches)) {
            if (!$inList || $listType !== 'ul') {
                if ($inList) {
                    echo "</" . $listType . ">";
                }

                echo "<ul class='eco-list'>";
                $inList = true;
                $listType = 'ul';
            }

            echo "<li>" . htmlspecialchars($matches[1]) . "</li>";
            continue;
        }

        if (preg_match('/^\d+\.\s+(.+)/u', $line, $matches)) {
            if (!$inList || $listType !== 'ol') {
                if ($inList) {
                    echo "</" . $listType . ">";
                }

                echo "<ol class='eco-list'>";
                $inList = true;
                $listType = 'ol';
            }

            echo "<li>" . htmlspecialchars($matches[1]) . "</li>";
            continue;
        }

        if ($inList) {
            echo "</" . $listType . ">";
            $inList = false;
        }

        if (str_ends_with($line, ':')) {
            echo "<p class='lead-line'><strong>" . htmlspecialchars($line) . "</strong></p>";
        } else {
            echo "<p>" . htmlspecialchars($line) . "</p>";
        }
    }

    if ($inList) {
        echo "</" . $listType . ">";
    }
}

$embedUrl = convertYoutubeToEmbed($article['video'] ?? '');
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($article['titlu']); ?></title>

    <link rel="stylesheet" href="css/blog_detaliat.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Merriweather:wght@700&display=swap" rel="stylesheet">
</head>

<body>

<header class="blog-header">
    <div class="header-inner">
        <a href="blog.php" class="back-link">← Înapoi la blog</a>
        <h1><?php echo htmlspecialchars($article['titlu']); ?></h1>
    </div>
</header>

<main class="article-wrapper">
    <article class="article">

        <?php if (!empty($article['imagine']) && file_exists($article['imagine'])): ?>
            <img
                    src="<?php echo htmlspecialchars($article['imagine']); ?>"
                    alt="<?php echo htmlspecialchars($article['titlu']); ?>"
                    class="article-image"
            >
        <?php endif; ?>

        <div class="article-content">
            <?php renderArticleContent($article['continut']); ?>
        </div>

        <?php if (!empty($embedUrl)): ?>
            <div class="video-container">
                <iframe
                        src="<?php echo htmlspecialchars($embedUrl); ?>"
                        title="Video articol"
                        frameborder="0"
                        allowfullscreen>
                </iframe>
            </div>
        <?php endif; ?>

    </article>
</main>

<button id="backToTop" title="Înapoi sus">↑</button>

<script>
    const backToTop = document.getElementById("backToTop");

    window.addEventListener("scroll", () => {
        backToTop.style.display = window.scrollY > 300 ? "block" : "none";
    });

    backToTop.addEventListener("click", () => {
        window.scrollTo({ top: 0, behavior: "smooth" });
    });
</script>

</body>
</html>