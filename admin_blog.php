<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

$database = new Database();
$pdo = $database->getConnection();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titlu = $_POST['titlu'];
    $continut = $_POST['continut'];
    $imagine = $_POST['imagine'] ?? null;
    $video = $_POST['video'] ?? null;

    $insertQuery = "INSERT INTO blog (titlu, continut, imagine, video) VALUES (:titlu, :continut, :imagine, :video)";
    $stmt = $pdo->prepare($insertQuery);
    $stmt->bindParam(':titlu', $titlu, PDO::PARAM_STR);
    $stmt->bindParam(':continut', $continut, PDO::PARAM_STR);
    $stmt->bindParam(':imagine', $imagine, PDO::PARAM_STR);
    $stmt->bindParam(':video', $video, PDO::PARAM_STR);

    if ($stmt->execute()) {
        header("Location: admin_blog.php?success=Articol adăugat!");
        exit();
    } else {
        echo "Eroare la adăugare!";
    }
}

$query = "SELECT * FROM blog ORDER BY created_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute();
$posts = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<head>
    <title>Admin - Blog</title>
    <link rel="stylesheet" href="css/admin_blog.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">

<header>
    <h1>Gestionare Blog</h1>
    <a href="admin_dashboard.php">Înapoi la Dashboard</a>
</header>

<main>
    <form method="post">
        <label>Titlu:</label>
        <input type="text" name="titlu" required>

        <label>Conținut:</label>
        <textarea name="continut" required></textarea>

        <label>Imagine (URL):</label>
        <input type="text" name="imagine">

        <label>Video (Embed URL YouTube):</label>
        <input type="text" name="video">

        <button type="submit">Adaugă Articol</button>
    </form>

    <h2>Articole existente</h2>
    <ul>
        <?php foreach ($posts as $post): ?>
            <li>
                <strong><?php echo htmlspecialchars($post['titlu']); ?></strong>
                <a href="admin_editeaza_blog.php?id=<?php echo $post['id'];?>">Editează</a>
                <a href="admin_sterge_blog.php?id=<?php echo $post['id'];?>" onclick="return confirm('Sigur ștergi acest articol?');">Șterge</a>
            </li>
        <?php endforeach; ?>
    </ul>
</main>

</body>
</html>
