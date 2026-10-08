<?php

session_start();

require_once "../db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["role"] !== "Administrator") {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: users.php");
    exit();
}

$user_id = (int) $_GET["id"];

$stmt = $conn->prepare(
    "DELETE FROM users
     WHERE user_id = ?
     AND role != 'Administrator'"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$stmt->close();

header("Location: users.php");

exit();

?>