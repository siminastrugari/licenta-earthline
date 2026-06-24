<?php
session_start();
include_once "config/database.php";
include_once "includes/header.php";


if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

$database = new Database();
$conn = $database->getConnection();


$queryUser = "SELECT ID AS user_id, Nume, Prenume, Email 
              FROM user 
              WHERE ID = :id
              LIMIT 1";
$stmtUser = $conn->prepare($queryUser);
$stmtUser->bindValue(':id', $user_id, PDO::PARAM_INT);
$stmtUser->execute();
$userDetails = $stmtUser->fetch(PDO::FETCH_ASSOC);

$updateMessage = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nume = trim($_POST['nume']);
    $prenume = trim($_POST['prenume']);
    $email = trim($_POST['email']);

    if (empty($nume) || empty($prenume) || empty($email)) {
        $updateMessage = "Numele, prenumele și email-ul sunt obligatorii.";
    } else {
        $queryUpdate = "UPDATE user 
                        SET Nume = :nume, Prenume = :prenume, Email = :email 
                        WHERE ID = :id";
        $stmtUpdate = $conn->prepare($queryUpdate);
        $stmtUpdate->bindValue(':nume', $nume, PDO::PARAM_STR);
        $stmtUpdate->bindValue(':prenume', $prenume, PDO::PARAM_STR);
        $stmtUpdate->bindValue(':email', $email, PDO::PARAM_STR);
        $stmtUpdate->bindValue(':id', $user_id, PDO::PARAM_INT);

        if ($stmtUpdate->execute()) {
            $updateMessage = "Datele au fost actualizate cu succes.";
            $stmtUser->execute();
            $userDetails = $stmtUser->fetch(PDO::FETCH_ASSOC);
        } else {
            $updateMessage = "A apărut o eroare la actualizarea datelor.";
        }
    }
}
?>

<main style="padding: 1rem;">
    <div class="settings-container" style="max-width: 600px; margin: 0 auto;">
        <h1>Setări Cont</h1>
        <?php if (!empty($updateMessage)) : ?>
            <div style="padding: 0.75rem; background: #f8f8f8; border: 1px solid #ddd; border-radius: 4px; margin-bottom: 1rem;">
                <?php echo htmlspecialchars($updateMessage); ?>
            </div>
        <?php endif; ?>

        <form method="post" action="">
            <fieldset style="border: 1px solid #ddd; padding: 1rem; border-radius: 5px;">
                <legend>Detalii personale</legend>
                <div style="margin-bottom: 1rem;">
                    <label for="nume">Nume:</label>
                    <input type="text" id="nume" name="nume" value="<?php echo htmlspecialchars($userDetails['Nume']); ?>" required>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label for="prenume">Prenume:</label>
                    <input type="text" id="prenume" name="prenume" value="<?php echo htmlspecialchars($userDetails['Prenume']); ?>" required>
                </div>
                <div style="margin-bottom: 1rem;">
                    <label for="email">Email:</label>
                    <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($userDetails['Email']); ?>" required>
                </div>
            </fieldset>

            <div style="margin-top: 1rem;">
                <button type="submit" style="padding: 0.75rem 1.5rem; background: #00af6e; color: #fff; border: none; border-radius: 4px;">Actualizează</button>
            </div>
        </form>
    </div>
</main>

<?php include 'include/footer.php'; ?>
