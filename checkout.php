<?php
include_once "config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die("Te rog autentifică-te pentru a finaliza comanda.");
}

$userId = $_SESSION['user_id'];
$database = new Database();
$pdo = $database->getConnection();

$successMessage = '';
$errorMessage = '';

function isValidCardData($cardNumber, $expDate, $cvv, $titular) {
    if (!preg_match('/^\d{16}$/', $cardNumber)) return false;
    if (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $expDate)) return false;
    if (!preg_match('/^\d{3}$/', $cvv)) return false;
    if (!preg_match('/^[a-zA-Z\s]+$/', $titular)) return false;
    if (empty(trim($titular))) return false;

    [$expMonth, $expYear] = explode('/', $expDate);
    $expYear = intval('20' . $expYear);
    $expMonth = intval($expMonth);

    $currentYear = intval(date('Y'));
    $currentMonth = intval(date('m'));

    return !($expYear < $currentYear || ($expYear === $currentYear && $expMonth < $currentMonth));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $nume = trim($_POST['nume'] ?? '');
    $prenume = trim($_POST['prenume'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefon = trim($_POST['telefon'] ?? '');
    $regiune = trim($_POST['regiune'] ?? '');
    $judet = trim($_POST['judet'] ?? '');
    $localitate = trim($_POST['localitate'] ?? '');
    $adresa = trim($_POST['adresa'] ?? '');
    $adresa2 = trim($_POST['adresa2'] ?? '');
    $cod_postal = trim($_POST['cod_postal'] ?? '');
    $plata = trim($_POST['plata'] ?? '');

    $card_number = trim($_POST['card_number'] ?? '');
    $exp_date = trim($_POST['exp_date'] ?? '');
    $cvv = trim($_POST['cvv'] ?? '');
    $titular = trim($_POST['titular'] ?? '');

    if (
        empty($nume) || empty($prenume) || empty($email) || empty($telefon) ||
        empty($adresa) || empty($localitate) || empty($cod_postal) ||
        empty($judet) || empty($plata)
    ) {
        $errorMessage = "Te rugăm completează toate câmpurile obligatorii.";

    } elseif ($plata === 'card' && !isValidCardData($card_number, $exp_date, $cvv, $titular)) {
        $errorMessage = "Datele cardului nu sunt valide.";

    } else {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                SELECT 
                    c.ID_produs, 
                    c.cantitate, 
                    p.Denumire, 
                    p.Pret, 
                    p.Stoc
                FROM cos c
                INNER JOIN produs p ON c.ID_produs = p.ID
                WHERE c.ID_user = :user_id
                FOR UPDATE
            ");
            $stmt->execute(['user_id' => $userId]);
            $cosItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (empty($cosItems)) {
                $pdo->rollBack();
                $errorMessage = "Coșul tău este gol!";
            } else {
                foreach ($cosItems as $item) {
                    if (intval($item['cantitate']) > intval($item['Stoc'])) {
                        $pdo->rollBack();
                        $errorMessage = "Produsul \"" . $item['Denumire'] . "\" are doar " . intval($item['Stoc']) . " bucăți în stoc.";
                        break;
                    }
                }

                if (empty($errorMessage)) {
                    $total = 0;

                    foreach ($cosItems as $item) {
                        $total += floatval($item['Pret']) * intval($item['cantitate']);
                    }

                    $fullAdresa = $adresa;

                    if (!empty($adresa2)) {
                        $fullAdresa .= ", " . $adresa2;
                    }

                    $fullAdresa .= ", " . $localitate . ", " . $judet . ", " . $cod_postal . ", " . $regiune;

                    $stmt = $pdo->prepare("
                        INSERT INTO comenzi (ID_user, total, adresa_livrare, metoda_plata) 
                        VALUES (:user_id, :total, :adresa, :plata)
                    ");
                    $stmt->execute([
                        'user_id' => $userId,
                        'total' => $total,
                        'adresa' => $fullAdresa,
                        'plata' => $plata
                    ]);

                    $orderId = $pdo->lastInsertId();

                    $stmtInsertProduct = $pdo->prepare("
                        INSERT INTO comenzi_produse 
                        (ID_comanda, ID_produs, cantitate, pret_unitar) 
                        VALUES 
                        (:order_id, :product_id, :cantitate, :pret)
                    ");

                    $stmtUpdateStock = $pdo->prepare("
                        UPDATE produs
                        SET Stoc = Stoc - :cantitate
                        WHERE ID = :product_id AND Stoc >= :cantitate
                    ");

                    foreach ($cosItems as $item) {
                        $stmtInsertProduct->execute([
                            'order_id' => $orderId,
                            'product_id' => $item['ID_produs'],
                            'cantitate' => $item['cantitate'],
                            'pret' => $item['Pret']
                        ]);

                        $stmtUpdateStock->execute([
                            'cantitate' => $item['cantitate'],
                            'product_id' => $item['ID_produs']
                        ]);

                        if ($stmtUpdateStock->rowCount() === 0) {
                            throw new Exception("Stoc insuficient pentru produsul " . $item['Denumire']);
                        }
                    }

                    $stmt = $pdo->prepare("DELETE FROM cos WHERE ID_user = :user_id");
                    $stmt->execute(['user_id' => $userId]);

                    $pdo->commit();

                    $successMessage = "Comanda a fost plasată cu succes!";
                }
            }

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errorMessage = "Comanda nu a putut fi plasată: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ro">
<head>
    <meta charset="UTF-8">
    <title>Finalizare Comandă</title>
    <link rel="stylesheet" href="css/checkout.css">
    <style>
        .error-message {
            color: red;
            margin-top: 10px;
        }

        .success-message {
            color: green;
            margin-top: 10px;
        }

        .error {
            color: red;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<header>
    <?php include_once "includes/header.php"; ?>
</header>

<main>
    <h1>Finalizare Comandă</h1>

    <?php if (!empty($successMessage)): ?>
        <div class="success-message">
            <?php echo htmlspecialchars($successMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="error-message">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($successMessage)): ?>
        <form method="post" action="checkout.php" id="checkoutForm" novalidate>
            <div class="row">
                <input type="text" name="nume" id="nume" placeholder="Nume" required>
                <input type="text" name="prenume" id="prenume" placeholder="Prenume" required>
            </div>

            <div class="row">
                <input type="text" name="regiune" id="regiune" value="România" readonly>
                <input type="text" name="adresa2" id="adresa2" placeholder="Adresă 2 (opțional)">
            </div>

            <div class="row">
                <input type="text" name="adresa" id="adresa" placeholder="Adresă principală" required>
                <input type="text" name="localitate" id="localitate" placeholder="Localitatea" required>
            </div>

            <div class="row">
                <input type="text" name="cod_postal" id="cod_postal" placeholder="Cod poștal" required>
                <select name="judet" id="judet" required>
                    <option value="">-- Județ --</option>
                    <option value="București">București</option>
                    <option value="Cluj">Cluj</option>
                    <option value="Bistrița-Năsăud">Bistrița-Năsăud</option>
                </select>
            </div>

            <div class="row">
                <input type="email" name="email" id="email" placeholder="E-mail" required>
                <div style="display: flex; align-items: center;">
                    <span style="margin-right: 5px;">+40</span>
                    <input type="tel" name="telefon" id="telefon" required>
                </div>
            </div>

            <h2>Metoda de plată</h2>

            <select name="plata" id="metodaPlata" required onchange="toggleCardForm()">
                <option value="">-- Selectează --</option>
                <option value="card">Card Online</option>
                <option value="ramburs">Ramburs la livrare</option>
            </select>

            <div id="cardForm" style="display: none; margin-top: 10px;">
                <input type="text" name="titular" id="titular" placeholder="Numele titularului">
                <input type="text" name="card_number" id="card_number" placeholder="Număr card" maxlength="16">
                <input type="text" name="exp_date" id="exp_date" placeholder="MM/YY" maxlength="5">
                <input type="text" name="cvv" id="cvv" placeholder="CVV" maxlength="3">
                <div id="cardErrors" class="error"></div>
            </div>

            <button type="submit" name="place_order">Finalizare Comandă</button>
        </form>
    <?php endif; ?>
</main>

<footer>
    <?php include_once "include/footer.php"; ?>
</footer>

<script>
    function toggleCardForm() {
        const metoda = document.getElementById("metodaPlata").value;
        document.getElementById("cardForm").style.display = metoda === "card" ? "block" : "none";
    }

    function formatExpDate(value) {
        let cleaned = value.replace(/\D/g, '').slice(0, 4);

        if (cleaned.length > 2) {
            cleaned = cleaned.slice(0, 2) + '/' + cleaned.slice(2);
        }

        return cleaned;
    }

    function isValidExpDate(value) {
        const regex = /^(0[1-9]|1[0-2])\/\d{2}$/;

        if (!regex.test(value)) {
            return false;
        }

        const [mm, yy] = value.split('/');
        const expMonth = parseInt(mm, 10);
        const expYear = 2000 + parseInt(yy, 10);
        const today = new Date();

        return !(expYear < today.getFullYear() ||
            (expYear === today.getFullYear() && expMonth < today.getMonth() + 1));
    }

    function validateCardFields() {
        let errors = [];
        let valid = true;

        const cardField = document.getElementById("card_number");
        let cardNumber = cardField.value.replace(/\D/g, '').slice(0, 16);
        cardField.value = cardNumber;

        if (cardNumber.length !== 16) {
            valid = false;
            errors.push("Numărul cardului trebuie să conțină exact 16 cifre.");
        }

        const cvvField = document.getElementById("cvv");
        let cvv = cvvField.value.replace(/\D/g, '').slice(0, 3);
        cvvField.value = cvv;

        if (cvv.length !== 3) {
            valid = false;
            errors.push("CVV-ul trebuie să conțină exact 3 cifre.");
        }

        const expField = document.getElementById("exp_date");
        expField.value = formatExpDate(expField.value);

        if (!isValidExpDate(expField.value)) {
            valid = false;
            errors.push("Data expirării este invalidă sau expirată. Format corect: MM/YY.");
        }

        const titularField = document.getElementById("titular");
        const nameCleaned = titularField.value.replace(/[^a-zA-Z\s]/g, '').trim();
        titularField.value = nameCleaned;

        if (nameCleaned.length < 1) {
            valid = false;
            errors.push("Numele titularului nu poate fi gol și nu poate conține cifre/simboluri.");
        }

        const errorDiv = document.getElementById("cardErrors");
        errorDiv.innerHTML = valid ? "" : errors.join("<br>");

        return valid;
    }

    document.getElementById("checkoutForm").addEventListener("submit", function(e) {
        const metodaPlata = document.getElementById("metodaPlata").value;

        if (metodaPlata === "card") {
            if (!validateCardFields()) {
                e.preventDefault();
            }
        }
    });

    document.getElementById("titular").addEventListener("input", function() {
        this.value = this.value.replace(/[^a-zA-Z\s]/g, '');
    });

    document.getElementById("card_number").addEventListener("input", function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 16);
    });

    document.getElementById("cvv").addEventListener("input", function() {
        this.value = this.value.replace(/\D/g, '').slice(0, 3);
    });

    document.getElementById("exp_date").addEventListener("input", function() {
        this.value = this.value.replace(/[^0-9/]/g, '').slice(0, 5);
    });

    document.getElementById("exp_date").addEventListener("blur", function() {
        this.value = formatExpDate(this.value);
    });
</script>

</body>
</html>