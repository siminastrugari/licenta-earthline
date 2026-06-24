<?php
include_once "config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    die("Te rog autentifică-te pentru a accesa coșul.");
}

$userId = $_SESSION['user_id'];

$database = new Database();
$pdo = $database->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $productId = intval($_POST['product_id'] ?? 0);
    $cantitate = intval($_POST['cantitate'] ?? 1);

    if ($action === 'add_to_cos' && $productId > 0) {

        $stmt = $pdo->prepare("
            SELECT Denumire, Stoc 
            FROM produs 
            WHERE ID = :product_id
        ");
        $stmt->execute(['product_id' => $productId]);
        $produs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produs || intval($produs['Stoc']) < 1) {
            header("Location: cos.php?error=Produsul nu mai este în stoc!");
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT cantitate 
            FROM cos 
            WHERE ID_user = :user_id AND ID_produs = :product_id
        ");
        $stmt->execute([
            'user_id' => $userId,
            'product_id' => $productId
        ]);
        $cartItem = $stmt->fetch(PDO::FETCH_ASSOC);

        $cantitateExistenta = $cartItem ? intval($cartItem['cantitate']) : 0;

        if ($cantitateExistenta + 1 > intval($produs['Stoc'])) {
            header("Location: cos.php?error=Produsul \"" . urlencode($produs['Denumire']) . "\" are doar " . intval($produs['Stoc']) . " bucăți disponibile în stoc.");
            exit;
        }

        $stmt = $pdo->prepare("
            INSERT INTO cos (ID_user, ID_produs, cantitate) 
            VALUES (:user_id, :product_id, 1) 
            ON DUPLICATE KEY UPDATE cantitate = cantitate + 1
        ");
        $stmt->execute([
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        header("Location: cos.php?success=Produsul a fost adăugat în coș!");
        exit;

    } elseif ($action === 'update' && $productId > 0) {

        if ($cantitate < 1) {
            http_response_code(400);
            echo "Cantitatea nu poate fi mai mică de 1.";
            exit;
        }

        $stmt = $pdo->prepare("
            SELECT Denumire, Stoc 
            FROM produs 
            WHERE ID = :product_id
        ");
        $stmt->execute(['product_id' => $productId]);
        $produs = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produs) {
            http_response_code(400);
            echo "Produsul nu există.";
            exit;
        }

        if ($cantitate > intval($produs['Stoc'])) {
            http_response_code(400);
            echo 'Produsul "' . $produs['Denumire'] . '" are doar ' . intval($produs['Stoc']) . ' bucăți disponibile în stoc.';
            exit; }

        $stmt = $pdo->prepare("
            UPDATE cos 
            SET cantitate = :cantitate 
            WHERE ID_user = :user_id AND ID_produs = :product_id
        ");
        $stmt->execute([
            'cantitate' => $cantitate,
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        exit;

    } elseif ($action === 'delete' && $productId > 0) {

        $stmt = $pdo->prepare("
            DELETE FROM cos 
            WHERE ID_user = :user_id AND ID_produs = :product_id
        ");
        $stmt->execute([
            'user_id' => $userId,
            'product_id' => $productId
        ]);

        header("Location: cos.php?success=Produsul a fost șters din coș!");
        exit;
    }
}

$stmt = $pdo->prepare("
    SELECT 
        c.ID_produs, 
        c.cantitate, 
        p.Denumire, 
        p.Pret,
        p.Stoc,
        COALESCE(MIN(img.path), 'images/placeholder.png') AS Imagine
    FROM cos c
    INNER JOIN produs p ON c.ID_produs = p.ID
    LEFT JOIN imagini_produs ip ON ip.id_produs = p.ID
    LEFT JOIN imagini img ON img.ID = ip.id_imagine
    WHERE c.ID_user = :user_id
    GROUP BY c.ID_produs, c.cantitate, p.Denumire, p.Pret, p.Stoc
");
$stmt->execute(['user_id' => $userId]);
$cosItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

$totalPrice = 0;

foreach ($cosItems as $item) {
    $totalPrice += $item['Pret'] * $item['cantitate'];
}
?>
<!DOCTYPE html>
<head>
    <title>Coșul Meu</title>
    <link rel="stylesheet" href="css/cos.css">
</head>
<body>

<header>
    <?php include_once "includes/header.php"; ?>
</header>

<main>
    <h1>Coșul Meu</h1>

    <?php if (isset($_GET['success'])): ?>
        <div class="success-message">
            <?php echo htmlspecialchars($_GET['success']); ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['error'])): ?>
        <div class="error-message" style="color: red;">
            <?php echo htmlspecialchars($_GET['error']); ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($cosItems)): ?>

        <table class="cos-table">
            <thead>
            <tr>
                <th>Imagine</th>
                <th>Produs</th>
                <th>Preț</th>
                <th>Cantitate</th>
                <th>Subtotal</th>
                <th>Acțiuni</th>
            </tr>
            </thead>

            <tbody>
            <?php foreach ($cosItems as $item): ?>
                <tr>
                    <td>
                        <img src="<?php echo htmlspecialchars($item['Imagine']); ?>"
                             alt="<?php echo htmlspecialchars($item['Denumire']); ?>"
                             width="100">
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item['Denumire']); ?>
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item['Pret']); ?> LEI
                    </td>


                    <td>
                        <input type="hidden"
                               class="product-id"
                               value="<?php echo intval($item['ID_produs']); ?>">

                        <input type="number"
                               class="cantitate"
                               value="<?php echo intval($item['cantitate']); ?>"
                               min="1"
                               max="<?php echo intval($item['Stoc']); ?>"
                               onchange="updateCantitate(this)">
                    </td>

                    <td>
                        <?php echo htmlspecialchars($item['Pret'] * $item['cantitate']); ?> LEI
                    </td>

                    <td>
                        <form method="post" action="cos.php">
                            <input type="hidden"
                                   name="product_id"
                                   value="<?php echo intval($item['ID_produs']); ?>">

                            <button type="submit" name="action" value="delete">
                                Șterge
                            </button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <div style="
    max-width: 450px;
    margin: 35px auto 60px auto;
    text-align: center;
    padding: 25px;
    background: #ffffff;
    border-radius: 12px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.12);
">
            <h2 style="
        text-align: center;
        margin: 0 0 20px 0;
        font-size: 24px;
    ">
                Preț Total: <?php echo htmlspecialchars($totalPrice); ?> LEI
            </h2>

            <form method="get" action="checkout.php">
                <button type="submit" style="
            background-color: #043d1d;
            color: white;
            border: none;
            padding: 14px 35px;
            border-radius: 8px;
            font-size: 17px;
            font-weight: bold;
            cursor: pointer;
        ">
                    Finalizează Comanda
                </button>
            </form>
        </div>

    <?php else: ?>

        <p>Coșul tău este gol. Adaugă produse!</p>

    <?php endif; ?>
</main>

<footer>
    <?php include_once "include/footer.php"; ?>
</footer>

<script>
    function updateCantitate(inputElement) {
        const productId = inputElement.closest('tr').querySelector('.product-id').value;
        const cantitate = parseInt(inputElement.value);
        const max = parseInt(inputElement.max);

        if (cantitate < 1) {
            alert("Cantitatea nu poate fi mai mică de 1.");
            inputElement.value = 1;
            updateCantitate(inputElement);
            return;
        }

        if (cantitate > max) {
            alert("Nu poți cumpăra mai multe produse decât sunt în stoc. Stoc disponibil: " + max);
            inputElement.value = max;
            updateCantitate(inputElement);
            return;
        }
        const xhr = new XMLHttpRequest();
        xhr.open('POST', 'cos.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

        xhr.onload = function () {
            if (xhr.status === 200) {
                location.reload();
            } else {
                alert(xhr.responseText || "Nu există suficient stoc.");
                inputElement.value = max;
            }
        };

        xhr.send(
            'action=update' +
            '&product_id=' + encodeURIComponent(productId) +
            '&cantitate=' + encodeURIComponent(cantitate)
        );
    }
</script>

</body>
</html>