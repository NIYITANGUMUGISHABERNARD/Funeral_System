<?php

session_start();

include "../connection.php";


if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}


if($_SESSION['role']!="Administrator"){
    header("Location: ../login.php");
    exit();
}


$sql = "SELECT * FROM users";

$result = mysqli_query($conn,$sql);


?>


<!DOCTYPE html>
<html>

<head>

<title>Manage Users</title>

<style>

body{
    font-family: Arial;
    background:#f4f6f9;
}

.container{
    width:90%;
    margin:auto;
}

table{
    width:100%;
    border-collapse:collapse;
    background:white;
}

th{
    background:#2c3e50;
    color:white;
    padding:12px;
}

td{
    padding:10px;
    border:1px solid #ddd;
}

a{
    text-decoration:none;
}

.back{
    background:#3498db;
    color:white;
    padding:10px;
    display:inline-block;
    margin-bottom:20px;
}

</style>

</head>


<body>


<div class="container">

<h1>Manage Users</h1>


<a class="back" href="dashboard.php">
Back Dashboard
</a>


<table>

<tr>

<th>ID</th>
<th>Full Name</th>
<th>Email</th>
<th>Phone</th>
<th>Role</th>
<th>Status</th>

</tr>


<?php

while($row=mysqli_fetch_assoc($result)){

?>

<tr>

<td>
<?php echo $row['user_id']; ?>
</td>

<td>
<?php echo $row['full_name']; ?>
</td>


<td>
<?php echo $row['email']; ?>
</td>


<td>
<?php echo $row['phone']; ?>
</td>


<td>
<?php echo $row['role']; ?>
</td>


<td>
<?php echo $row['status']; ?>
</td>


</tr>


<?php
}

?>


</table>


</div>


</body>

</html> 
