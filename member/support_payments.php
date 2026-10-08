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
   GET SUPPORT PAYMENTS
========================= */

$stmt = $conn->prepare(
    "SELECT
        sp.payment_id,
        sp.request_id,
        sp.amount,
        sp.payment_date,
        fr.deceased_name,
        fr.relationship,
        fr.status AS request_status
     FROM support_payments sp
     INNER JOIN funeral_requests fr
        ON sp.request_id = fr.request_id
     WHERE fr.member_id = ?
     ORDER BY sp.payment_date DESC, sp.payment_id DESC"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$payments = $stmt->get_result();

/* =========================
   TOTAL SUPPORT RECEIVED
========================= */

$stmt_total = $conn->prepare(
    "SELECT COALESCE(SUM(sp.amount), 0) AS total
     FROM support_payments sp
     INNER JOIN funeral_requests fr
        ON sp.request_id = fr.request_id
     WHERE fr.member_id = ?"
);

$stmt_total->bind_param("i", $member_id);
$stmt_total->execute();

$total_result = $stmt_total->get_result();
$total_row = $total_result->fetch_assoc();

$total_support = (float) ($total_row["total"] ?? 0);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>My Support Payments</title>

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

/* HEADER */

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

/* CONTAINER */

.container {
    max-width: 1100px;
    margin: auto;
    padding: 30px 20px;
}

/* SUMMARY */

.summary {
    background: linear-gradient(
        135deg,
        #166534,
        #22c55e
    );

    color: white;
    padding: 25px;
    border-radius: 14px;
    margin-bottom: 25px;
    box-shadow: 0 4px 14px rgba(0,0,0,.10);
}

.summary h2 {
    margin: 0 0 8px;
}

.summary .amount {
    font-size: 30px;
    font-weight: bold;
}

/* CARD */

.card {
    background: white;
    padding: 25px;
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(0,0,0,.08);
}

.card h2 {
    color: #166534;
    margin-top: 0;
}

/* TABLE */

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

/* STATUS */

.status {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.approved {
    background: #dcfce7;
    color: #166534;
}

.pending {
    background: #fef3c7;
    color: #92400e;
}

.rejected {
    background: #fee2e2;
    color: #991b1b;
}

/* BUTTON */

.btn {
    display: inline-block;
    padding: 11px 18px;
    border-radius: 7px;
    text-decoration: none;
    font-weight: bold;
    margin-top: 20px;
}

.btn-back {
    background: #64748b;
    color: white;
}

.btn-back:hover {
    background: #475569;
}

/* MOBILE */

@media (max-width: 700px) {

    .container {
        padding: 20px 15px;
    }

}

</style>

</head>

<body>

<div class="header">

<h1>🤝 My Support Payments</h1>

<p>
View funeral support received
</p>

</div>


<div class="container">


<!-- =========================
     TOTAL SUPPORT
========================= -->

<div class="summary">

<h2>
Total Support Received
</h2>

<div class="amount">

<?= number_format($total_support, 2); ?> RWF

</div>

</div>


<!-- =========================
     PAYMENT HISTORY
========================= -->

<div class="card">

<h2>
📋 Support Payment History
</h2>

<div class="table-container">

<table>

<thead>

<tr>

<th>Payment ID</th>

<th>Request ID</th>

<th>Deceased</th>

<th>Relationship</th>

<th>Amount</th>

<th>Payment Date</th>

<th>Request Status</th>

</tr>

</thead>

<tbody>

<?php if ($payments->num_rows > 0): ?>

<?php while ($row = $payments->fetch_assoc()): ?>

<tr>

<td>
<?= (int) $row["payment_id"]; ?>
</td>

<td>
#<?= (int) $row["request_id"]; ?>
</td>

<td>
<?= htmlspecialchars($row["deceased_name"]); ?>
</td>

<td>
<?= htmlspecialchars($row["relationship"] ?? ""); ?>
</td>

<td>
<strong>
<?= number_format((float)$row["amount"], 2); ?> RWF
</strong>
</td>

<td>
<?= htmlspecialchars($row["payment_date"] ?? ""); ?>
</td>

<td>

<?php if ($row["request_status"] === "Approved"): ?>

<span class="status approved">
Approved
</span>

<?php elseif ($row["request_status"] === "Rejected"): ?>

<span class="status rejected">
Rejected
</span>

<?php else: ?>

<span class="status pending">
Pending
</span>

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="7" style="text-align:center;">

No support payments found.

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
$stmt_total->close();

?>