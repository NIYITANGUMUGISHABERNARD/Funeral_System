<?php

session_start();

include "../connection.php";


if(!isset($_SESSION['user_id'])){
    header("Location: ../login.php");
    exit();
}


if($_SESSION['role'] != "Administrator"){
    header("Location: ../login.php");
    exit();
}


if(isset($_POST['save'])){

    $name = $_POST['full_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $password = $_POST['password'];
    $role = $_POST['role'];


    $sql = "INSERT INTO users
    (full_name,email,phone,password,role)
    VALUES
    ('$name','$email','$phone','$password','$role')";


    if(mysqli_query($conn,$sql)){

        echo "User added successfully";

    }
    else{

        echo "Failed to add user";

    }

}

?>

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



$message="";


if(isset($_POST['save'])){


    $name=$_POST['full_name'];
    $email=$_POST['email'];
    $phone=$_POST['phone'];
    $password=$_POST['password'];
    $role=$_POST['role'];



    $sql="INSERT INTO users
    (full_name,email,phone,password,role)
    VALUES
    ('$name','$email','$phone','$password','$role')";



    if(mysqli_query($conn,$sql)){

        $message="User added successfully";

    }else{

        $message="Failed to add user";

    }

}


?>


<!DOCTYPE html>
<html>

<head>

<title>Add New User</title>


<style>

body{

    margin:0;
    font-family:Arial, sans-serif;
    background:#f2f5f9;

}



.header{

    background:#1f4e79;
    color:white;
    padding:25px;
    text-align:center;

}



.container{

    display:flex;
    justify-content:center;
    align-items:center;
    padding:40px;

}



.form-card{

    background:white;
    width:450px;
    padding:35px;
    border-radius:15px;
    box-shadow:0 5px 20px rgba(0,0,0,0.15);

}



.form-card h2{

    text-align:center;
    color:#1f4e79;

}



label{

    font-weight:bold;
    color:#333;

}



input,select{


    width:100%;
    padding:12px;
    margin-top:8px;
    margin-bottom:20px;
    border:1px solid #ccc;
    border-radius:8px;
    font-size:15px;

}



input:focus,select:focus{

    border-color:#1f4e79;
    outline:none;

}



button{

    width:100%;
    padding:14px;
    background:#1f4e79;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;

}



button:hover{

    background:#163a5c;

}



.back{

    display:block;
    text-align:center;
    margin-top:20px;
    text-decoration:none;
    background:#6c757d;
    color:white;
    padding:12px;
    border-radius:8px;

}



.message{

    text-align:center;
    color:green;
    font-weight:bold;

}


</style>


</head>


<body>



<div class="header">

<h1>
Funeral & Mourning Support Management System
</h1>

<h2>
Add New User
</h2>

</div>



<div class="container">


<div class="form-card">


<h2>Create Account</h2>



<?php

if($message!=""){

echo "<p class='message'>$message</p>";

}

?>



<form method="POST">



<label>
Full Name
</label>

<input type="text" name="full_name" placeholder="Enter full name" required>



<label>
Email
</label>

<input type="email" name="email" placeholder="Enter email address" required>



<label>
Phone
</label>

<input type="text" name="phone" placeholder="Enter phone number">



<label>
Password
</label>

<input type="password" name="password" placeholder="Create password" required>



<label>
Role
</label>

<select name="role">


<option>Member</option>

<option>Treasurer</option>

<option>Beneficiary Family Representative</option>

<option>Administrator</option>


</select>



<button name="save">
Save User
</button>



</form>



<a class="back" href="dashboard.php">
← Back Dashboard
</a>



</div>


</div>



</body>


</html>