<?php

session_start();

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

if ($email === "" || $password === "") {
    header("Location: login.php?error=Please%20enter%20email%20and%20password");
    exit;
}

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, password, role, status
     FROM users
     WHERE LOWER(TRIM(email)) = LOWER(?)
     LIMIT 1"
);

if (!$stmt) {
    die("Database Error: " . $conn->error);
}

$stmt->bind_param("s", $email);
$stmt->execute();

$result = $stmt->get_result();

if (!$result || $result->num_rows !== 1) {
    header("Location: login.php?error=Invalid%20email%20or%20password");
    exit;
}

$user = $result->fetch_assoc();

$stmt->close();

if (strtolower(trim($user["status"])) !== "active") {
    header("Location: login.php?error=Account%20is%20inactive");
    exit;
}

if (!password_verify($password, $user["password"])) {
    header("Location: login.php?error=Invalid%20email%20or%20password");
    exit;
}

session_regenerate_id(true);

$_SESSION["user_id"] = (int)$user["user_id"];
$_SESSION["full_name"] = $user["full_name"];
$_SESSION["email"] = $user["email"];
$_SESSION["role"] = $user["role"];

$role = strtolower(trim($user["role"]));

switch ($role) {

    case "administrator":
        header("Location: admin/dashboard.php");
        exit;

    case "treasurer":
        header("Location: treasurer/dashboard.php");
        exit;

    case "member":
        header("Location: member/dashboard.php");
        exit;

    case "beneficiary family representative":
        header("Location: beneficiary/dashboard.php");
        exit;

    default:
        session_unset();
        session_destroy();

        header("Location: login.php?error=Unknown%20user%20role");
        exit;
}

?>