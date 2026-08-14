<?php

session_start();

if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}

if($_SESSION['role'] != "Member"){
    header("Location: ../login.php");
    exit();
}

?>

<!DOCTYPE html>
<html>

<head>

<title>Member Dashboard</title>

<style>

body{
    margin:0;
    font-family:Arial,sans-serif;
    background:#f1f3f6;
}

.header{
    background:#0d6efd;
    color:white;
    padding:25px;
    text-align:center;
}

.container{
    padding:40px;
}

.card{
    background:white;
    padding:30px;
    border-radius:15px;
    box-shadow:0 5px 15px #ccc;
    text-align:center;
}

.logout{
    display:inline-block;
    margin-top:25px;
    padding:12px 25px;
    background:#d9534f;
    color:white;
    text-decoration:none;
    border-radius:8px;
}

</style>

</head>

<body>

<div class="header">

<h1>Funeral & Mourning Support Management System</h1>

<h2>Member Dashboard</h2>

</div>

<div class="container">

<div class="card">

<h2>
Welcome <?php echo $_SESSION['full_name']; ?>
</h2>

<p>
View your contributions and funeral support information.
</p>

</div>

<a class="logout" href="../logout.php">
Logout
</a>

</div>

</body>

</html>