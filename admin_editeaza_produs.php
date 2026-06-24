<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

$database = new Database();
$pdo = $database->getConnection();

if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("Produs invalid!");
}

$id = intval($_GET['id']);

$query = "SELECT * FROM produs WHERE ID = :id";
$stmt = $pdo->prepare($query);
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$produs = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$produs) {
    die("Produsul nu există!");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $denumire = $_POST['denumire'];
    $pret = $_POST['pret'];
    $descriere = $_POST['descriere'];

    $updateQuery = "UPDATE produs SET Denumire = :denumire, Pret = :pret, Descriere = :descriere WHERE ID = :id";
    $stmt = $pdo->prepare($updateQuery);
    $stmt->bindParam(':denumire', $denumire, PDO::PARAM_STR);
    $stmt->bindParam(':pret', $pret, PDO::PARAM_STR);
    $stmt->bindParam(':descriere', $descriere, PDO::PARAM_STR);
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);

    if ($stmt->execute()) {
        header("Location: admin_produse.php?success=Produsul a fost actualizat!");
        exit();
    } else {
        echo "Eroare la actualizare!";
    }
}
?>

<!DOCTYPE html>
<head>
    <title>Editare Produs</title>
</head>
<body>

<header>
    <h1>Editare Produs</h1>
    <link rel="stylesheet" href="css/admin_editare_produs.css">
    <a href="admin_produse.php">Înapoi la Produse</a>
</header>

<main>
    <form method="post">
        <label>Denumire:</label>
        <input type="text" name="denumire" value="<?php echo htmlspecialchars($produs['Denumire']); ?>" required>

        <label>Preț:</label>
        <input type="number" name="pret" value="<?php echo htmlspecialchars($produs['Pret']); ?>" step="0.01" required>

        <label>Descriere:</label>
        <textarea name="descriere" required><?php echo htmlspecialchars($produs['Descriere']); ?></textarea>

        <button type="submit">Salvează Modificările</button>
    </form>
</main>

</body>
</html>
