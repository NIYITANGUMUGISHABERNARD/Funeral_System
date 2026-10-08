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


/* =========================
   GET USER DATA
========================= */

$stmt = $conn->prepare("
    SELECT
        user_id,
        full_name,
        email,
        phone,
        role,
        status,
        created_at
    FROM users
    WHERE user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows === 0) {
    die("User profile not found.");
}

$user = $result->fetch_assoc();


/* =========================
   UPDATE PROFILE
========================= */

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $phone = trim($_POST["phone"] ?? "");

    if ($full_name === "") {

        $error = "Full name is required.";

    } else {

        $update = $conn->prepare("
            UPDATE users
            SET full_name = ?, phone = ?
            WHERE user_id = ?
        ");

        $update->bind_param(
            "ssi",
            $full_name,
            $phone,
            $user_id
        );

        if ($update->execute()) {

            $_SESSION["full_name"] = $full_name;

            $message =
                "Profile updated successfully.";

            /* Refresh data */

            $user["full_name"] = $full_name;
            $user["phone"] = $phone;

        } else {

            $error =
                "Failed to update profile.";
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

<title>My Profile - Treasurer</title>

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


/* HEADER */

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


/* CONTAINER */

.container {

    max-width: 1000px;

    margin: auto;

    padding: 35px 20px;
}


/* PROFILE */

.profile-card {

    background: white;

    border-radius: 15px;

    padding: 30px;

    box-shadow:
        0 4px 15px rgba(0,0,0,.08);
}


/* PROFILE HEADER */

.profile-header {

    display: flex;

    align-items: center;

    gap: 20px;

    padding-bottom: 25px;

    border-bottom:
        1px solid #e5e7eb;

    margin-bottom: 25px;
}

.avatar {

    width: 80px;

    height: 80px;

    border-radius: 50%;

    background: #166534;

    color: white;

    display: flex;

    align-items: center;

    justify-content: center;

    font-size: 32px;

    font-weight: bold;
}

.profile-header h2 {

    margin: 0;

    color: #166534;
}

.profile-header p {

    margin: 5px 0;

    color: #64748b;
}


/* GRID */

.profile-grid {

    display: grid;

    grid-template-columns:
        repeat(2, 1fr);

    gap: 20px;
}


/* FIELD */

.field {

    display: flex;

    flex-direction: column;

    gap: 7px;
}

.field label {

    font-weight: bold;

    color: #374151;
}

.field input {

    padding: 12px;

    border:
        1px solid #cbd5e1;

    border-radius: 7px;

    font-size: 15px;

    outline: none;
}

.field input:focus {

    border-color: #16a34a;
}


/* READ ONLY */

.readonly {

    background: #f8fafc;
}


/* BUTTON */

.actions {

    margin-top: 25px;

    display: flex;

    justify-content: flex-end;
}

button {

    background: #16a34a;

    color: white;

    border: none;

    padding: 12px 22px;

    border-radius: 7px;

    font-weight: bold;

    cursor: pointer;
}

button:hover {

    background: #15803d;
}


/* ALERT */

.success {

    background: #dcfce7;

    color: #166534;

    padding: 13px;

    border-radius: 7px;

    margin-bottom: 20px;
}

.error {

    background: #fee2e2;

    color: #991b1b;

    padding: 13px;

    border-radius: 7px;

    margin-bottom: 20px;
}


/* ROLE BADGE */

.role {

    display: inline-block;

    background: #dcfce7;

    color: #166534;

    padding: 6px 12px;

    border-radius: 20px;

    font-size: 13px;

    font-weight: bold;
}


/* MOBILE */

@media (max-width: 700px) {

    .header {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }

    .profile-grid {

        grid-template-columns: 1fr;
    }

    .profile-header {

        align-items: flex-start;
    }

}

</style>

</head>

<body>


<!-- HEADER -->

<div class="header">

<div>

<h1>👤 My Profile</h1>

<p>Treasurer Account</p>

</div>

<a
href="dashboard.php"
class="back"
>
← Dashboard
</a>

</div>


<!-- CONTENT -->

<div class="container">


<?php if ($message): ?>

<div class="success">

✓ <?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<?php if ($error): ?>

<div class="error">

⚠ <?= htmlspecialchars($error); ?>

</div>

<?php endif; ?>


<div class="profile-card">


<!-- PROFILE HEADER -->

<div class="profile-header">

<div class="avatar">

<?= strtoupper(
    substr($user["full_name"], 0, 1)
); ?>

</div>

<div>

<h2>

<?= htmlspecialchars(
    $user["full_name"]
); ?>

</h2>

<p>

<?= htmlspecialchars(
    $user["email"]
); ?>

</p>

<span class="role">

<?= htmlspecialchars(
    $user["role"]
); ?>

</span>

</div>

</div>


<!-- PROFILE FORM -->

<form method="POST">


<div class="profile-grid">


<div class="field">

<label>
Full Name
</label>

<input
type="text"
name="full_name"
value="<?= htmlspecialchars(
    $user["full_name"]
); ?>"
required
>

</div>


<div class="field">

<label>
Phone
</label>

<input
type="text"
name="phone"
value="<?= htmlspecialchars(
    $user["phone"] ?? ""
); ?>"
placeholder="Enter phone number"
>

</div>


<div class="field">

<label>
Email
</label>

<input
type="email"
value="<?= htmlspecialchars(
    $user["email"]
); ?>"
class="readonly"
readonly
>

</div>


<div class="field">

<label>
Role
</label>

<input
type="text"
value="<?= htmlspecialchars(
    $user["role"]
); ?>"
class="readonly"
readonly
>

</div>


<div class="field">

<label>
Account Status
</label>

<input
type="text"
value="<?= htmlspecialchars(
    $user["status"]
); ?>"
class="readonly"
readonly
>

</div>


<div class="field">

<label>
Account Created
</label>

<input
type="text"
value="<?= htmlspecialchars(
    $user["created_at"]
); ?>"
class="readonly"
readonly
>

</div>


</div>


<div class="actions">

<button type="submit">

💾 Save Changes

</button>

</div>


</form>


</div>


</div>

</body>

</html>