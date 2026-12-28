<?php
session_start();

function is_logged_in() {
    return isset($_SESSION["user_id"]);
}

function is_admin() {
    return is_logged_in() && ($_SESSION["role"] === "admin");
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function require_admin() {
    require_login();
    if (!is_admin()) {
        http_response_code(403);
        echo json_encode(["error" => "Nuk keni leje administratori"]);
        exit;
    }
}

function require_activity_selection($pdo) {
    require_login();

    if (is_admin()) {
        return;
    }

    $statement = $pdo->prepare(
        "SELECT selected_activity FROM users WHERE id = ?"
    );
    $statement->execute([$_SESSION["user_id"]]);
    $user = $statement->fetch();

    if (!$user || !$user["selected_activity"]) {
        header("Location: activity.php");
        exit;
    }

    $_SESSION["selected_activity"] = $user["selected_activity"];
}

function require_payment($pdo) {
    require_login();

    if (is_admin()) {
        return;
    }

    require_activity_selection($pdo);

    $statement = $pdo->prepare(
        "SELECT payment_status FROM users WHERE id = ?"
    );
    $statement->execute([$_SESSION["user_id"]]);
    $user = $statement->fetch();

    if (!$user || $user["payment_status"] !== "paid") {
        header("Location: payment.php");
        exit;
    }
}
