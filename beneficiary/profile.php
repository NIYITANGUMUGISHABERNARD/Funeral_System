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

<title>My Profile - Funeral Support System</title>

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
    max-width: 900px;
    margin: 35px auto;
    padding: 0 20px;
}

.profile-card {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
}

.profile-title {
    color: #1f4e78;
    margin-top: 0;
    margin-bottom: 25px;
}

.profile-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

.info-box {
    background: #f8f9fa;
    padding: 18px;
    border-radius: 8px;
    border: 1px solid #ddd;
}

.label {
    display: block;
    color: #777;
    font-size: 13px;
    margin-bottom: 7px;
}

.value {
    font-size: 16px;
    font-weight: bold;
    word-break: break-word;
}

.actions {
    margin-top: 30px;
}

.btn {
    display: inline-block;
    padding: 12px 20px;
    text-decoration: none;
    border-radius: 7px;
    margin-right: 10px;
}

.btn-primary {
    background: #1f4e78;
    color: white;
}

.btn-secondary {
    background: #e9ecef;
    color: #333;
}

.btn:hover {
    opacity: 0.9;
}

@media (max-width: 700px) {

    .profile-grid {
        grid-template-columns: 1fr;
    }

}

</style>

</head>

<body>

<div class="header">

<h1>My Profile</h1>

<p>Beneficiary Family Representative</p>

</div>

<div class="container">

<div class="profile-card">

<h2 class="profile-title">Profile Information</h2>

<div class="profile-grid">

<div class="info-box">
<span class="label">Full Name</span>
<span class="value">
<?= htmlspecialchars($profile["full_name"] ?? "N/A") ?>
</span>
</div>

<div class="info-box">
<span class="label">Email Address</span>
<span class="value">
<?= htmlspecialchars($profile["email"] ?? "N/A") ?>
</span>
</div>

<div class="info-box">
<span class="label">Phone Number</span>
<span class="value">
<?= htmlspecialchars($profile["phone"] ?? "Not provided") ?>
</span>
</div>

<div class="info-box">
<span class="label">Role</span>
<span class="value">
<?= htmlspecialchars($profile["role"] ?? "N/A") ?>
</span>
</div>

<div class="info-box">
<span class="label">Account Status</span>
<span class="value">
<?= htmlspecialchars($profile["status"] ?? "N/A") ?>
</span>
</div>

<div class="info-box">
<span class="label">Member ID</span>
<span class="value">
<?= htmlspecialchars($profile["member_id"] ?? "N/A") ?>
</span>
</div>

<div class="info-box">
<span class="label">Gender</span>
<span class="value">
<?= htmlspecialchars($profile["gender"] ?? "Not provided") ?>
</span>
</div>

<div class="info-box">
<span class="label">Address</span>
<span class="value">
<?= htmlspecialchars($profile["address"] ?? "Not provided") ?>
</span>
</div>

<div class="info-box">
<span class="label">Join Date</span>
<span class="value">
<?= htmlspecialchars($profile["join_date"] ?? "N/A") ?>
</span>
</div>

</div>

<div class="actions">

<a href="edit_profile.php" class="btn btn-primary">
Edit Profile
</a>

<a href="dashboard.php" class="btn btn-secondary">
Back to Dashboard
</a>

</div>

</div>

</div>

</body>

</html>
