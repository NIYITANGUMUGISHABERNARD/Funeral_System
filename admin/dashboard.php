<?php
session_start();

// Temporary test
$username = $_SESSION['username'] ?? 'Admin';
$role = $_SESSION['role'] ?? 'admin';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard - Funeral Support System</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f0fdf4;
        }

        .header {
            background: #166534;
            color: white;
            padding: 20px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .header h1 {
            margin: 0;
        }

        .logout {
            background: #dc2626;
            color: white;
            text-decoration: none;
            padding: 10px 18px;
            border-radius: 6px;
        }

        .container {
            padding: 30px;
        }

        .welcome {
            background: white;
            padding: 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .welcome h2 {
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
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .card h3 {
            color: #166534;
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
    </style>
</head>

<body>

<div class="header">

    <h1>Admin Dashboard</h1>

    <a href="../logout.php" class="logout">
        Logout
    </a>

</div>

<div class="container">

    <div class="welcome">

        <h2>
            Welcome, <?php echo htmlspecialchars($username); ?>!
        </h2>

        <p>
            You are logged in as:
            <strong><?php echo htmlspecialchars($role); ?></strong>
        </p>

        <p>
            Funeral Support Management System - Administrator Panel
        </p>

    </div>

    <div class="cards">

        <div class="card">
            <h3>Manage Users</h3>
            <p>Manage system users and their roles.</p>
            <a href="#">Open</a>
        </div>

        <div class="card">
            <h3>Manage Members</h3>
            <p>View and manage members.</p>
            <a href="#">Open</a>
        </div>

        <div class="card">
            <h3>Manage Families</h3>
            <p>Manage beneficiary families.</p>
            <a href="#">Open</a>
        </div>

        <div class="card">
            <h3>Contributions</h3>
            <p>Monitor funeral contributions.</p>
            <a href="#">Open</a>
        </div>

        <div class="card">
            <h3>Reports</h3>
            <p>View system reports.</p>
            <a href="#">Open</a>
        </div>

        <div class="card">
            <h3>System Settings</h3>
            <p>Manage system settings.</p>
            <a href="#">Open</a>
        </div>

    </div>

</div>

</body>
</html>