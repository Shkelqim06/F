<?php
require_once "auth.php";
require_once "db.php";
require_login();

if (is_admin()) {
    header("Location: index.php");
    exit;
}

$statement = $pdo->prepare(
    "SELECT selected_activity, payment_status FROM users WHERE id = ?"
);
$statement->execute([$_SESSION["user_id"]]);
$user = $statement->fetch();

if ($user && $user["selected_activity"] && $user["payment_status"] === "paid") {
    header("Location: index.php");
    exit;
}

if ($user && $user["selected_activity"]) {
    $_SESSION["selected_activity"] = $user["selected_activity"];
    header("Location: index.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $allowedActivities = ["Fitness & Gym", "Group Training", "Personal Training"];
    $activity = trim($_POST["activity"] ?? "");

    if (!in_array($activity, $allowedActivities, true)) {
        $error = "Zgjidh një nga aktivitetet e disponueshme.";
    } else {
        $update = $pdo->prepare(
            "UPDATE users
             SET selected_activity = ?
             WHERE id = ? AND selected_activity IS NULL"
        );
        $update->execute([$activity, $_SESSION["user_id"]]);

        if ($update->rowCount() === 1) {
            $check = $pdo->prepare(
                "SELECT selected_activity FROM users WHERE id = ?"
            );
            $check->execute([$_SESSION["user_id"]]);
            $saved = $check->fetch();

            if ($saved && $saved["selected_activity"] === $activity) {
                $_SESSION["selected_activity"] = $activity;
                $_SESSION["activity_success"] =
                    "Aktiviteti u ruajt me sukses: " . $activity;
                header("Location: index.php");
                exit;
            }
        }

        $error = "Zgjedhja nuk u ruajt. Provo përsëri.";
    }
}
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Zgjidh aktivitetin - Fitnes Pro</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="activity.php">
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

  <main class="dashboard activity-page">
    <div class="activity-page-heading">
      <p class="eyebrow">Hapi i fundit</p>
      <h1>Zgjidh Aktivitetin Tënd</h1>
      <p>Zgjidh programin që i përshtatet qëllimeve dhe nivelit tënd.</p>
    </div>

    <?php if ($error) { ?>
      <p class="auth-error activity-error"><?php echo htmlspecialchars($error); ?></p>
    <?php } ?>

    <form method="post" class="activity-grid activity-selection-grid">
      <article class="activity-card">
        <div class="activity-image-wrap">
          <img
            class="activity-image"
            src="https://images.unsplash.com/photo-1534438327276-14e5300c3a48?auto=format&fit=crop&w=900&q=85"
            alt="Fitness & Gym"
          >
        </div>
        <div class="activity-content">
          <h3>Fitness &amp; Gym</h3>
          <p>Për trajnim të lirë në palestër dhe një ritëm që përputhet me orarin tënd.</p>
          <div class="activity-footer">
            <strong>15 €/muaj</strong>
            <button type="submit" name="activity" value="Fitness & Gym">Zgjidh këtë aktivitet</button>
          </div>
        </div>
      </article>

      <article class="activity-card">
        <div class="activity-image-wrap">
          <img
            class="activity-image"
            src="https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&w=900&q=85"
            alt="Group Training"
          >
        </div>
        <div class="activity-content">
          <h3>Group Training</h3>
          <p>Trajnime energjike në grup për motivim, disiplinë dhe përparim të vazhdueshëm.</p>
          <div class="activity-footer">
            <strong>25 €/muaj</strong>
            <button type="submit" name="activity" value="Group Training">Zgjidh këtë aktivitet</button>
          </div>
        </div>
      </article>

      <article class="activity-card">
        <div class="activity-image-wrap">
          <img
            class="activity-image"
            src="https://images.unsplash.com/photo-1571019613454-1cb2f99b2d8b?auto=format&fit=crop&w=900&q=85"
            alt="Personal Training"
          >
        </div>
        <div class="activity-content">
          <h3>Personal Training</h3>
          <p>Program individual me trajner personal dhe plan të përshtatur për objektivat e tua.</p>
          <div class="activity-footer">
            <strong>45 €/muaj</strong>
            <button type="submit" name="activity" value="Personal Training">Zgjidh këtë aktivitet</button>
          </div>
        </div>
      </article>
    </form>
  </main>
</body>
</html>
