<?php
include_once "config/database.php";
$error = '';
$success = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);

    if (!empty($first_name) && !empty($last_name) && !empty($email) && !empty($password) && $password === $confirm_password) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = "Adresa de email este invalidă.";
        } else {
            try {
                $database = new Database();
                $pdo = $database->getConnection();

                $query = "SELECT * FROM user WHERE Email = :email";
                $stmt = $pdo->prepare($query);
                $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                $stmt->execute();
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    $error = "Un cont cu această adresă de email există deja.";
                } else {

                    $hashed_password = password_hash($password, PASSWORD_BCRYPT);


                    $query = "INSERT INTO user (Nume, Prenume, Email, Parola) VALUES (:first_name, :last_name, :email, :password)";
                    $stmt = $pdo->prepare($query);
                    $stmt->bindParam(':first_name', $first_name, PDO::PARAM_STR);
                    $stmt->bindParam(':last_name', $last_name, PDO::PARAM_STR);
                    $stmt->bindParam(':email', $email, PDO::PARAM_STR);
                    $stmt->bindParam(':password', $hashed_password, PDO::PARAM_STR);
                    $stmt->execute();

                    $success = "Cont creat cu succes. <a href='login.php'>Loghează-te</a>";
                }
            } catch (PDOException $e) {
                $error = "Eroare la conectarea la baza de date: " . htmlspecialchars($e->getMessage());
            }
        }
    } else {
        $error = "Te rugăm să completezi toate câmpurile și să te asiguri că parolele coincid.";
    }
}
?>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover; font-family: Arial, sans-serif; margin: 0; padding: 0; display: flex; justify-content: center; align-items: center; height: 100vh; color: #333;">
<main>
    <link rel="stylesheet" href="css/creeazacont.css">
    <div class="register-container">
        <h2>Creează cont</h2>
        <?php if (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p class="success"><?php echo $success; ?></p>
        <?php endif; ?>
        <form action="register.php" method="POST">
            <div class="form-group">
                <label for="first_name">Nume:</label>
                <input type="text" id="first_name" name="first_name" required>
            </div>
            <div class="form-group">
                <label for="last_name">Prenume:</label>
                <input type="text" id="last_name" name="last_name" required>
            </div>
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">Parola:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirmă Parola:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
            </div>
            <button type="submit" class="btn">Creează</button>
        </form>
    </div>
</main>
</body>
</html>
