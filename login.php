<?php
include_once "config/database.php";
session_start();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (!empty($username) && !empty($password)) {
        try {
            $database = new Database();
            $pdo = $database->getConnection();

            $query = "SELECT * FROM user WHERE Email = :username";
            $stmt = $pdo->prepare($query);
            $stmt->bindParam(':username', $username, PDO::PARAM_STR);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                if (password_verify($password, $user['Parola'])) {
                    // Setează sesiunea
                    $_SESSION['user_id'] = $user['ID'];
                    $_SESSION['user_name'] = $user['Nume'];
                    $_SESSION['user_email'] = $user['Email'];
                    $_SESSION['role'] = $user['role'];

                    if ($user['role'] == 'admin') {
                        header("Location: admin_dashboard.php");
                        exit();
                    } else {
                        header("Location: index.php");
                        exit();
                    }
                } else {
                    $error = "Parola este incorectă.";
                }
            } else {
                $error = "Utilizatorul nu a fost găsit.";
            }
        } catch (PDOException $e) {
            $error = "Eroare la conectarea la baza de date: " . htmlspecialchars($e->getMessage());
        }
    } else {
        $error = "Te rugăm să completezi toate câmpurile.";
    }
}
?>

<!DOCTYPE html>
<head>
    <title>Login</title>
    <link rel="stylesheet" href="css/login.css">
</head>
<body style="background: url('images/BACKGROUND2.jpg') no-repeat center center fixed; background-size: cover; font-family: Arial, sans-serif; margin: 0; padding: 0; display: flex; justify-content: center; align-items: center; height: 100vh; color: #333;">
<main>
    <div class="login-container">
        <h2>Login</h2>
        <?php if (!empty($error)): ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <form action="login.php" method="POST">
            <div class="form-group">
                <label for="username">Email:</label>
                <input type="email" id="username" name="username" required>
            </div>
            <div class="form-group">
                <label for="password">Parola:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit" class="btn">Login</button>
        </form>
        <p>Nu ai un cont?
        <a href="register.php" class="btn register-btn">Creeaza cont</a>
        </p>
    </div>
</main>
</body>
</html>
