<?php
header("Content-Type: application/json");
require_once "auth.php";
require_once "db.php";
require_login();
require_activity_selection($pdo);

$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {
    if (is_admin()) {
        if (isset($_GET["payments"])) {
            $statement = $pdo->query(
                "SELECT u.id, u.emri, u.email, u.selected_activity,
                        u.payment_status, u.paid_amount, u.paid_at,
                        u.payment_reference
                 FROM users u
                 WHERE u.role = 'user'
                   AND u.payment_status IN ('awaiting_approval', 'paid', 'rejected')
                 ORDER BY
                   CASE u.payment_status
                     WHEN 'awaiting_approval' THEN 1
                     WHEN 'paid' THEN 2
                     ELSE 3
                   END,
                   u.id DESC"
            );
            echo json_encode($statement->fetchAll());
            exit;
        }
        $statement = $pdo->query("SELECT id, emri, telefoni, email, plan FROM members ORDER BY id DESC");
        echo json_encode($statement->fetchAll());
        exit;
    }

    $memberId = $_SESSION["member_id"];
    if (!$memberId) {
        echo json_encode(null);
        exit;
    }
    $statement = $pdo->prepare(
        "SELECT m.id, m.emri, m.telefoni, m.email, m.plan,
                m.start_date, m.expiration_date, u.selected_activity,
                u.payment_status, u.paid_amount, u.paid_at,
                u.payment_reference
         FROM members m
         JOIN users u ON u.member_id = m.id
         WHERE m.id = ?"
    );
    $statement->execute([$memberId]);
    $member = $statement->fetch() ?: null;

    $admin = $pdo->query(
        "SELECT email FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1"
    )->fetch();

    echo json_encode([
        "member" => $member,
        "admin_email" => $admin ? $admin["email"] : null
    ]);
    exit;
}

$input = json_decode(file_get_contents("php://input"), true);

if ($method === "POST" && ($input["action"] ?? "") === "review_payment") {
    require_admin();

    $userId = (int) ($input["user_id"] ?? 0);
    $decision = trim($input["decision"] ?? "");

    if ($userId <= 0 || !in_array($decision, ["approve", "reject"], true)) {
        http_response_code(400);
        echo json_encode(["error" => "Kërkesa për pagesën nuk është e vlefshme"]);
        exit;
    }

    if ($decision === "approve") {
        $statement = $pdo->prepare(
            "UPDATE users
             SET payment_status = 'paid', paid_at = NOW()
             WHERE id = ? AND role = 'user'
               AND payment_status = 'awaiting_approval'"
        );
    } else {
        $statement = $pdo->prepare(
            "UPDATE users
             SET payment_status = 'rejected'
             WHERE id = ? AND role = 'user'
               AND payment_status = 'awaiting_approval'"
        );
    }
    $statement->execute([$userId]);

    if ($statement->rowCount() !== 1) {
        http_response_code(409);
        echo json_encode(["error" => "Pagesa nuk është më në pritje"]);
        exit;
    }

    echo json_encode(["success" => true, "decision" => $decision]);
    exit;
}

if ($method === "POST" && ($input["action"] ?? "") === "select_activity") {
    if (is_admin()) {
        http_response_code(403);
        echo json_encode(["error" => "Përdoruesit normalë mund të zgjedhin aktivitete"]);
        exit;
    }

    $allowedActivities = ["Fitness & Gym", "Group Training", "Personal Training"];
    $activity = trim($input["activity"] ?? "");

    if (!in_array($activity, $allowedActivities, true)) {
        http_response_code(400);
        echo json_encode(["error" => "Aktiviteti i zgjedhur nuk është i vlefshëm"]);
        exit;
    }

    $statement = $pdo->prepare(
        "UPDATE users
         SET selected_activity = ?
         WHERE id = ? AND selected_activity IS NULL"
    );
    $statement->execute([$activity, $_SESSION["user_id"]]);
    if ($statement->rowCount() !== 1) {
        http_response_code(409);
        echo json_encode(["error" => "Aktiviteti është zgjedhur tashmë"]);
        exit;
    }

    $check = $pdo->prepare(
        "SELECT selected_activity FROM users WHERE id = ?"
    );
    $check->execute([$_SESSION["user_id"]]);
    $saved = $check->fetch();

    if (!$saved || $saved["selected_activity"] !== $activity) {
        http_response_code(500);
        echo json_encode(["error" => "Zgjedhja nuk u ruajt"]);
        exit;
    }

    $_SESSION["selected_activity"] = $activity;
    echo json_encode(["success" => true, "selected_activity" => $activity]);
    exit;
}

require_admin();

if ($method === "POST") {
    $emri = trim($input["emri"] ?? "");
    $telefoni = trim($input["telefoni"] ?? "");
    $email = trim($input["email"] ?? "");
    $plan = trim($input["plan"] ?? "");

    if ($emri === "" || $telefoni === "" || $plan === "") {
        http_response_code(400);
        echo json_encode(["error" => "Emri, telefoni dhe plani janë të detyrueshme"]);
        exit;
    }

    $statement = $pdo->prepare(
        "INSERT INTO members (emri, telefoni, email, plan) VALUES (?, ?, ?, ?)"
    );
    $statement->execute([$emri, $telefoni, $email, $plan]);
    echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
    exit;
}

if ($method === "PUT") {
    $id = (int) ($input["id"] ?? 0);
    $emri = trim($input["emri"] ?? "");
    $telefoni = trim($input["telefoni"] ?? "");
    $email = trim($input["email"] ?? "");
    $plan = trim($input["plan"] ?? "");

    if ($id <= 0 || $emri === "" || $telefoni === "" || $plan === "") {
        http_response_code(400);
        echo json_encode(["error" => "Të dhënat nuk janë të vlefshme"]);
        exit;
    }

    $statement = $pdo->prepare(
        "UPDATE members SET emri = ?, telefoni = ?, email = ?, plan = ? WHERE id = ?"
    );
    $statement->execute([$emri, $telefoni, $email, $plan, $id]);
    echo json_encode(["success" => true]);
    exit;
}

if ($method === "DELETE") {
    $id = (int) ($_GET["id"] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["error" => "ID e pavlefshme"]);
        exit;
    }

    $statement = $pdo->prepare("DELETE FROM members WHERE id = ?");
    $statement->execute([$id]);
    echo json_encode(["success" => true]);
    exit;
}

http_response_code(405);
echo json_encode(["error" => "Metoda nuk lejohet"]);
