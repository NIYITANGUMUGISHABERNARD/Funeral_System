<?php

session_start();

require_once "../db.php";

/* =========================
   SECURITY
========================= */

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION["user_id"];
$role = $_SESSION["role"];

/* =========================
   MARK ONE AS READ
========================= */

if (isset($_GET["read"])) {

    $notification_id = (int)$_GET["read"];

    $stmt = $conn->prepare(
        "UPDATE notifications
         SET status = 'Read'
         WHERE notification_id = ?
         AND user_id = ?"
    );

    $stmt->bind_param(
        "ii",
        $notification_id,
        $user_id
    );

    $stmt->execute();
    $stmt->close();

    header("Location: notifications.php");
    exit();
}

/* =========================
   MARK ALL AS READ
========================= */

if (isset($_GET["read_all"])) {

    $stmt = $conn->prepare(
        "UPDATE notifications
         SET status = 'Read'
         WHERE user_id = ?
         AND status = 'Unread'"
    );

    $stmt->bind_param("i", $user_id);

    $stmt->execute();
    $stmt->close();

    header("Location: notifications.php");
    exit();
}

/* =========================
   GET NOTIFICATIONS
========================= */

$stmt = $conn->prepare(
    "SELECT notification_id,
            message,
            status,
            created_at
     FROM notifications
     WHERE user_id = ?
     ORDER BY created_at DESC"
);

$stmt->bind_param("i", $user_id);

$stmt->execute();

$result = $stmt->get_result();

/* =========================
   UNREAD COUNT
========================= */

$count_stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM notifications
     WHERE user_id = ?
     AND status = 'Unread'"
);

$count_stmt->bind_param("i", $user_id);

$count_stmt->execute();

$count_result = $count_stmt->get_result();

$count_row = $count_result->fetch_assoc();

$unread_count = (int)$count_row["total"];

$count_stmt->close();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
Notifications
</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family: Arial, sans-serif;

    background: #f1f5f9;

    color: #1f2937;
}

.header {

    background: #14532d;

    color: white;

    padding: 22px 30px;

    display: flex;

    justify-content: space-between;

    align-items: center;
}

.header h1 {

    margin: 0;

    font-size: 24px;
}

.back {

    background: #475569;

    color: white;

    text-decoration: none;

    padding: 10px 17px;

    border-radius: 7px;
}

.container {

    max-width: 900px;

    margin: 35px auto;

    padding: 0 20px;
}

.card {

    background: white;

    border-radius: 14px;

    padding: 25px;

    box-shadow: 0 3px 15px rgba(0,0,0,.08);
}

.top {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 20px;
}

.top h2 {

    margin: 0;

    color: #166534;
}

.badge {

    background: #dc2626;

    color: white;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}

.read-all {

    display: inline-block;

    margin-bottom: 20px;

    background: #16a34a;

    color: white;

    padding: 10px 15px;

    border-radius: 7px;

    text-decoration: none;
}

.notification {

    border: 1px solid #e2e8f0;

    border-radius: 10px;

    padding: 18px;

    margin-bottom: 12px;

    background: #ffffff;
}

.notification.unread {

    background: #f0fdf4;

    border-left: 5px solid #16a34a;
}

.notification.read {

    opacity: .75;
}

.message {

    font-size: 16px;

    margin-bottom: 10px;
}

.meta {

    color: #64748b;

    font-size: 13px;
}

.actions {

    margin-top: 12px;
}

.actions a {

    display: inline-block;

    background: #166534;

    color: white;

    text-decoration: none;

    padding: 7px 12px;

    border-radius: 6px;

    font-size: 13px;
}

.empty {

    text-align: center;

    padding: 40px;

    color: #64748b;
}

</style>

</head>

<body>

<div class="header">

<h1>
🔔 Notifications
</h1>

<a href="javascript:history.back()" class="back">
← Back
</a>

</div>


<div class="container">

<div class="card">

<div class="top">

<h2>
My Notifications
</h2>

<?php if ($unread_count > 0): ?>

<span class="badge">
<?= $unread_count; ?> Unread
</span>

<?php endif; ?>

</div>


<?php if ($unread_count > 0): ?>

<a
href="notifications.php?read_all=1"
class="read-all"
onclick="return confirm('Mark all notifications as read?');"
>
✓ Mark All as Read
</a>

<?php endif; ?>


<?php if ($result && $result->num_rows > 0): ?>


<?php while ($notification = $result->fetch_assoc()): ?>

<div class="notification
<?= $notification["status"] === "Unread"
    ? "unread"
    : "read"; ?>"
>

<div class="message">

<?= htmlspecialchars(
    $notification["message"]
); ?>

</div>

<div class="meta">

<?= htmlspecialchars(
    $notification["status"]
); ?>

&nbsp; • &nbsp;

<?= htmlspecialchars(
    $notification["created_at"]
); ?>

</div>


<?php if ($notification["status"] === "Unread"): ?>

<div class="actions">

<a
href="notifications.php?read=<?= (int)$notification["notification_id"]; ?>"
>
✓ Mark as Read
</a>

</div>

<?php endif; ?>

</div>

<?php endwhile; ?>


<?php else: ?>

<div class="empty">

🔔

<h3>
No Notifications
</h3>

<p>
You currently have no notifications.
</p>

</div>

<?php endif; ?>


</div>

</div>

</body>

</html>

<?php

$stmt->close();

?>
