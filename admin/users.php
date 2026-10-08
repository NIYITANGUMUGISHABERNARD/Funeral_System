<?php

session_start();

require_once "../db.php";

/* =========================
   ADMIN SECURITY
========================= */

if (!isset($_SESSION["user_id"]) || !isset($_SESSION["role"])) {
    header("Location: ../login.php");
    exit();
}

if (strtolower(trim($_SESSION["role"])) !== "administrator") {
    die("Access denied. Administrator only.");
}

/* =========================
   SELECT ROLE
========================= */

$selected_role = trim($_GET["role"] ?? "");

/* Only allow these roles */
$allowed_roles = [
    "Member",
    "Treasurer",
    "Beneficiary Family Representative"
];

if ($selected_role !== "" && !in_array($selected_role, $allowed_roles, true)) {
    $selected_role = "";
}

/* =========================
   USER ACTIONS
========================= */

$message = "";
$message_type = "";

/* Activate / Deactivate */

if (isset($_GET["action"], $_GET["id"])) {

    $action = $_GET["action"];
    $user_id = (int) $_GET["id"];

    if ($action === "activate") {
        $status = "Active";
    } elseif ($action === "deactivate") {
        $status = "Inactive";
    } else {
        $status = "";
    }

    if ($status !== "") {

        $stmt = $conn->prepare(
            "UPDATE users
             SET status = ?
             WHERE user_id = ?
             AND role != 'Administrator'"
        );

        $stmt->bind_param("si", $status, $user_id);

        if ($stmt->execute()) {
            $message = "User status updated successfully.";
            $message_type = "success";
        } else {
            $message = "Failed to update user status.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

/* =========================
   DELETE USER
========================= */

if (isset($_GET["delete"])) {

    $user_id = (int) $_GET["delete"];

    $stmt = $conn->prepare(
        "DELETE FROM users
         WHERE user_id = ?
         AND role != 'Administrator'"
    );

    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $message = "User deleted successfully.";
        $message_type = "success";
    } else {
        $message = "Failed to delete user.";
        $message_type = "error";
    }

    $stmt->close();
}

/* =========================
   GET USERS
========================= */

if ($selected_role !== "") {

    $stmt = $conn->prepare(
        "SELECT user_id,
                full_name,
                email,
                phone,
                role,
                status,
                created_at
         FROM users
         WHERE role = ?
         ORDER BY user_id DESC"
    );

    $stmt->bind_param("s", $selected_role);
    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query(
        "SELECT user_id,
                full_name,
                email,
                phone,
                role,
                status,
                created_at
         FROM users
         ORDER BY user_id DESC"
    );
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
<?= $selected_role !== "" ? "Manage " . htmlspecialchars($selected_role) : "Manage Users"; ?>
</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f0fdf4;
}

.header {
    background: #166534;
    color: white;
    padding: 22px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.header h1 {
    margin: 0;
}

.back {
    background: #374151;
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 6px;
}

.container {
    padding: 30px;
}

.top-bar {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

.top-bar h2 {
    margin: 0 0 8px 0;
    color: #166534;
}

.top-bar p {
    margin: 0;
    color: #555;
}

.add {
    background: #16a34a;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 6px;
}

.table-container {
    background: white;
    padding: 20px;
    border-radius: 10px;
    overflow-x: auto;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #166534;
    color: white;
    padding: 13px;
    text-align: left;
}

td {
    padding: 12px;
    border-bottom: 1px solid #ddd;
}

tr:hover {
    background: #f0fdf4;
}

.badge {
    padding: 6px 10px;
    border-radius: 15px;
    font-size: 13px;
    font-weight: bold;
}

.active {
    background: #dcfce7;
    color: #166534;
}

.inactive {
    background: #fee2e2;
    color: #991b1b;
}

.admin {
    background: #e0e7ff;
    color: #3730a3;
}

.btn {
    display: inline-block;
    padding: 7px 10px;
    margin: 2px;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-size: 13px;
}

.activate {
    background: #16a34a;
}

.deactivate {
    background: #f59e0b;
}

.edit {
    background: #2563eb;
}

.delete {
    background: #dc2626;
}

.message {
    padding: 14px;
    border-radius: 7px;
    margin-bottom: 20px;
    font-weight: bold;
}

.success {
    background: #dcfce7;
    color: #166534;
}

.error {
    background: #fee2e2;
    color: #991b1b;
}

</style>

</head>

<body>

<div class="header">

<h1>

<?php

if ($selected_role === "Member") {

    echo "Manage Members";

} elseif ($selected_role === "Treasurer") {

    echo "Manage Treasurers";

} elseif ($selected_role === "Beneficiary Family Representative") {

    echo "Manage Families";

} else {

    echo "Manage Users";

}

?>

</h1>

<a href="dashboard.php" class="back">
← Dashboard
</a>

</div>


<div class="container">

<div class="top-bar">

<div>

<h2>

<?php

if ($selected_role === "Member") {

    echo "Members";

} elseif ($selected_role === "Treasurer") {

    echo "Treasurers";

} elseif ($selected_role === "Beneficiary Family Representative") {

    echo "Family Representatives";

} else {

    echo "User Management";

}

?>

</h2>

<p>

<?php

if ($selected_role === "Member") {

    echo "Manage members registered in the system.";

} elseif ($selected_role === "Treasurer") {

    echo "Manage treasurer accounts.";

} elseif ($selected_role === "Beneficiary Family Representative") {

    echo "Manage beneficiary family representatives.";

} else {

    echo "Manage Members, Treasurers and Family Representatives.";

}

?>

</p>

</div>


<a href="add_user.php" class="add">
+ Add New User
</a>

</div>


<?php if ($message !== ""): ?>

<div class="message <?= htmlspecialchars($message_type); ?>">

<?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<div class="table-container">

<table>

<thead>

<tr>

<th>ID</th>
<th>Full Name</th>
<th>Email</th>
<th>Phone</th>
<th>Role</th>
<th>Status</th>
<th>Created</th>
<th>Actions</th>

</tr>

</thead>

<tbody>

<?php if ($result && $result->num_rows > 0): ?>

<?php while ($user = $result->fetch_assoc()): ?>

<tr>

<td>
<?= (int)$user["user_id"]; ?>
</td>

<td>
<?= htmlspecialchars($user["full_name"]); ?>
</td>

<td>
<?= htmlspecialchars($user["email"]); ?>
</td>

<td>
<?= htmlspecialchars($user["phone"] ?? ""); ?>
</td>

<td>

<?php if ($user["role"] === "Administrator"): ?>

<span class="badge admin">
Administrator
</span>

<?php else: ?>

<?= htmlspecialchars($user["role"]); ?>

<?php endif; ?>

</td>

<td>

<?php if ($user["status"] === "Active"): ?>

<span class="badge active">
Active
</span>

<?php else: ?>

<span class="badge inactive">
Inactive
</span>

<?php endif; ?>

</td>

<td>
<?= htmlspecialchars($user["created_at"]); ?>
</td>

<td>

<?php if ($user["role"] !== "Administrator"): ?>

<?php if ($user["status"] === "Active"): ?>

<a class="btn deactivate"
   href="users.php?action=deactivate&id=<?= $user["user_id"]; ?><?= $selected_role !== "" ? '&role=' . urlencode($selected_role) : ''; ?>"
   onclick="return confirm('Deactivate this user?');">

Deactivate

</a>

<?php else: ?>

<a class="btn activate"
   href="users.php?action=activate&id=<?= $user["user_id"]; ?><?= $selected_role !== "" ? '&role=' . urlencode($selected_role) : ''; ?>">

Activate

</a>

<?php endif; ?>


<a class="btn edit"
   href="edit_user.php?id=<?= $user["user_id"]; ?>">

Edit

</a>


<a class="btn delete"
   href="users.php?delete=<?= $user["user_id"]; ?><?= $selected_role !== "" ? '&role=' . urlencode($selected_role) : ''; ?>"
   onclick="return confirm('Are you sure you want to delete this user?');">

Delete

</a>

<?php else: ?>

<strong>
Protected
</strong>

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="8" style="text-align:center; padding:30px;">

No users found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>

</div>

</body>

</html>