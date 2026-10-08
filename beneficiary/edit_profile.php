<?php

session_start();

if (
    !isset($_SESSION["user_id"]) ||
    !isset($_SESSION["role"]) ||
    strtolower(trim($_SESSION["role"])) !== "beneficiary family representative"
) {
    header("Location: ../login.php");
    exit();
}

require_once "../db.php";

$user_id = (int) $_SESSION["user_id"];
$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $phone = trim($_POST["phone"] ?? "");
    $address = trim($_POST["address"] ?? "");
    $gender = trim($_POST["gender"] ?? "");

    if ($full_name === "") {

        $message = "Full Name is required.";
        $message_type = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif ($gender !== "Male" && $gender !== "Female") {

        $message = "Please select a valid gender.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare(
            "UPDATE users
             SET full_name = ?, email = ?, phone = ?
             WHERE user_id = ?"
        );

        if ($stmt) {

            $stmt->bind_param(
                "sssi",
                $full_name,
                $email,
                $phone,
                $user_id
            );

            if ($stmt->execute()) {

                $stmt->close();

                $stmt = $conn->prepare(
                    "UPDATE members
                     SET address = ?, gender = ?
                     WHERE user_id = ?"
                );

                if ($stmt) {

                    $stmt->bind_param(
                        "ssi",
                        $address,
                        $gender,
                        $user_id
                    );

                    if ($stmt->execute()) {

                        $_SESSION["full_name"] = $full_name;
                        $_SESSION["email"] = $email;

                        $message = "Profile updated successfully.";
                        $message_type = "success";

                    } else {

                        $message = "User information updated, but family information could not be updated.";
                        $message_type = "error";
                    }

                    $stmt->close();

                } else {

                    $message = "Database error while updating family information.";
                    $message_type = "error";
                }

            } else {

                if ($conn->errno === 1062) {
                    $message = "This email address is already being used by another account.";
                } else {
                    $message = "Unable to update profile.";
                }

                $message_type = "error";
                $stmt->close();
            }

        } else {

            $message = "Database error.";
            $message_type = "error";
        }
    }
}

$stmt = $conn->prepare(
    "SELECT
        u.full_name,
        u.email,
        u.phone,
        u.role,
        u.status,
        m.member_id,
        m.address,
        m.gender,
        m.join_date
     FROM users u
     LEFT JOIN members m ON u.user_id = m.user_id
     WHERE u.user_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$profile = $result->fetch_assoc();

$stmt->close();

if (!$profile) {
    die("Profile information not found.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Edit Profile - Funeral Support System</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    color: #333;
}

.header {
    background: #1f4e78;
    color: white;
    padding: 25px 35px;
}

.header h1 {
    margin: 0;
}

.header p {
    margin: 6px 0 0;
}

.container {
    max-width: 800px;
    margin: 35px auto;
    padding: 0 20px;
}

.card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.card h2 {
    color: #1f4e78;
    margin-top: 0;
    margin-bottom: 25px;
}

.form-group {
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input,
select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-size: 15px;
}

input:focus,
select:focus {
    outline: none;
    border-color: #1f4e78;
}

button,
.btn {
    display: inline-block;
    padding: 12px 20px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
    font-size: 15px;
}

button {
    background: #1f4e78;
    color: white;
}

button:hover {
    opacity: 0.9;
}

.btn {
    background: #e9ecef;
    color: #333;
    margin-left: 8px;
}

.message {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 20px;
}

.success {
    background: #d4edda;
    color: #155724;
}

.error {
    background: #f8d7da;
    color: #721c24;
}

.required {
    color: #dc3545;
}

@media (max-width: 700px) {

    .container {
        margin-top: 20px;
    }

    .card {
        padding: 20px;
    }

}

</style>

</head>

<body>

<div class="header">

<h1>Edit Profile</h1>

<p>Beneficiary Family Representative</p>

</div>

<div class="container">

<div class="card">

<h2>Update Your Information</h2>

<?php if ($message !== ""): ?>

<div class="message <?= htmlspecialchars($message_type) ?>">
    <?= htmlspecialchars($message) ?>
</div>

<?php endif; ?>

<form method="POST">

<div class="form-group">

<label for="full_name">
Full Name <span class="required">*</span>
</label>

<input
    type="text"
    id="full_name"
    name="full_name"
    value="<?= htmlspecialchars($profile["full_name"] ?? "") ?>"
    required
>

</div>

<div class="form-group">

<label for="email">
Email Address <span class="required">*</span>
</label>

<input
    type="email"
    id="email"
    name="email"
    value="<?= htmlspecialchars($profile["email"] ?? "") ?>"
    required
>

</div>

<div class="form-group">

<label for="phone">
Phone Number
</label>

<input
    type="text"
    id="phone"
    name="phone"
    value="<?= htmlspecialchars($profile["phone"] ?? "") ?>"
    placeholder="Enter your phone number"
>

</div>

<div class="form-group">

<label for="address">
Address
</label>

<input
    type="text"
    id="address"
    name="address"
    value="<?= htmlspecialchars($profile["address"] ?? "") ?>"
    placeholder="Enter your address"
>

</div>

<div class="form-group">

<label for="gender">
Gender <span class="required">*</span>
</label>

<select id="gender" name="gender" required>

<option value="">-- Select Gender --</option>

<option value="Male"
<?= (($profile["gender"] ?? "") === "Male") ? "selected" : "" ?>>
Male
</option>

<option value="Female"
<?= (($profile["gender"] ?? "") === "Female") ? "selected" : "" ?>>
Female
</option>

</select>

</div>

<button type="submit">
Save Changes
</button>

<a href="profile.php" class="btn">
Cancel
</a>

</form>

</div>

</div>

</body>

</html>
