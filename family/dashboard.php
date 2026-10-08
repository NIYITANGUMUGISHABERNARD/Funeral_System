<?php

session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

$role = strtolower(trim($_SESSION['role'] ?? ''));

if ($role !== "beneficiary family representative") {
    header("Location: ../login.php");
    exit();
}

$full_name = htmlspecialchars($_SESSION['full_name'] ?? 'Beneficiary');

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Beneficiary Dashboard | Funeral Support System</title>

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
    background: linear-gradient(135deg, #166534, #22c55e);
    color: white;
    padding: 30px;
    text-align: center;
}

.header h1 {
    margin: 0 0 10px;
    font-size: 28px;
}

.header h2 {
    margin: 0;
    font-size: 20px;
    font-weight: normal;
}

.container {
    max-width: 1000px;
    margin: 40px auto;
    padding: 0 20px;
}

.welcome {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    margin-bottom: 25px;
}

.welcome h2 {
    margin-top: 0;
    color: #166534;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.08);
    text-align: center;
}

.card h3 {
    color: #166534;
    margin-top: 0;
}

.card p {
    color: #64748b;
    line-height: 1.5;
}

.logout {
    display: inline-block;
    margin-top: 30px;
    padding: 12px 25px;
    background: #dc2626;
    color: white;
    text-decoration: none;
    border-radius: 8px;
}

.logout:hover {
    background: #b91c1c;
}

</style>

</head>

<body>

<div class="header">

    <h1>Funeral & Mourning Support Management System</h1>

    <h2>Beneficiary Family Representative Dashboard</h2>

</div>

<div class="container">

    <div class="welcome">

        <h2>
            Welcome, <?php echo $full_name; ?>
        </h2>

        <p>
            You are logged in as a Beneficiary Family Representative.
        </p>

        <p>
            From this dashboard, you can access funeral support and family information.
        </p>

    </div>

    <div class="cards">

        <div class="card">

            <h3>Funeral Requests</h3>

            <p>
                View and manage your funeral support requests.
            </p>

        </div>

        <div class="card">

            <h3>Support Received</h3>

            <p>
                View support received by your family.
            </p>

        </div>

        <div class="card">

            <h3>Family Information</h3>

            <p>
                View your registered family information.
            </p>

        </div>

        <div class="card">

            <h3>Notifications</h3>

            <p>
                View important system notifications.
            </p>

        </div>

    </div>

    <a class="logout" href="../logout.php">
        Logout
    </a>

</div>

</body>

</html>
