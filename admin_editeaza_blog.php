<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

$database = new Database();
$pdo = $database->getConnection();

if (!isset($_GET['id'])) {
    die("ID articol lipsă!");
}

$id = $_GET['id'];

$query = "SELECT * FROM blog WHERE id = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$article = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$article) {
    die("Articolul nu a fost găsit.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $titlu = $_POST['titlu'];
    $continut = $_POST['continut'];
    $imagine = $_POST['imagine'] ?? null;
    $video = $_POST['video'] ?? null;

    $updateQuery = "UPDATE blog SET titlu = :titlu, continut = :continut, imagine = :imagine, video = :video WHERE id = :id";
    $stmt = $pdo->prepare($updateQuery);
    $stmt->bindParam(':titlu', $titlu, PDO::PARAM_STR);
    $stmt->bindParam(':continut', $continut, PDO::PARAM_STR);
    $stmt->bindParam(':imagine', $imagine, PDO::PARAM_STR);
    $stmt->bindParam(':video', $video, PDO::PARAM_STR);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        header("Location: admin_blog.php?success=Articol actualizat!");
        exit();
    } else {
        echo "Eroare la actualizare!";
    }
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <title>Editează Articol</title>
    <link rel="stylesheet" href="css/admin_blog.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">

<header>
    <h1>Editează Articol</h1>
    <a href="admin_dashboard.php" class="dashboard-btn">Înapoi la Dashboard</a>
</header>

<main>
    <form method="post">
        <label>Titlu:</label>
        <input type="text" name="titlu" value="<?php echo htmlspecialchars($article['titlu']); ?>" required>

        <label>Conținut:</label>
        <textarea name="continut" required><?php echo htmlspecialchars($article['continut']); ?></textarea>

        <label>Imagine (URL):</label>
        <input type="text" name="imagine" value="<?php echo htmlspecialchars($article['imagine']); ?>">

        <label>Video (Embed URL YouTube/Vimeo):</label>
        <input type="text" name="video" value="<?php echo htmlspecialchars($article['video']); ?>">

        <button type="submit">Salvează Modificările</button>
    </form>
</main>

</body>
</html>
