<?php
require_once "auth.php";
require_once "db.php";
require_login();

if (is_admin()) {
    header("Location: index.php");
    exit;
}

$userStatement = $pdo->prepare(
    "SELECT selected_activity, payment_status, paid_amount,
            paid_at, payment_reference
     FROM users WHERE id = ?"
);
$userStatement->execute([$_SESSION["user_id"]]);
$user = $userStatement->fetch();

if (!$user || !$user["selected_activity"]) {
    header("Location: activity.php");
    exit;
}

if ($user["payment_status"] === "paid") {
    header("Location: index.php");
    exit;
}

if ($user["payment_status"] === "awaiting_approval") {
    $_SESSION["payment_success"] =
        "Pagesa është në pritje të aprovimit nga administratori.";
    header("Location: index.php");
    exit;
}

$prices = [
    "Fitness & Gym" => 15.00,
    "Group Training" => 25.00,
    "Personal Training" => 45.00
];
$activity = $user["selected_activity"];
$amount = $prices[$activity] ?? 0;
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!isset($prices[$activity])) {
        $error = "Aktiviteti i zgjedhur nuk është i vlefshëm.";
    } else {
        $cardName = trim($_POST["card_name"] ?? "");
        $cardNumber = preg_replace("/\D/", "", $_POST["card_number"] ?? "");
        $expiry = trim($_POST["expiry"] ?? "");
        $cvv = trim($_POST["cvv"] ?? "");

        if ($cardName === "" || strlen($cardNumber) !== 16 ||
            !preg_match("/^(0[1-9]|1[0-2])\/\d{2}$/", $expiry) ||
            !preg_match("/^\d{3}$/", $cvv)) {
            $error = "Plotësoni të dhënat e pagesës demo në formatin e duhur.";
        } else {
            $reference = "FIT-" . strtoupper(bin2hex(random_bytes(5)));
            $update = $pdo->prepare(
                "UPDATE users
                 SET payment_status = 'awaiting_approval',
                     paid_amount = ?,
                     paid_at = NOW(),
                     payment_reference = ?
                 WHERE id = ? AND payment_status IN ('pending', 'rejected')"
            );
            $update->execute([$amount, $reference, $_SESSION["user_id"]]);

            if ($update->rowCount() === 1) {
                $_SESSION["payment_success"] =
                    "Pagesa u dërgua për aprovimin e administratorit. Referenca: " . $reference;
                header("Location: index.php");
                exit;
            }

            $error = "Pagesa nuk u ruajt. Provo përsëri.";
        }
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pagesa - Fitnes Pro</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="payment.php">
      <span class="brand-mark">F</span>
      <span>Fitnes <strong>Pro</strong></span>
    </a>
    <div class="account">
      <div>
        <span class="account-name"><?php echo htmlspecialchars($_SESSION["emri"]); ?></span>
        <span class="role">Anëtar</span>
      </div>
      <a class="logout" href="logout.php">Dil</a>
    </div>
  </header>

  <main class="dashboard payment-page">
    <section class="payment-card">
      <p class="eyebrow">Pagesa mujore</p>
      <h1>Konfirmo anëtarësimin</h1>

      <div class="payment-summary">
        <div>
          <span>Aktiviteti</span>
          <strong><?php echo htmlspecialchars($activity); ?></strong>
        </div>
        <div class="payment-total">
          <span>Shuma për të paguar</span>
          <strong><?php echo number_format($amount, 2, ".", ""); ?> €</strong>
        </div>
      </div>

      <p class="demo-note">
        Kjo është pagesë demo. Nuk kërkohet kartelë dhe nuk kryhet tarifim real.
      </p>

      <?php if ($error) { ?>
        <p class="auth-error"><?php echo htmlspecialchars($error); ?></p>
      <?php } ?>

      <form method="post" class="payment-form">
        <div class="payment-fields">
          <label>Emri në kartelë
            <input type="text" name="card_name" placeholder="Emri Mbiemri" autocomplete="cc-name" required>
          </label>
          <label>Numri i kartelës
            <input type="text" name="card_number" id="cardNumber" inputmode="numeric"
              maxlength="19" placeholder="4242 4242 4242 4242" autocomplete="cc-number" required>
          </label>
          <div class="payment-fields-row">
            <label>Skadon
              <input type="text" name="expiry" id="expiry" inputmode="numeric"
                maxlength="5" placeholder="MM/YY" autocomplete="cc-exp" required>
            </label>
            <label>CVV
              <input type="password" name="cvv" inputmode="numeric"
                maxlength="3" placeholder="123" autocomplete="cc-csc" required>
            </label>
          </div>
        </div>
        <button type="submit">Paguaj <?php echo number_format($amount, 2, ".", ""); ?> €</button>
      </form>
    </section>
  </main>
  <script>
    const cardNumber = document.getElementById("cardNumber");
    const expiry = document.getElementById("expiry");

    cardNumber.addEventListener("input", () => {
      const digits = cardNumber.value.replace(/\D/g, "").slice(0, 16);
      cardNumber.value = digits.replace(/(.{4})/g, "$1 ").trim();
    });

    expiry.addEventListener("input", () => {
      let value = expiry.value.replace(/\D/g, "").slice(0, 4);
      if (value.length > 2) value = value.slice(0, 2) + "/" + value.slice(2);
      expiry.value = value;
    });
  </script>
</body>
</html>
