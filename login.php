<?php
require_once "auth.php";
require_once "db.php";

if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    $statement = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $statement->execute([$email]);
    $user = $statement->fetch();

    if ($user && password_verify($password, $user["password"])) {
        session_regenerate_id(true);
        $_SESSION["user_id"] = $user["id"];
        $_SESSION["emri"] = $user["emri"];
        $_SESSION["role"] = $user["role"];
        $_SESSION["member_id"] = $user["member_id"];
        $_SESSION["selected_activity"] = $user["selected_activity"];

        if ($user["role"] === "admin") {
            header("Location: index.php");
        } elseif (!$user["selected_activity"]) {
            header("Location: activity.php");
        } else {
            header("Location: index.php");
        }
        exit;
    }

    $error = "Email-i ose fjalëkalimi është gabim.";
}
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Hyr - Fitnes Pro</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body class="auth-page">
  <main class="auth-shell">
    <section class="auth-brand">
      <div class="brand auth-brand-name"><span class="brand-mark">F</span><span>Fitnes <strong>Pro</strong></span></div>
      <h1>Forca fillon nga këtu.</h1>
      <p>Menaxho anëtarësimin dhe vazhdo progresin tuaj.</p>
    </section>
    <section class="auth-card">
      <p class="eyebrow">Mirë se u kthyet</p>
      <h2>Hyni në llogari</h2>
      <?php if ($error) { ?><p class="auth-error"><?php echo htmlspecialchars($error); ?></p><?php } ?>
      <form method="post" class="auth-form">
        <label>Email
          <input type="email" name="email" placeholder="email@shembull.com" required>
        </label>
        <label>Fjalëkalimi
          <input type="password" name="password" placeholder="••••••••" required>
        </label>
        <button type="submit">Hyr</button>
      </form>
      <p class="auth-link">Nuk keni llogari? <a href="register.php">Regjistrohu</a></p>
    </section>
  </main>
</body>
</html>
