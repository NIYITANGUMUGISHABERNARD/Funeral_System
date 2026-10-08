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

if (strtolower(trim($_SESSION["role"] ?? "")) !== "member") {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$full_name = $_SESSION["full_name"] ?? "Member";

/* =========================
   MEMBER ID
========================= */

$member_id = 0;

$stmt = $conn->prepare(
    "SELECT member_id
     FROM members
     WHERE user_id = ?
     LIMIT 1"
);

if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($row = $result->fetch_assoc()) {
        $member_id = (int) $row["member_id"];
    }

    $stmt->close();
}

if ($member_id === 0) {
    die("Member profile not found.");
}

/* =========================
   CONTRIBUTIONS
========================= */

$total_contributions = 0;

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount),0) total
     FROM contributions
     WHERE member_id = ?
     AND status = 'Confirmed'"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

$total_contributions = (float) ($row["total"] ?? 0);

$stmt->close();

/* =========================
   PENDING CONTRIBUTIONS
========================= */

$pending_contributions = 0;

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(amount),0) total
     FROM contributions
     WHERE member_id = ?
     AND status = 'Pending'"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

$pending_contributions = (float) ($row["total"] ?? 0);

$stmt->close();

/* =========================
   FUNERAL REQUESTS
========================= */

$total_requests = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;

$stmt = $conn->prepare(
    "SELECT
        COUNT(*) total,
        SUM(status = 'Pending') pending,
        SUM(status = 'Approved') approved,
        SUM(status = 'Rejected') rejected
     FROM funeral_requests
     WHERE member_id = ?"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

$total_requests = (int) ($row["total"] ?? 0);
$pending_requests = (int) ($row["pending"] ?? 0);
$approved_requests = (int) ($row["approved"] ?? 0);
$rejected_requests = (int) ($row["rejected"] ?? 0);

$stmt->close();

/* =========================
   SUPPORT RECEIVED
========================= */

$total_support = 0;

$stmt = $conn->prepare(
    "SELECT COALESCE(SUM(sp.amount),0) total
     FROM support_payments sp
     INNER JOIN funeral_requests fr
     ON sp.request_id = fr.request_id
     WHERE fr.member_id = ?"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

$total_support = (float) ($row["total"] ?? 0);

$stmt->close();

/* =========================
   NOTIFICATIONS
========================= */

$unread_notifications = 0;

$stmt = $conn->prepare(
    "SELECT COUNT(*) total
     FROM notifications
     WHERE user_id = ?
     AND status = 'Unread'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$row = $stmt->get_result()->fetch_assoc();

$unread_notifications = (int) ($row["total"] ?? 0);

$stmt->close();

/* =========================
   SYSTEM NAME
========================= */

$system_name = "Funeral & Mourning Support Management System";

$result = $conn->query(
    "SELECT setting_value
     FROM system_settings
     WHERE setting_key = 'organization_name'
     LIMIT 1"
);

if ($result && $row = $result->fetch_assoc()) {

    if (trim($row["setting_value"]) !== "") {
        $system_name = $row["setting_value"];
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>
Member Dashboard
</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f7f6;
    color: #1f2937;
}

/* =========================
   SIDEBAR
========================= */

.sidebar {

    position: fixed;

    left: 0;
    top: 0;

    width: 250px;
    height: 100vh;

    background: #14532d;

    color: white;

    padding: 25px 15px;

    overflow-y: auto;
}

.logo {

    padding: 5px 12px 25px;

    border-bottom: 1px solid rgba(255,255,255,.15);

    margin-bottom: 20px;
}

.logo h2 {

    margin: 0;

    font-size: 18px;

    line-height: 1.4;
}

.logo p {

    margin: 6px 0 0;

    font-size: 12px;

    color: #bbf7d0;
}

.menu-title {

    font-size: 11px;

    color: #86efac;

    margin: 20px 12px 8px;

    text-transform: uppercase;

    letter-spacing: 1px;
}

.sidebar a {

    display: flex;

    align-items: center;

    gap: 12px;

    padding: 12px;

    margin: 4px 0;

    border-radius: 8px;

    color: #ecfdf5;

    text-decoration: none;

    font-size: 14px;
}

.sidebar a:hover {

    background: #166534;
}

.sidebar a.active {

    background: #22c55e;

    color: white;

    font-weight: bold;
}

.logout-link {

    margin-top: 25px !important;

    background: #991b1b;
}

.logout-link:hover {

    background: #dc2626 !important;
}

/* =========================
   MAIN
========================= */

.main {

    margin-left: 250px;

    min-height: 100vh;
}

/* =========================
   TOPBAR
========================= */

.topbar {

    background: white;

    padding: 18px 30px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    border-bottom: 1px solid #e5e7eb;
}

.page-title h1 {

    margin: 0;

    font-size: 22px;

    color: #14532d;
}

.page-title p {

    margin: 5px 0 0;

    font-size: 13px;

    color: #64748b;
}

.profile-area {

    display: flex;

    align-items: center;

    gap: 15px;
}

.notification {

    position: relative;

    width: 40px;

    height: 40px;

    display: flex;

    align-items: center;

    justify-content: center;

    border-radius: 50%;

    background: #f0fdf4;

    color: #166534;

    text-decoration: none;

    font-size: 19px;
}

.badge {

    position: absolute;

    top: -3px;

    right: -3px;

    background: #dc2626;

    color: white;

    min-width: 19px;

    height: 19px;

    border-radius: 20px;

    display: flex;

    justify-content: center;

    align-items: center;

    font-size: 10px;

    font-weight: bold;
}

.avatar {

    width: 40px;
    height: 40px;

    border-radius: 50%;

    background: #16a34a;

    color: white;

    display: flex;

    align-items: center;

    justify-content: center;

    font-weight: bold;
}

.username {

    font-weight: bold;

    font-size: 13px;
}

/* =========================
   CONTENT
========================= */

.content {

    padding: 30px;
}

/* =========================
   WELCOME
========================= */

.welcome {

    background: linear-gradient(
        135deg,
        #14532d,
        #16a34a
    );

    color: white;

    padding: 28px;

    border-radius: 14px;

    margin-bottom: 25px;

    box-shadow: 0 5px 15px rgba(0,0,0,.08);
}

.welcome h2 {

    margin: 0 0 8px;

    font-size: 24px;
}

.welcome p {

    margin: 0;

    opacity: .9;

    font-size: 14px;
}

/* =========================
   STAT CARDS
========================= */

.stats {

    display: grid;

    grid-template-columns:
    repeat(auto-fit, minmax(200px, 1fr));

    gap: 18px;

    margin-bottom: 30px;
}

.stat {

    background: white;

    padding: 20px;

    border-radius: 12px;

    border: 1px solid #e5e7eb;

    display: flex;

    align-items: center;

    gap: 15px;

    transition: .2s;
}

.stat:hover {

    transform: translateY(-3px);

    box-shadow:
    0 8px 20px rgba(0,0,0,.08);
}

.stat-icon {

    width: 50px;

    height: 50px;

    border-radius: 10px;

    background: #dcfce7;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 23px;
}

.stat h3 {

    margin: 0 0 5px;

    font-size: 12px;

    color: #64748b;
}

.stat strong {

    font-size: 18px;

    color: #14532d;
}

/* =========================
   SECTION
========================= */

.section-title {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 15px;
}

.section-title h2 {

    margin: 0;

    font-size: 18px;

    color: #14532d;
}

/* =========================
   ACTION GRID
========================= */

.actions {

    display: grid;

    grid-template-columns:
    repeat(auto-fit, minmax(220px, 1fr));

    gap: 18px;
}

.action {

    background: white;

    padding: 22px;

    border-radius: 12px;

    border: 1px solid #e5e7eb;
}

.action-icon {

    font-size: 28px;

    margin-bottom: 10px;
}

.action h3 {

    margin: 5px 0;

    color: #14532d;
}

.action p {

    font-size: 13px;

    color: #64748b;

    line-height: 1.5;

    min-height: 40px;
}

.btn {

    display: inline-block;

    padding: 9px 14px;

    margin-top: 8px;

    background: #16a34a;

    color: white;

    border-radius: 7px;

    text-decoration: none;

    font-size: 13px;

    font-weight: bold;
}

.btn:hover {

    background: #15803d;
}

/* =========================
   RESPONSIVE
========================= */

@media(max-width: 800px) {

    .sidebar {

        width: 70px;

        padding: 15px 8px;
    }

    .logo h2,
    .logo p,
    .menu-title,
    .sidebar a span {

        display: none;
    }

    .sidebar a {

        justify-content: center;
    }

    .main {

        margin-left: 70px;
    }

    .topbar {

        padding: 15px;
    }

    .username {

        display: none;
    }

    .content {

        padding: 18px;
    }

}

</style>

</head>

<body>


<!-- =========================
     SIDEBAR
========================= -->

<aside class="sidebar">

<div class="logo">

<h2>
⚰️ Funeral Support
</h2>

<p>
Member Portal
</p>

</div>


<div class="menu-title">
Main Menu
</div>

<a href="dashboard.php" class="active">
📊 <span>Dashboard</span>
</a>

<a href="profile.php">
👤 <span>My Profile</span>
</a>

<a href="contributions.php">
💰 <span>My Contributions</span>
</a>

<a href="funeral_requests.php">
🤝 <span>Funeral Requests</span>
</a>

<a href="support_payments.php">
💵 <span>Support Received</span>
</a>

<div class="menu-title">
Communication
</div>

<a href="../notifications.php">
🔔 <span>Notifications</span>

<?php if ($unread_notifications > 0): ?>

<strong style="
margin-left:auto;
background:#dc2626;
padding:3px 7px;
border-radius:20px;
font-size:10px;
">

<?= $unread_notifications; ?>

</strong>

<?php endif; ?>

</a>


<a href="../logout.php" class="logout-link">
🚪 <span>Logout</span>
</a>

</aside>


<!-- =========================
     MAIN
========================= -->

<main class="main">


<!-- TOPBAR -->

<header class="topbar">

<div class="page-title">

<h1>
Member Dashboard
</h1>

<p>
<?= htmlspecialchars($system_name); ?>
</p>

</div>


<div class="profile-area">

<a
href="../notifications.php"
class="notification"
title="Notifications"
>

🔔

<?php if ($unread_notifications > 0): ?>

<span class="badge">

<?= $unread_notifications > 99
? "99+"
: $unread_notifications; ?>

</span>

<?php endif; ?>

</a>


<div class="avatar">

<?= strtoupper(substr($full_name, 0, 1)); ?>

</div>

<div class="username">

<?= htmlspecialchars($full_name); ?>

</div>

</div>

</header>


<!-- CONTENT -->

<section class="content">


<!-- WELCOME -->

<div class="welcome">

<h2>
Welcome back, <?= htmlspecialchars($full_name); ?> 👋
</h2>

<p>
Manage your contributions, funeral support requests,
payments and notifications from your member portal.
</p>

</div>


<!-- =========================
     STATISTICS
========================= -->

<div class="stats">


<div class="stat">

<div class="stat-icon">
💰
</div>

<div>

<h3>
Confirmed Contributions
</h3>

<strong>
<?= number_format($total_contributions, 2); ?> RWF
</strong>

</div>

</div>


<div class="stat">

<div class="stat-icon">
⏳
</div>

<div>

<h3>
Pending Contributions
</h3>

<strong>
<?= number_format($pending_contributions, 2); ?> RWF
</strong>

</div>

</div>


<div class="stat">

<div class="stat-icon">
🤝
</div>

<div>

<h3>
Funeral Requests
</h3>

<strong>
<?= $total_requests; ?>
</strong>

</div>

</div>


<div class="stat">

<div class="stat-icon">
🟡
</div>

<div>

<h3>
Pending Requests
</h3>

<strong>
<?= $pending_requests; ?>
</strong>

</div>

</div>


<div class="stat">

<div class="stat-icon">
🟢
</div>

<div>

<h3>
Approved Requests
</h3>

<strong>
<?= $approved_requests; ?>
</strong>

</div>

</div>


<div class="stat">

<div class="stat-icon">
💵
</div>

<div>

<h3>
Support Received
</h3>

<strong>
<?= number_format($total_support, 2); ?> RWF
</strong>

</div>

</div>


</div>


<!-- =========================
     QUICK ACTIONS
========================= -->

<div class="section-title">

<h2>
Quick Access
</h2>

</div>


<div class="actions">


<div class="action">

<div class="action-icon">
👤
</div>

<h3>
My Profile
</h3>

<p>
View and update your personal account information.
</p>

<a
href="profile.php"
class="btn"
>
View Profile
</a>

</div>


<div class="action">

<div class="action-icon">
💰
</div>

<h3>
My Contributions
</h3>

<p>
View your contribution history and payment status.
</p>

<a
href="contributions.php"
class="btn"
>
View Contributions
</a>

</div>


<div class="action">

<div class="action-icon">
🤝
</div>

<h3>
Funeral Support
</h3>

<p>
Submit and monitor funeral support requests.
</p>

<a
href="funeral_requests.php"
class="btn"
>
View Requests
</a>

</div>


<div class="action">

<div class="action-icon">
💵
</div>

<h3>
Support Received
</h3>

<p>
View financial support received for approved requests.
</p>

<a
href="support_payments.php"
class="btn"
>
View Support
</a>

</div>


<div class="action">

<div class="action-icon">
🔔
</div>

<h3>
Notifications
</h3>

<p>
You currently have
<strong><?= $unread_notifications; ?></strong>
unread notification(s).
</p>

<a
href="../notifications.php"
class="btn"
>
View Notifications
</a>

</div>


</div>


</section>

</main>

</body>

</html>