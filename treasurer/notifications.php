<?php
session_start();

require_once "../db.php";

/* =========================
   SECURITY
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$message = "";
$error = "";


/* =========================
   MARK ALL AS READ
========================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["mark_all_read"])
) {

    $stmt = $conn->prepare("
        UPDATE notifications
        SET status = 'Read'
        WHERE user_id = ?
        AND status = 'Unread'
    ");

    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {

        $message =
            "All notifications marked as read.";

    } else {

        $error =
            "Failed to update notifications.";
    }
}


/* =========================
   MARK ONE AS READ
========================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["mark_read"])
) {

    $notification_id =
        (int) ($_POST["notification_id"] ?? 0);

    if ($notification_id > 0) {

        $stmt = $conn->prepare("
            UPDATE notifications
            SET status = 'Read'
            WHERE notification_id = ?
            AND user_id = ?
        ");

        $stmt->bind_param(
            "ii",
            $notification_id,
            $user_id
        );

        if ($stmt->execute()) {

            $message =
                "Notification marked as read.";

        } else {

            $error =
                "Failed to update notification.";
        }
    }
}


/* =========================
   GET NOTIFICATIONS
========================= */

$stmt = $conn->prepare("
    SELECT
        notification_id,
        message,
        status,
        created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
");

$stmt->bind_param("i", $user_id);

$stmt->execute();

$notifications =
    $stmt->get_result();


/* =========================
   UNREAD COUNT
========================= */

$stmt_count = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM notifications
    WHERE user_id = ?
    AND status = 'Unread'
");

$stmt_count->bind_param(
    "i",
    $user_id
);

$stmt_count->execute();

$count_result =
    $stmt_count->get_result();

$count_data =
    $count_result->fetch_assoc();

$unread_count =
    (int) $count_data["total"];

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Treasurer Notifications</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f1f5f9;

    color: #1f2937;
}


/* HEADER */

.header {

    background: #14532d;

    color: white;

    padding: 20px 30px;

    display: flex;

    justify-content: space-between;

    align-items: center;
}

.header h1 {

    margin: 0;

    font-size: 24px;
}

.header p {

    margin: 5px 0 0;

    opacity: .85;
}

.back {

    background: white;

    color: #166534;

    text-decoration: none;

    padding: 10px 16px;

    border-radius: 7px;

    font-weight: bold;
}

.back:hover {

    background: #dcfce7;
}


/* CONTAINER */

.container {

    max-width: 1000px;

    margin: auto;

    padding: 30px 20px;
}


/* TOP BAR */

.top-bar {

    background: white;

    padding: 18px 20px;

    border-radius: 10px;

    margin-bottom: 20px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    box-shadow:
        0 3px 10px rgba(0,0,0,.07);
}

.title {

    font-size: 18px;

    font-weight: bold;
}

.badge {

    display: inline-block;

    background: #dc2626;

    color: white;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 12px;

    margin-left: 8px;
}

.read-all {

    background: #166534;

    color: white;

    border: none;

    padding: 10px 15px;

    border-radius: 7px;

    cursor: pointer;

    font-weight: bold;
}

.read-all:hover {

    background: #15803d;
}


/* ALERT */

.success {

    background: #dcfce7;

    color: #166534;

    padding: 13px;

    border-radius: 7px;

    margin-bottom: 20px;

    border-left:
        5px solid #16a34a;
}

.error {

    background: #fee2e2;

    color: #991b1b;

    padding: 13px;

    border-radius: 7px;

    margin-bottom: 20px;

    border-left:
        5px solid #dc2626;
}


/* NOTIFICATION CARD */

.notification {

    background: white;

    padding: 20px;

    border-radius: 10px;

    margin-bottom: 15px;

    box-shadow:
        0 3px 10px rgba(0,0,0,.07);

    border-left:
        5px solid #cbd5e1;
}

.notification.unread {

    background: #f0fdf4;

    border-left-color: #16a34a;
}

.notification-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    gap: 15px;
}

.notification-title {

    font-weight: bold;

    color: #166534;
}

.status {

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 11px;

    font-weight: bold;
}

.status.unread {

    background: #dcfce7;

    color: #166534;
}

.status.read {

    background: #e5e7eb;

    color: #475569;
}

.notification-message {

    margin-top: 12px;

    line-height: 1.6;

    color: #374151;
}

.notification-date {

    margin-top: 12px;

    color: #64748b;

    font-size: 13px;
}

.mark-read {

    margin-top: 12px;

    background: white;

    color: #166534;

    border:
        1px solid #16a34a;

    padding: 7px 12px;

    border-radius: 6px;

    cursor: pointer;

    font-weight: bold;
}

.mark-read:hover {

    background: #dcfce7;
}


/* EMPTY */

.empty {

    background: white;

    padding: 50px 20px;

    text-align: center;

    border-radius: 10px;

    box-shadow:
        0 3px 10px rgba(0,0,0,.07);

    color: #64748b;
}

.empty-icon {

    font-size: 50px;

    margin-bottom: 10px;
}


/* MOBILE */

@media (max-width: 700px) {

    .header {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }

    .top-bar {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }

    .notification-header {

        align-items: flex-start;

        flex-direction: column;
    }

}

</style>

</head>

<body>


<!-- HEADER -->

<div class="header">

<div>

<h1>
🔔 Notifications
</h1>

<p>
Treasurer Notification Center
</p>

</div>

<a
href="dashboard.php"
class="back"
>
← Dashboard
</a>

</div>


<div class="container">


<!-- ALERTS -->

<?php if ($message): ?>

<div class="success">

✓
<?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<?php if ($error): ?>

<div class="error">

⚠
<?= htmlspecialchars($error); ?>

</div>

<?php endif; ?>


<!-- TOP BAR -->

<div class="top-bar">

<div class="title">

Notifications

<?php if ($unread_count > 0): ?>

<span class="badge">

<?= $unread_count; ?>
Unread

</span>

<?php endif; ?>

</div>


<?php if ($unread_count > 0): ?>

<form method="POST">

<button
type="submit"
name="mark_all_read"
class="read-all"
>

✓ Mark All as Read

</button>

</form>

<?php endif; ?>

</div>


<!-- NOTIFICATIONS -->

<?php if ($notifications->num_rows > 0): ?>


<?php while (
    $row = $notifications->fetch_assoc()
): ?>


<div class="notification
<?= $row["status"] === "Unread"
    ? "unread"
    : ""; ?>">


<div class="notification-header">


<div class="notification-title">

🔔 Treasurer Notification

</div>


<div class="status
<?= $row["status"] === "Unread"
    ? "unread"
    : "read"; ?>">

<?= htmlspecialchars(
    $row["status"]
); ?>

</div>


</div>


<div class="notification-message">

<?= nl2br(
    htmlspecialchars(
        $row["message"]
    )
); ?>

</div>


<div class="notification-date">

📅
<?= htmlspecialchars(
    $row["created_at"]
); ?>

</div>


<?php if (
    $row["status"] === "Unread"
): ?>


<form method="POST">

<input
type="hidden"
name="notification_id"
value="<?= (int)
    $row["notification_id"]; ?>"
>

<button
type="submit"
name="mark_read"
class="mark-read"
>

✓ Mark as Read

</button>

</form>


<?php endif; ?>


</div>


<?php endwhile; ?>


<?php else: ?>


<div class="empty">

<div class="empty-icon">
🔔
</div>

<h3>
No Notifications
</h3>

<p>
You currently have no notifications.
</p>

</div>


<?php endif; ?>


</div>

</body>

</html>