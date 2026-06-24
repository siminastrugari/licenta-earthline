<?php
session_start();
include "config/database.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Acces interzis!");
}

$database = new Database();
$pdo = $database->getConnection();

$categorii = [];
$catStmt = $pdo->query("SELECT ID, Nume FROM categorie");
if ($catStmt) {
    $categorii = $catStmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $denumire = $_POST['denumire'];
    $descriere = $_POST['descriere'];
    $pret = $_POST['pret'];
    $id_categorie = $_POST['id_categorie'];
    $stoc = $_POST['stoc'];

    $query = "INSERT INTO produs (Denumire, Descriere, Pret, ID_categorie, Stoc) 
              VALUES (:denumire, :descriere, :pret, :id_categorie, :stoc)";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':denumire', $denumire);
    $stmt->bindParam(':descriere', $descriere);
    $stmt->bindParam(':pret', $pret);
    $stmt->bindParam(':id_categorie', $id_categorie);
    $stmt->bindParam(':stoc', $stoc);

    if ($stmt->execute()) {
        header("Location: admin_produse.php?success=Produs adăugat!");
        exit();
    } else {
        echo "Eroare la adăugare!";
    }
}
?>

<!DOCTYPE html>
<head>
    <title>Adaugă Produs</title>
    <link rel="stylesheet" href="css/admin_adauga_produse.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover;">
<header>
    <h1>Adaugă un Produs</h1>
    <a href="admin_produse.php" class="dashboard-link">Înapoi la Produse</a>
</header>

<main>
    <form method="post">
        <label for="denumire">Denumire:</label>
        <input type="text" name="denumire" id="denumire" required>

        <label for="descriere">Descriere:</label>
        <textarea name="descriere" id="descriere" rows="4" required></textarea>

        <label for="pret">Preț (RON):</label>
        <input type="number" name="pret" id="pret" step="0.01" required>

        <label for="id_categorie">Categorie:</label>
        <select name="id_categorie" id="id_categorie" required>
            <option value="">-- Selectează categoria --</option>
            <?php foreach ($categorii as $categorie): ?>
                <option value="<?= $categorie['ID'] ?>"><?= htmlspecialchars($categorie['Nume']) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="stoc">Stoc:</label>
        <input type="number" name="stoc" id="stoc" required>

        <button type="submit">Adaugă Produs</button>
    </form>
</main>

</body>
</html>
