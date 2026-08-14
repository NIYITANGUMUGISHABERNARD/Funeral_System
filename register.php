<?php
include "connection.php";

if(isset($_POST['register'])){

    $fullname = $_POST['fullname'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $role = $_POST['role'];


    $sql = "INSERT INTO users(full_name,email,phone,password,role)
            VALUES('$fullname','$email','$phone','$password','$role')";


    if(mysqli_query($conn,$sql)){
        echo "Registration successful";
    }
    else{
        echo "Registration failed: " . mysqli_error($conn);
    }

}

?>


<!DOCTYPE html>
<html>
<head>
    <title>Registration</title>
</head>

<body>

<h2>User Registration</h2>


<form method="POST">

<label>Full Name:</label>
<br>
<input type="text" name="fullname" required>

<br><br>


<label>Email:</label>
<br>
<input type="email" name="email" required>

<br><br>


<label>Phone:</label>
<br>
<input type="text" name="phone">

<br><br>


<label>Password:</label>
<br>
<input type="password" name="password" required>

<br><br>


<label>Role:</label>
<br>

<select name="role" required>

<option value="Member">
Member
</option>

<option value="Treasurer">
Treasurer
</option>

<option value="Beneficiary Family Representative">
Beneficiary Family Representative
</option>

</select>

<br><br>


<button name="register">
Register
</button>


</form>


</body>
</html>


