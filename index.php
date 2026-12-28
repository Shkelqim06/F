<?php
require_once "auth.php";
require_once "db.php";
require_login();
require_activity_selection($pdo);
?>
<!doctype html>
<html lang="sq">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Paneli - Fitnes Menaxhim</title>
  <link rel="stylesheet" href="styles.css">
</head>
<body>
  <header class="topbar">
    <a class="brand" href="index.php">
      <span class="brand-mark">F</span>
      <span>Fitnes <strong>Pro</strong></span>
    </a>
    <div class="account">
      <div>
        <span class="account-name"><?php echo htmlspecialchars($_SESSION["emri"]); ?></span>
        <span class="role"><?php echo $_SESSION["role"] === "admin" ? "Administrator" : "Anetar"; ?></span>
      </div>
      <a class="logout" href="logout.php">Dil</a>
    </div>
  </header>

  <main class="dashboard">
    <?php if (!empty($_SESSION["payment_success"])) { ?>
      <div class="activity-success" role="status">
        <?php echo htmlspecialchars($_SESSION["payment_success"]); ?>
      </div>
      <?php unset($_SESSION["payment_success"]); ?>
    <?php } ?>
    <?php if (!empty($_SESSION["activity_success"])) { ?>
      <div class="activity-success" role="status">
        <?php echo htmlspecialchars($_SESSION["activity_success"]); ?>
      </div>
      <?php unset($_SESSION["activity_success"]); ?>
    <?php } ?>
    <?php if (is_admin()) { ?>
      <div class="page-heading">
        <div>
          <p class="eyebrow">Dashboard</p>
          <h1>Menaxhimi i fitnesit</h1>
        </div>
      </div>

      <section class="admin-stats" aria-label="Statistika">
        <article>
          <span>Totali i anëtarëve</span>
          <strong id="memberCount">0</strong>
        </article>
        <article>
          <span>Pagesa në pritje</span>
          <strong id="pendingPaymentCount">0</strong>
        </article>
        <article>
          <span>Pagesa të aprovuara</span>
          <strong id="paidPaymentCount">0</strong>
        </article>
      </section>

      <section class="card payments-card">
        <div class="card-heading">
          <div>
            <p class="eyebrow">Financa</p>
            <h2>Pagesat e anëtarëve</h2>
          </div>
        </div>
        <p id="paymentMessage" class="message"></p>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Anëtari</th>
                <th>Aktiviteti</th>
                <th>Shuma</th>
                <th>Referenca</th>
                <th>Statusi</th>
                <th>Veprime</th>
              </tr>
            </thead>
            <tbody id="payments"></tbody>
          </table>
        </div>
      </section>

      <section class="card form-card">
        <h2 id="formTitle">Shto anetar te ri</h2>
        <form id="memberForm" class="member-form">
          <input type="hidden" id="id">
          <label>Emri dhe mbiemri
            <input id="emri" type="text" placeholder="P.sh. Ana Kola" required>
          </label>
          <label>Telefoni
            <input id="telefoni" type="text" placeholder="069 000 0000" required>
          </label>
          <label>Email
            <input id="email" type="email" placeholder="anar@shembull.com">
          </label>
          <label>Plani
            <select id="plan">
              <option value="Mujor">Mujor</option>
              <option value="Tre mujor">Tre mujor</option>
              <option value="Vjetor">Vjetor</option>
            </select>
          </label>
          <div class="form-actions">
            <button type="submit" id="submitBtn">Shto anetarin</button>
            <button type="button" id="cancelBtn" class="secondary" hidden>Anulo</button>
          </div>
        </form>
      </section>

      <section class="card table-card">
        <div class="card-heading">
          <h2>Të gjithë anëtarët</h2>
        </div>
        <p id="message" class="message"></p>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Emri</th>
                <th>Telefoni</th>
                <th>Email</th>
                <th>Plani</th>
                <th>Veprime</th>
              </tr>
            </thead>
            <tbody id="members"></tbody>
          </table>
        </div>
      </section>
    <?php } else { ?>
      <section class="profile-page" aria-label="Profili dhe anëtarësimi">
        <div id="membership">
          <p id="message" class="message">Po ngarkohen të dhënat...</p>
        </div>
      </section>
    <?php } ?>
  </main>
  <script src="app.js"></script>
</body>
</html>
