<?php
require_once "auth.php";
require_once "db.php";

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emri = trim($_POST["emri"] ?? "");
    $telefoni = trim($_POST["telefoni"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($emri === "" || $telefoni === "" || $email === "" || strlen($password) < 6) {
        $error = "Plotësoni të gjitha fushat. Fjalëkalimi duhet të ketë të paktën 6 karaktere.";
    } else {
        $check = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $check->execute([$email]);

        if ($check->fetch()) {
            $error = "Ky email është regjistruar tashmë.";
        } else {
            try {
                $pdo->beginTransaction();

                $member = $pdo->prepare(
                    "INSERT INTO members
                     (emri, telefoni, email, plan, start_date, expiration_date)
                     VALUES (?, ?, ?, 'Mujor', CURDATE(), DATE_ADD(CURDATE(), INTERVAL 1 MONTH))"
                );
                $member->execute([$emri, $telefoni, $email]);
                $memberId = $pdo->lastInsertId();

                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $user = $pdo->prepare(
                    "INSERT INTO users (emri, email, password, role, member_id) VALUES (?, ?, ?, 'user', ?)"
                );
                $user->execute([$emri, $email, $hashedPassword, $memberId]);
                $userId = $pdo->lastInsertId();

                $pdo->commit();

                session_regenerate_id(true);
                $_SESSION["user_id"] = $userId;
                $_SESSION["emri"] = $emri;
                $_SESSION["role"] = "user";
                $_SESSION["member_id"] = $memberId;
                $_SESSION["selected_activity"] = null;

                header("Location: activity.php");
                exit;
            } catch (Exception $exception) {
                $pdo->rollBack();
                $error = "Regjistrimi dështoi.";
            }
        }
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Regjistrohu - Fitnes Pro</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body class="auth-page">
  <main class="auth-shell">
    <section class="auth-brand">
      <div class="brand auth-brand-name"><span class="brand-mark">F</span><span>Fitnes <strong>Pro</strong></span></div>
      <h1>Bëhu anëtar sot.</h1>
      <p>Krijo llogarinë tënde dhe shiko planin tënd të fitnesit.</p>
    </section>
    <section class="auth-card">
      <p class="eyebrow">Llogari e re</p>
      <h2>Regjistrohu</h2>
      <?php if ($error) { ?><p class="auth-error"><?php echo htmlspecialchars($error); ?></p><?php } ?>
      <?php if ($success) { ?><p class="auth-success"><?php echo htmlspecialchars($success); ?></p><?php } ?>
      <form method="post" class="auth-form">
        <label>Emri dhe mbiemri
          <input type="text" name="emri" required>
        </label>
        <label>Telefoni
          <input type="text" name="telefoni" required>
        </label>
        <label>Email
          <input type="email" name="email" required>
        </label>
        <label>Fjalëkalimi
          <input type="password" name="password" minlength="6" required>
        </label>
        <button type="submit">Krijo llogari</button>
      </form>
      <p class="auth-link">Keni llogari? <a href="login.php">Hyr këtu</a></p>
    </section>
  </main>
</body>
</html>
