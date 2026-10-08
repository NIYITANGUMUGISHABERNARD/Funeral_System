<?php
session_start();

require_once "../db.php";

/* =========================
   SECURITY
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$message = "";
$error = "";


/* =========================
   CHANGE PASSWORD
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $current_password =
        $_POST["current_password"] ?? "";

    $new_password =
        $_POST["new_password"] ?? "";

    $confirm_password =
        $_POST["confirm_password"] ?? "";


    /* Check empty fields */

    if (
        $current_password === "" ||
        $new_password === "" ||
        $confirm_password === ""
    ) {

        $error =
            "All password fields are required.";

    }

    /* Check new password length */

    elseif (strlen($new_password) < 6) {

        $error =
            "New password must contain at least 6 characters.";

    }

    /* Check confirmation */

    elseif ($new_password !== $confirm_password) {

        $error =
            "New password and confirmation password do not match.";

    }

    else {

        /* =========================
           GET CURRENT PASSWORD
        ========================= */

        $stmt = $conn->prepare("
            SELECT password
            FROM users
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            "i",
            $user_id
        );

        $stmt->execute();

        $result =
            $stmt->get_result();


        if ($result->num_rows === 0) {

            $error =
                "User account was not found.";

        } else {

            $user =
                $result->fetch_assoc();

            $stored_password =
                $user["password"];


            /* =========================
               VERIFY CURRENT PASSWORD
            ========================= */

            $password_valid = false;

            /*
             * Supports normal password_hash()
             * passwords.
             */

            if (
                password_verify(
                    $current_password,
                    $stored_password
                )
            ) {

                $password_valid = true;

            }

            /*
             * Optional support for an old
             * plain-text password.
             */

            elseif (
                hash_equals(
                    $stored_password,
                    $current_password
                )
            ) {

                $password_valid = true;
            }


            if (!$password_valid) {

                $error =
                    "Current password is incorrect.";

            } else {

                /* =========================
                   HASH NEW PASSWORD
                ========================= */

                $hashed_password =
                    password_hash(
                        $new_password,
                        PASSWORD_DEFAULT
                    );


                /* =========================
                   UPDATE PASSWORD
                ========================= */

                $update = $conn->prepare("
                    UPDATE users
                    SET password = ?
                    WHERE user_id = ?
                ");

                $update->bind_param(
                    "si",
                    $hashed_password,
                    $user_id
                );


                if ($update->execute()) {

                    $message =
                        "Password changed successfully.";

                } else {

                    $error =
                        "Failed to change password.";
                }
            }
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Change Password - Treasurer</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f1f5f9;

    color: #1f2937;
}


/* =========================
   HEADER
========================= */

.header {

    background: #14532d;

    color: white;

    padding: 20px 30px;

    display: flex;

    justify-content: space-between;

    align-items: center;
}

.header h1 {

    margin: 0;

    font-size: 24px;
}

.header p {

    margin: 5px 0 0;

    opacity: .85;
}

.back {

    background: white;

    color: #166534;

    text-decoration: none;

    padding: 10px 16px;

    border-radius: 7px;

    font-weight: bold;
}

.back:hover {

    background: #dcfce7;
}


/* =========================
   CONTAINER
========================= */

.container {

    max-width: 600px;

    margin: 50px auto;

    padding: 0 20px;
}


/* =========================
   CARD
========================= */

.card {

    background: white;

    padding: 30px;

    border-radius: 15px;

    box-shadow:
        0 4px 15px rgba(0,0,0,.08);
}

.card h2 {

    margin-top: 0;

    color: #166534;
}

.description {

    color: #64748b;

    margin-bottom: 25px;

    line-height: 1.6;
}


/* =========================
   FORM
========================= */

.form-group {

    margin-bottom: 20px;
}

.form-group label {

    display: block;

    margin-bottom: 7px;

    font-weight: bold;

    color: #374151;
}

.form-group input {

    width: 100%;

    padding: 12px;

    border:
        1px solid #cbd5e1;

    border-radius: 7px;

    font-size: 15px;

    outline: none;
}

.form-group input:focus {

    border-color: #16a34a;

    box-shadow:
        0 0 0 2px #dcfce7;
}


/* =========================
   BUTTON
========================= */

button {

    width: 100%;

    background: #16a34a;

    color: white;

    border: none;

    padding: 13px;

    border-radius: 7px;

    font-size: 15px;

    font-weight: bold;

    cursor: pointer;
}

button:hover {

    background: #15803d;
}


/* =========================
   ALERTS
========================= */

.success {

    background: #dcfce7;

    color: #166534;

    padding: 13px;

    border-radius: 7px;

    margin-bottom: 20px;

    border-left:
        5px solid #16a34a;
}

.error {

    background: #fee2e2;

    color: #991b1b;

    padding: 13px;

    border-radius: 7px;

    margin-bottom: 20px;

    border-left:
        5px solid #dc2626;
}


/* =========================
   PASSWORD RULES
========================= */

.rules {

    margin-top: 20px;

    background: #f8fafc;

    padding: 15px;

    border-radius: 8px;

    color: #64748b;

    font-size: 14px;

    line-height: 1.7;
}


/* =========================
   MOBILE
========================= */

@media (max-width: 700px) {

    .header {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }

    .container {

        margin-top: 25px;
    }

}

</style>

</head>

<body>


<!-- =========================
     HEADER
========================= -->

<div class="header">

<div>

<h1>🔐 Change Password</h1>

<p>Treasurer Account Security</p>

</div>

<a
href="profile.php"
class="back"
>
← My Profile
</a>

</div>


<!-- =========================
     CONTENT
========================= -->

<div class="container">


<div class="card">


<h2>
Change Your Password
</h2>

<p class="description">

For your account security, enter your
current password and create a new password.

</p>


<!-- SUCCESS -->

<?php if ($message): ?>

<div class="success">

✓ <?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<!-- ERROR -->

<?php if ($error): ?>

<div class="error">

⚠ <?= htmlspecialchars($error); ?>

</div>

<?php endif; ?>


<form
method="POST"
autocomplete="off"
>


<!-- CURRENT PASSWORD -->

<div class="form-group">

<label>
Current Password
</label>

<input
type="password"
name="current_password"
placeholder="Enter current password"
required
>

</div>


<!-- NEW PASSWORD -->

<div class="form-group">

<label>
New Password
</label>

<input
type="password"
name="new_password"
placeholder="Enter new password"
minlength="6"
required
>

</div>


<!-- CONFIRM -->

<div class="form-group">

<label>
Confirm New Password
</label>

<input
type="password"
name="confirm_password"
placeholder="Confirm new password"
minlength="6"
required
>

</div>


<button
type="submit"
>
🔐 Change Password
</button>


</form>


<div class="rules">

<strong>Password requirements:</strong>

<br>

✓ At least 6 characters

<br>

✓ New password must match confirmation

<br>

✓ Current password must be correct

</div>


</div>


</div>


</body>

</html>