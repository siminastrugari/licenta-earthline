<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit();
}
?>

<!DOCTYPE html>
<head>
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="css/admin.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">
<header>
    <h1>Panou de Administrare</h1>
    <nav>
        <a href="admin_comenzi.php">🛒 Comenzi</a>
        <a href="admin_produse.php">📦 Produse</a>
        <a href="admin_blog.php">📝 Blog</a>
        <a href="logout.php" class="logout-btn"> Logout</a>
    </nav>
</header>

<main>
    <h2>Bine ai venit, Admin!</h2>
    <p>Gestionați comenzile, produsele și blogul magazinului.</p>

    <div class="dashboard-container">
        <div class="card">
            <h3>📦 Produse</h3>
            <p>Administrează și editează produsele din magazin.</p>
            <a href="admin_produse.php" class="btn">Gestionare Produse</a>
        </div>

        <div class="card">
            <h3>🛒 Comenzi</h3>
            <p>Vizualizează și gestionează comenzile clienților.</p>
            <a href="admin_comenzi.php" class="btn">Gestionare Comenzi</a>
        </div>

        <div class="card">
            <h3>📝 Blog</h3>
            <p>Administrează și editează articolele de pe blog.</p>
            <a href="admin_blog.php" class="btn">Administrează Blog</a>
        </div>
    </div>
</main>
</body>
</html>
