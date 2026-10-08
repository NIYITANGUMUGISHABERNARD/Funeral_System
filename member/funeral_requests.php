<?php

session_start();

require_once "../db.php";

/* =========================
   MEMBER SECURITY
========================= */

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if (strtolower(trim($_SESSION["role"] ?? "")) !== "member") {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

$message = "";
$message_type = "";

/* =========================
   GET MEMBER ID
========================= */

$stmt = $conn->prepare(
    "SELECT member_id
     FROM members
     WHERE user_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$member = $result->fetch_assoc();

$stmt->close();

if (!$member) {
    die("Member record not found.");
}

$member_id = (int) $member["member_id"];

/* =========================
   SUBMIT FUNERAL REQUEST
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $deceased_name = trim($_POST["deceased_name"] ?? "");
    $relationship = trim($_POST["relationship"] ?? "");
    $death_date = trim($_POST["death_date"] ?? "");
    $funeral_location = trim($_POST["funeral_location"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($deceased_name === "") {

        $message = "Please enter the name of the deceased person.";
        $message_type = "error";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO funeral_requests
             (
                member_id,
                deceased_name,
                relationship,
                death_date,
                funeral_location,
                description,
                status
             )
             VALUES (?, ?, ?, ?, ?, ?, 'Pending')"
        );

        $stmt->bind_param(
            "isssss",
            $member_id,
            $deceased_name,
            $relationship,
            $death_date,
            $funeral_location,
            $description
        );

        if ($stmt->execute()) {

            $request_id = $conn->insert_id;

            $message = "Funeral support request submitted successfully. Your request is now Pending.";
            $message_type = "success";

            /*
             * Create notification for the member
             */

            $notification_message =
                "Your funeral support request #"
                . $request_id
                . " has been submitted and is Pending.";

            $notify = $conn->prepare(
                "INSERT INTO notifications
                 (user_id, message, status)
                 VALUES (?, ?, 'Unread')"
            );

            $notify->bind_param(
                "is",
                $user_id,
                $notification_message
            );

            $notify->execute();
            $notify->close();

        } else {

            $message = "Unable to submit funeral support request.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

/* =========================
   GET MEMBER REQUESTS
========================= */

$stmt = $conn->prepare(
    "SELECT
        request_id,
        deceased_name,
        relationship,
        death_date,
        funeral_location,
        description,
        status,
        request_date
     FROM funeral_requests
     WHERE member_id = ?
     ORDER BY request_date DESC"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$requests = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Funeral Support Requests</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family: Arial, sans-serif;

    background: #f1f5f9;

    color: #1f2937;
}

/* =========================
   HEADER
========================= */

.header {

    background: #166534;

    color: white;

    padding: 18px 30px;
}

.header h1 {

    margin: 0;

    font-size: 22px;
}

.header p {

    margin: 5px 0 0;

    font-size: 13px;

    opacity: .85;
}

/* =========================
   CONTAINER
========================= */

.container {

    max-width: 1150px;

    margin: auto;

    padding: 30px 20px;
}

/* =========================
   CARD
========================= */

.card {

    background: white;

    padding: 25px;

    border-radius: 14px;

    box-shadow: 0 4px 14px rgba(0,0,0,.08);

    margin-bottom: 25px;
}

.card h2 {

    color: #166534;

    margin-top: 0;
}

/* =========================
   FORM
========================= */

.form-group {

    margin-bottom: 17px;
}

.form-group label {

    display: block;

    font-weight: bold;

    margin-bottom: 7px;
}

.form-group input,
.form-group textarea {

    width: 100%;

    padding: 11px;

    border: 1px solid #cbd5e1;

    border-radius: 7px;

    font-size: 15px;
}

.form-group textarea {

    min-height: 110px;

    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus {

    outline: none;

    border-color: #16a34a;
}

/* =========================
   BUTTON
========================= */

.btn {

    display: inline-block;

    padding: 11px 18px;

    border: none;

    border-radius: 7px;

    cursor: pointer;

    text-decoration: none;

    font-weight: bold;

    font-size: 14px;
}

.btn-submit {

    background: #16a34a;

    color: white;
}

.btn-submit:hover {

    background: #15803d;
}

.btn-back {

    background: #64748b;

    color: white;

    margin-top: 15px;
}

/* =========================
   MESSAGE
========================= */

.message {

    padding: 12px;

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

/* =========================
   REQUEST TABLE
========================= */

.table-container {

    overflow-x: auto;
}

table {

    width: 100%;

    border-collapse: collapse;
}

th,
td {

    padding: 12px;

    border-bottom: 1px solid #e2e8f0;

    text-align: left;

    vertical-align: top;
}

th {

    background: #166534;

    color: white;
}

tr:hover {

    background: #f8fafc;
}

/* =========================
   STATUS
========================= */

.status {

    display: inline-block;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}

.pending {

    background: #fef3c7;

    color: #92400e;
}

.approved {

    background: #dcfce7;

    color: #166534;
}

.rejected {

    background: #fee2e2;

    color: #991b1b;
}

/* =========================
   MOBILE
========================= */

@media (max-width: 700px) {

    .container {

        padding: 20px 15px;
    }

}

</style>

</head>

<body>

<div class="header">

<h1>🤝 Funeral Support Requests</h1>

<p>
Submit and monitor your funeral support requests
</p>

</div>


<div class="container">


<?php if ($message !== ""): ?>

<div class="message <?= $message_type; ?>">

<?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<!-- =========================
     NEW REQUEST
========================= -->

<div class="card">

<h2>
📝 Submit New Funeral Support Request
</h2>

<form method="POST">


<div class="form-group">

<label for="deceased_name">
Name of Deceased
</label>

<input
type="text"
id="deceased_name"
name="deceased_name"
placeholder="Enter deceased person's name"
required
>

</div>


<div class="form-group">

<label for="relationship">
Relationship
</label>

<input
type="text"
id="relationship"
name="relationship"
placeholder="Example: Father, Mother, Brother, Sister"
>

</div>


<div class="form-group">

<label for="death_date">
Date of Death
</label>

<input
type="date"
id="death_date"
name="death_date"
>

</div>


<div class="form-group">

<label for="funeral_location">
Funeral Location
</label>

<input
type="text"
id="funeral_location"
name="funeral_location"
placeholder="Enter funeral location"
>

</div>


<div class="form-group">

<label for="description">
Description / Reason for Support
</label>

<textarea
id="description"
name="description"
placeholder="Explain your request..."
></textarea>

</div>


<button
type="submit"
class="btn btn-submit"
>

📤 Submit Request

</button>

</form>

</div>


<!-- =========================
     REQUEST HISTORY
========================= -->

<div class="card">

<h2>
📋 My Funeral Requests
</h2>

<div class="table-container">

<table>

<thead>

<tr>

<th>ID</th>

<th>Deceased</th>

<th>Relationship</th>

<th>Death Date</th>

<th>Location</th>

<th>Status</th>

<th>Request Date</th>

</tr>

</thead>

<tbody>

<?php if ($requests->num_rows > 0): ?>

<?php while ($row = $requests->fetch_assoc()): ?>

<tr>

<td>
<?= (int)$row["request_id"]; ?>
</td>

<td>
<?= htmlspecialchars($row["deceased_name"]); ?>
</td>

<td>
<?= htmlspecialchars($row["relationship"] ?? ""); ?>
</td>

<td>
<?= htmlspecialchars($row["death_date"] ?? ""); ?>
</td>

<td>
<?= htmlspecialchars($row["funeral_location"] ?? ""); ?>
</td>

<td>

<?php if ($row["status"] === "Approved"): ?>

<span class="status approved">
Approved
</span>

<?php elseif ($row["status"] === "Rejected"): ?>

<span class="status rejected">
Rejected
</span>

<?php else: ?>

<span class="status pending">
Pending
</span>

<?php endif; ?>

</td>

<td>
<?= htmlspecialchars($row["request_date"]); ?>
</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="7" style="text-align:center;">

No funeral support requests found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>


<a
href="dashboard.php"
class="btn btn-back"
>

← Back to Dashboard

</a>

</div>


</div>

</body>

</html>

<?php

$stmt->close();

?>