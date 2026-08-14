<?php
session_start();

$host = "127.0.0.1";
$dbname = "funeral_support_system";
$dbuser = "root";
$dbpass = "";

try {
    $pdo = new PDO(
        "mysql:host=" . $host . ";dbname=" . $dbname . ";charset=utf8mb4",
        $dbuser,
        $dbpass
    );

    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$email = trim($_POST["email"] ?? "");
$userPassword = trim($_POST["password"] ?? "");

if ($email === "" || $userPassword === "") {
    die("Please enter email and password.");
}

try {

    $sql = "SELECT user_id, full_name, email, phone, password, role, status
            FROM users
            WHERE email = ?
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        die("Invalid email or password.");
    }

    if (strtolower(trim($user["status"])) !== "active") {
        die("Your account is not active.");
    }

    $passwordCorrect = false;

    /*
     * Current database uses plain-text password.
     * Example: 12345
     */
    if ($userPassword === $user["password"]) {
        $passwordCorrect = true;
    }

    /*
     * Also support hashed passwords if you change them later.
     */
    if (!$passwordCorrect) {
        if (password_verify($userPassword, $user["password"])) {
            $passwordCorrect = true;
        }
    }

    if (!$passwordCorrect) {
        die("Invalid email or password.");
    }

    session_regenerate_id(true);

    $_SESSION["logged_in"] = true;
    $_SESSION["user_id"] = $user["user_id"];
    $_SESSION["full_name"] = $user["full_name"];
    $_SESSION["email"] = $user["email"];
    $_SESSION["phone"] = $user["phone"];
    $_SESSION["role"] = $user["role"];
    $_SESSION["status"] = $user["status"];

    if (strtolower(trim($user["role"])) === "administrator") {

        header("Location: admin/dashboard.php");
        exit;

    } elseif (strtolower(trim($user["role"])) === "treasurer") {

        header("Location: treasurer/dashboard.php");
        exit;

    } elseif (strtolower(trim($user["role"])) === "member") {

        header("Location: member/dashboard.php");
        exit;

    } else {

        header("Location: dashboard.php");
        exit;
    }

} catch (PDOException $e) {

    die("Database error: " . $e->getMessage());
}
?>
