<?php

session_start();

require_once "../db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["role"] !== "Administrator") {
    header("Location: ../login.php");
    exit();
}

if (!isset($_GET["id"]) || !is_numeric($_GET["id"])) {
    header("Location: users.php");
    exit();
}

$user_id = (int) $_GET["id"];

$stmt = $conn->prepare(
    "SELECT user_id, full_name, email, phone, role, status
     FROM users
     WHERE user_id = ? AND role != 'Administrator'"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows !== 1) {
    header("Location: users.php");
    exit();
}

$user = $result->fetch_assoc();

$stmt->close();

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $role = $_POST["role"];
    $status = $_POST["status"];

    $allowed_roles = [
        "Member",
        "Treasurer",
        "Beneficiary Family Representative"
    ];

    $allowed_status = [
        "Active",
        "Inactive"
    ];

    if (
        $full_name === "" ||
        $email === "" ||
        !in_array($role, $allowed_roles, true) ||
        !in_array($status, $allowed_status, true)
    ) {

        $message = "Please provide valid information.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE users
             SET full_name = ?,
                 email = ?,
                 phone = ?,
                 role = ?,
                 status = ?
             WHERE user_id = ?
             AND role != 'Administrator'"
        );

        $stmt->bind_param(
            "sssssi",
            $full_name,
            $email,
            $phone,
            $role,
            $status,
            $user_id
        );

        if ($stmt->execute()) {

            header("Location: users.php");
            exit();

        } else {

            $message = "Failed to update user: " . $conn->error;

        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Edit User</title>

<style>

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f1f5f9;
}

.header {
    background: #166534;
    color: white;
    padding: 25px 40px;
}

.container {
    max-width: 700px;
    margin: 40px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,.08);
}

label {
    display: block;
    margin-top: 15px;
    margin-bottom: 7px;
    font-weight: bold;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 15px;
}

button {
    margin-top: 25px;
    padding: 12px 20px;
    background: #166534;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.back {
    display: inline-block;
    margin-top: 15px;
    padding: 10px 15px;
    background: #475569;
    color: white;
    text-decoration: none;
    border-radius: 7px;
}

.error {
    background: #fee2e2;
    color: #991b1b;
    padding: 12px;
    border-radius: 7px;
}

</style>

</head>

<body>

<div class="header">

<h1>
Funeral & Mourning Support Management System
</h1>

<p>
Administrator → Edit User
</p>

</div>


<div class="container">

<div class="card">

<h2>
Edit User
</h2>


<?php if ($message !== ""): ?>

<div class="error">

<?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<form method="POST">

<label>
Full Name
</label>

<input
type="text"
name="full_name"
value="<?= htmlspecialchars($user["full_name"]); ?>"
required
>


<label>
Email
</label>

<input
type="email"
name="email"
value="<?= htmlspecialchars($user["email"]); ?>"
required
>


<label>
Phone
</label>

<input
type="text"
name="phone"
value="<?= htmlspecialchars($user["phone"] ?? ""); ?>"
>


<label>
Role
</label>

<select name="role" required>

<option value="Member"
<?= $user["role"] === "Member" ? "selected" : ""; ?>>

Member

</option>

<option value="Treasurer"
<?= $user["role"] === "Treasurer" ? "selected" : ""; ?>>

Treasurer

</option>

<option value="Beneficiary Family Representative"
<?= $user["role"] === "Beneficiary Family Representative" ? "selected" : ""; ?>>

Beneficiary Family Representative

</option>

</select>


<label>
Status
</label>

<select name="status" required>

<option value="Active"
<?= $user["status"] === "Active" ? "selected" : ""; ?>>

Active

</option>

<option value="Inactive"
<?= $user["status"] === "Inactive" ? "selected" : ""; ?>>

Inactive

</option>

</select>


<button type="submit">
Save Changes
</button>

</form>


<a class="back" href="users.php">
← Back to Manage Users
</a>

</div>

</div>

</body>

</html>