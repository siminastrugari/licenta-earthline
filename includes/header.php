<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Earthline</title>
    <link rel="stylesheet" href="css/header.css">
</head>
<body>
<header>
    <div class="header-container">
        <div class="header-left">
            <div class="logo">
                <a href="index.php">
                    <img src="images/logoo.jpg" alt="Earthline Logo">
                </a>
            </div>
            <nav class="main-nav">
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="categorie.php">Magazin</a></li>
                    <li><a href="blog.php">Blog</a></li>
                </ul>
            </nav>
        </div>
        <div class="search-bar">
            <form action="search.php" method="GET">
                <input type="text" name="query" placeholder="Caută...">
                <button type="submit">Caută</button>
            </form>
        </div>
        <div class="header-right">
            <a href="wishlist.php" class="icon-btn" title="Wishlist">
                &#x2764;
            </a>
            <a href="cos.php" class="icon-btn" title="Cart">
                &#x1F6D2;
            </a>
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="profil.php" class="icon-btn" title="Profil">&#128100;</a>
                <a href="logout.php" class="btn">Logout</a>
            <?php else: ?>
                <a href="login.php" class="btn">Login</a>
            <?php endif; ?>
        </div>
    </div>
</header>
</body>
</html>
