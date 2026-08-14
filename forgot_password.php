<?php

include "connection.php";

$message = "";


if(isset($_POST['email'])){


    $email = $_POST['email'];


    $sql = "SELECT * FROM users WHERE email='$email'";


    $result = mysqli_query($conn, $sql);



    if(mysqli_num_rows($result) > 0){


        header("Location: reset_password.php?email=$email");
        exit();


    }else{


        $message = "Email address not found";


    }


}

?>


<!DOCTYPE html>
<html>

<head>

<title>Forgot Password</title>

<style>

body{

    margin:0;
    padding:0;
    font-family:Arial, sans-serif;
    background:linear-gradient(135deg,#800000,#f4f4f4);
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
    box-shadow:0px 10px 25px rgba(0,0,0,0.3);
    text-align:center;

}


h2{

    color:#800000;
    margin-bottom:20px;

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
    cursor:pointer;
    font-size:16px;

}


button:hover{

    background:#5a0000;

}


.message{

    color:red;
    margin-bottom:10px;

}


a{

    display:block;
    margin-top:15px;
    color:#800000;
    text-decoration:none;

}


</style>

</head>


<body>


<div class="container">


<h2>Forgot Password</h2>


<p class="message">
<?php echo $message; ?>
</p>


<form method="POST">


<input 
type="email" 
name="email" 
placeholder="Enter your email address"
required>


<button type="submit">
Continue
</button>


</form>


<a href="login.php">
Back to Login
</a>


</div>


</body>

</html>