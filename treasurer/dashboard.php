<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "treasurer") {
    header("Location: ../login.php");
    exit();
}

$full_name = $_SESSION["full_name"] ?? "Treasurer";
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Treasurer Dashboard</title>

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

.sidebar {
    position: fixed;
    left: 0;
    top: 0;
    width: 260px;
    height: 100vh;
    background: #14532d;
    color: white;
    padding: 25px 15px;
}

.logo {
    text-align: center;
    margin-bottom: 30px;
}

.logo h2 {
    margin: 0;
}

.logo p {
    margin-top: 5px;
    font-size: 13px;
    opacity: .8;
}

.menu a {
    display: block;
    color: white;
    text-decoration: none;
    padding: 14px 16px;
    margin-bottom: 8px;
    border-radius: 8px;
    font-weight: bold;
}

.menu a:hover {
    background: #166534;
}

.menu .active {
    background: #16a34a;
}

.logout {
    margin-top: 25px;
    background: #dc2626 !important;
}

.main {
    margin-left: 260px;
    padding: 30px;
}

.topbar {
    background: white;
    padding: 20px;
    border-radius: 12px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 3px 12px rgba(0,0,0,.08);
}

.topbar h1 {
    margin: 0;
    color: #166534;
}

.welcome {
    margin-top: 25px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-top: 25px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,.08);
}

.card h3 {
    margin-top: 0;
    color: #166534;
}

.card p {
    color: #64748b;
}

.card a {
    display: inline-block;
    margin-top: 10px;
    background: #166534;
    color: white;
    text-decoration: none;
    padding: 9px 14px;
    border-radius: 7px;
    font-size: 13px;
    font-weight: bold;
}

.card a:hover {
    background: #15803d;
}

@media(max-width:900px) {

    .sidebar {
        width: 210px;
    }

    .main {
        margin-left: 210px;
    }

    .cards {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width:600px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
    }

    .main {
        margin-left: 0;
    }

    .cards {
        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>


<!-- SIDEBAR -->

<div class="sidebar">

<div class="logo">

<h2>💰 Treasurer</h2>

<p>Funeral Support System</p>

</div>


<div class="menu">

<a
href="dashboard.php"
class="active"
>
🏠 Dashboard
</a>


<a href="contributions.php">
💰 Contributions
</a>


<a href="contribution_reports.php">
📊 Contribution Reports
</a>


<a href="support_payments.php">
💳 Support Payments
</a>


<a href="notifications.php">
🔔 Notifications
</a>


<a href="profile.php">
👤 My Profile
</a>


<a href="change_password.php">
🔐 Change Password
</a>


<a
href="../logout.php"
class="logout"
>
🚪 Logout
</a>

</div>

</div>


<!-- MAIN -->

<div class="main">


<div class="topbar">

<div>

<h1>Treasurer Dashboard</h1>

<p>
Financial Management & Contribution Control
</p>

</div>

<div>

<strong>
👤 <?= htmlspecialchars($full_name); ?>
</strong>

</div>

</div>


<div class="welcome">

<h2>
Welcome, <?= htmlspecialchars($full_name); ?>
</h2>

<p>
Manage contributions, payments, reports and financial records.
</p>

</div>


<!-- CARDS -->

<div class="cards">


<div class="card">

<h3>💰 Contributions</h3>

<p>
View, search and confirm member contributions.
</p>

<a href="contributions.php">
Open Contributions
</a>

</div>


<div class="card">

<h3>📊 Contribution Reports</h3>

<p>
Monitor contribution totals and financial reports.
</p>

<a href="contribution_reports.php">
View Reports
</a>

</div>


<div class="card">

<h3>💳 Support Payments</h3>

<p>
Manage payments made for funeral support.
</p>

<a href="support_payments.php">
Open Payments
</a>

</div>


<div class="card">

<h3>🔔 Notifications</h3>

<p>
View important system and payment notifications.
</p>

<a href="notifications.php">
View Notifications
</a>

</div>


<div class="card">

<h3>👤 My Profile</h3>

<p>
View your Treasurer account information.
</p>

<a href="profile.php">
View Profile
</a>

</div>


<div class="card">

<h3>🔐 Change Password</h3>

<p>
Secure your account by changing your password.
</p>

<a href="change_password.php">
Change Password
</a>

</div>


</div>


</div>

</body>

</html>