<?php

include "connection.php";


if(!isset($_GET['email'])){

    header("Location: forgot_password.php");
    exit();

}


$email = $_GET['email'];

$message = "";


if(isset($_POST['password'])){


    $password = $_POST['password'];


    $sql = "UPDATE users 
            SET password='$password'
            WHERE email='$email'";


    $result = mysqli_query($conn,$sql);



    if($result){


        echo "
        <script>
        alert('Password changed successfully');
        window.location='login.php';
        </script>
        ";


    }else{


        $message = "Password update failed";


    }


}

?>


<!DOCTYPE html>
<html>

<head>

<title>Reset Password</title>


<style>

body{

    margin:0;
    padding:0;
    font-family:Arial,sans-serif;
    background:linear-gradient(135deg,#800000,#eeeeee);
    height:100vh;
    display:flex;
    justify-content:center;
    align-items:center;

}


.container{

    width:400px;
    background:white;
    padding:35px;
    border-radius:15px;
    box-shadow:0 10px 25px rgba(0,0,0,0.3);
    text-align:center;

}


h2{

    color:#800000;

}


input{

    width:100%;
    padding:12px;
    margin:15px 0;
    border:1px solid #ccc;
    border-radius:8px;
    box-sizing:border-box;

}


button{

    width:100%;
    padding:12px;
    background:#800000;
    color:white;
    border:none;
    border-radius:8px;
    font-size:16px;
    cursor:pointer;

}


button:hover{

    background:#5a0000;

}


.message{

    color:red;

}


</style>

</head>


<body>


<div class="container">


<h2>Create New Password</h2>


<p class="message">
<?php echo $message; ?>
</p>


<form method="POST">


<input 
type="password"
name="password"
placeholder="Enter new password"
required>


<button type="submit">
Update Password
</button>


</form>


</div>


</body>

</html>