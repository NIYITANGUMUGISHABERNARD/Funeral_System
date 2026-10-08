<?php

session_start();

require_once "../db.php";

/* =========================
   ADMIN SECURITY
========================= */

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"])) {
    header("Location: ../login.php");
    exit();
}

if (strtolower(trim($_SESSION["role"])) !== "administrator") {
    header("Location: ../login.php");
    exit();
}

/* =========================
   ADMIN INFORMATION
========================= */

$username = $_SESSION["full_name"] ?? "Administrator";
$admin_user_id = (int) $_SESSION["user_id"];

/* =========================
   SYSTEM CONFIGURATION
========================= */

$system_name = "Funeral & Mourning Support Management System";
$currency = "RWF";

$settings_result = $conn->query(
    "SELECT setting_key, setting_value
     FROM system_settings"
);

if ($settings_result) {

    while ($setting = $settings_result->fetch_assoc()) {

        if ($setting["setting_key"] === "organization_name") {
            $system_name = $setting["setting_value"];
        }

        if ($setting["setting_key"] === "currency") {
            $currency = $setting["setting_value"];
        }
    }
}

/* =========================
   ADMIN NOTIFICATION COUNT
========================= */

$unread_notifications = 0;

$notification_count_stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM notifications
     WHERE user_id = ?
     AND status = 'Unread'"
);

if ($notification_count_stmt) {

    $notification_count_stmt->bind_param(
        "i",
        $admin_user_id
    );

    $notification_count_stmt->execute();

    $notification_count_result =
        $notification_count_stmt->get_result();

    if ($notification_count_result) {

        $notification_count_row =
            $notification_count_result->fetch_assoc();

        $unread_notifications =
            (int) $notification_count_row["total"];
    }

    $notification_count_stmt->close();
}

/* =========================
   DASHBOARD STATISTICS
========================= */

$total_members = 0;
$total_treasurers = 0;
$total_families = 0;
$total_contributions = 0;
$pending_contributions = 0;
$total_funeral_requests = 0;

/* =========================
   TOTAL MEMBERS
========================= */

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'Member'"
);

if ($result) {

    $row = $result->fetch_assoc();

    $total_members = (int) $row["total"];
}

/* =========================
   TOTAL TREASURERS
========================= */

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'Treasurer'"
);

if ($result) {

    $row = $result->fetch_assoc();

    $total_treasurers = (int) $row["total"];
}

/* =========================
   FAMILY REPRESENTATIVES
========================= */

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'Beneficiary Family Representative'"
);

if ($result) {

    $row = $result->fetch_assoc();

    $total_families = (int) $row["total"];
}

/* =========================
   CONFIRMED CONTRIBUTIONS
========================= */

$result = $conn->query(
    "SELECT COALESCE(SUM(amount),0) AS total
     FROM contributions
     WHERE status = 'Confirmed'"
);

if ($result) {

    $row = $result->fetch_assoc();

    $total_contributions = (float) $row["total"];
}

/* =========================
   PENDING CONTRIBUTIONS
========================= */

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM contributions
     WHERE status = 'Pending'"
);

if ($result) {

    $row = $result->fetch_assoc();

    $pending_contributions = (int) $row["total"];
}

/* =========================
   FUNERAL REQUESTS
========================= */

$result = $conn->query(
    "SELECT COUNT(*) AS total
     FROM funeral_requests"
);

if ($result) {

    $row = $result->fetch_assoc();

    $total_funeral_requests = (int) $row["total"];
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
<?= htmlspecialchars($system_name); ?> - Admin Dashboard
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

    text-align: center;

    padding-bottom: 25px;

    border-bottom: 1px solid rgba(255,255,255,.2);
}

.logo h2 {

    margin: 0;

    font-size: 20px;
}

.logo p {

    margin: 8px 0 0;

    font-size: 13px;

    opacity: .8;
}

/* =========================
   MENU
========================= */

.menu {

    margin-top: 25px;
}

.menu a {

    display: block;

    color: white;

    text-decoration: none;

    padding: 13px 15px;

    margin-bottom: 7px;

    border-radius: 7px;

    transition: .2s;
}

.menu a:hover {

    background: #166534;

    transform: translateX(3px);
}

.menu .active {

    background: #16a34a;
}

/* =========================
   NOTIFICATION BADGE
========================= */

.notification-badge {

    float: right;

    background: #dc2626;

    color: white;

    min-width: 22px;

    padding: 3px 7px;

    border-radius: 20px;

    text-align: center;

    font-size: 12px;

    font-weight: bold;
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

    box-shadow: 0 2px 8px rgba(0,0,0,.08);
}

.topbar h1 {

    margin: 0;

    color: #166534;

    font-size: 25px;
}

.admin-info {

    text-align: right;
}

.admin-info strong {

    display: block;

    color: #166534;
}

.admin-info span {

    font-size: 13px;

    color: #64748b;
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
        #166534,
        #22c55e
    );

    color: white;

    padding: 28px;

    border-radius: 14px;

    margin-bottom: 25px;

    box-shadow: 0 5px 15px rgba(0,0,0,.12);
}

.welcome h2 {

    margin-top: 0;

    margin-bottom: 8px;
}

.welcome p {

    margin-bottom: 0;
}

/* =========================
   STATISTICS
========================= */

.stats {

    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(200px, 1fr));

    gap: 20px;

    margin-bottom: 30px;
}

.stat-card {

    background: white;

    padding: 23px;

    border-radius: 12px;

    box-shadow: 0 2px 10px rgba(0,0,0,.08);
}

.stat-card h3 {

    margin: 0;

    color: #64748b;

    font-size: 14px;
}

.stat-number {

    font-size: 30px;

    font-weight: bold;

    color: #166534;

    margin-top: 10px;
}

.stat-card p {

    margin-bottom: 0;

    color: #94a3b8;

    font-size: 13px;
}

/* =========================
   SECTION
========================= */

.section-title {

    color: #166534;

    margin-bottom: 15px;
}

/* =========================
   CARDS
========================= */

.cards {

    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(240px, 1fr));

    gap: 20px;
}

.card {

    background: white;

    padding: 25px;

    border-radius: 12px;

    box-shadow: 0 2px 10px rgba(0,0,0,.08);
}

.card h3 {

    margin-top: 0;

    color: #166534;
}

.card p {

    color: #64748b;

    line-height: 1.5;
}

.card a {

    display: inline-block;

    margin-top: 10px;

    background: #16a34a;

    color: white;

    padding: 10px 15px;

    text-decoration: none;

    border-radius: 6px;
}

.card a:hover {

    background: #15803d;
}

/* =========================
   LOGOUT
========================= */

.logout {

    margin-top: 25px !important;

    background: #dc2626 !important;
}

.logout:hover {

    background: #b91c1c !important;
}

/* =========================
   MOBILE
========================= */

@media (max-width: 768px) {

    .sidebar {

        position: relative;

        width: 100%;

        height: auto;
    }

    .main {

        margin-left: 0;
    }

    .topbar {

        flex-direction: column;

        align-items: flex-start;

        gap: 10px;
    }

    .admin-info {

        text-align: left;
    }

    .content {

        padding: 20px;
    }

}

</style>

</head>

<body>

<!-- =========================
     SIDEBAR
========================= -->

<div class="sidebar">

<div class="logo">

<h2>
<?= htmlspecialchars($system_name); ?>
</h2>

<p>
Administrator Panel
</p>

</div>

<div class="menu">

<a href="dashboard.php" class="active">
🏠 Dashboard
</a>

<a href="users.php">
👥 Manage All Users
</a>

<a href="users.php?role=Member">
👥 Manage Members
</a>

<a href="users.php?role=Beneficiary%20Family%20Representative">
👨‍👩‍👧 Manage Families
</a>

<a href="users.php?role=Treasurer">
💰 Manage Treasurers
</a>

<a href="contribution_reports.php">
📊 Contribution Reports
</a>

<a href="system_reports.php">
📋 System Reports
</a>

<a href="system_configuration.php">
⚙️ System Configuration
</a>

<!-- NOTIFICATIONS AT THE BOTTOM -->

<a href="../notifications.php">

🔔 Notifications

<?php if ($unread_notifications > 0): ?>

<span class="notification-badge">
<?= $unread_notifications; ?>
</span>

<?php endif; ?>

</a>

<a href="../logout.php" class="logout">
🚪 Logout
</a>

</div>

</div>

<!-- =========================
     MAIN CONTENT
========================= -->

<div class="main">

<div class="topbar">

<h1>
Admin Dashboard
</h1>

<div class="admin-info">

<strong>
<?= htmlspecialchars($username); ?>
</strong>

<span>
Administrator
</span>

</div>

</div>

<div class="content">

<!-- =========================
     WELCOME
========================= -->

<div class="welcome">

<h2>

Welcome,
<?= htmlspecialchars($username); ?>!

</h2>

<p>

Manage and monitor
<?= htmlspecialchars($system_name); ?>
from this dashboard.

</p>

</div>

<!-- =========================
     STATISTICS
========================= -->

<div class="stats">

<div class="stat-card">

<h3>
Total Members
</h3>

<div class="stat-number">
<?= $total_members; ?>
</div>

<p>
Registered members
</p>

</div>

<div class="stat-card">

<h3>
Total Treasurers
</h3>

<div class="stat-number">
<?= $total_treasurers; ?>
</div>

<p>
Registered treasurers
</p>

</div>

<div class="stat-card">

<h3>
Family Representatives
</h3>

<div class="stat-number">
<?= $total_families; ?>
</div>

<p>
Registered representatives
</p>

</div>

<div class="stat-card">

<h3>
Confirmed Contributions
</h3>

<div class="stat-number">

<?= number_format(
    $total_contributions,
    2
); ?>

<?= htmlspecialchars($currency); ?>

</div>

<p>
Total confirmed amount
</p>

</div>

<div class="stat-card">

<h3>
Pending Contributions
</h3>

<div class="stat-number">
<?= $pending_contributions; ?>
</div>

<p>
Waiting for confirmation
</p>

</div>

<div class="stat-card">

<h3>
Funeral Requests
</h3>

<div class="stat-number">
<?= $total_funeral_requests; ?>
</div>

<p>
Total support requests
</p>

</div>

</div>

<!-- =========================
     QUICK MANAGEMENT
========================= -->

<h2 class="section-title">
Quick Management
</h2>

<div class="cards">

<div class="card">

<h3>
Manage All Users
</h3>

<p>
View and manage all registered users in the system.
</p>

<a href="users.php">
Open All Users
</a>

</div>

<div class="card">

<h3>
Manage Members
</h3>

<p>
View, create, edit, activate or deactivate members registered in the system.
</p>

<a href="users.php?role=Member">
Open Members
</a>

</div>

<div class="card">

<h3>
Manage Families
</h3>

<p>
Manage beneficiary family representatives and their accounts.
</p>

<a href="users.php?role=Beneficiary%20Family%20Representative">
Open Families
</a>

</div>

<div class="card">

<h3>
Manage Treasurers
</h3>

<p>
View and manage Treasurer accounts responsible for financial activities.
</p>

<a href="users.php?role=Treasurer">
Open Treasurers
</a>

</div>

<div class="card">

<h3>
Notifications
</h3>

<p>

View your system notifications.

<?php if ($unread_notifications > 0): ?>

<br><br>

<strong>
<?= $unread_notifications; ?>
Unread Notification(s)
</strong>

<?php else: ?>

<br><br>

No unread notifications.

<?php endif; ?>

</p>

<a href="../notifications.php">
Open Notifications
</a>

</div>

<div class="card">

<h3>
Contribution Reports
</h3>

<p>
View confirmed and pending contributions and financial information.
</p>

<a href="contribution_reports.php">
View Contributions
</a>

</div>

<div class="card">

<h3>
System Reports
</h3>

<p>
View important system information and management reports.
</p>

<a href="system_reports.php">
View Reports
</a>

</div>

<div class="card">

<h3>
System Configuration
</h3>

<p>
Configure organization information, contribution settings and notifications.
</p>

<a href="system_configuration.php">
Open Configuration
</a>

</div>

</div>

</div>

</div>

</body>

</html>