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

$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "treasurer" && $role !== "administrator") {
    header("Location: ../login.php");
    exit();
}

/* =========================
   SUMMARY
========================= */

$total_records = 0;
$total_amount = 0;
$pending_records = 0;
$pending_amount = 0;
$confirmed_records = 0;
$confirmed_amount = 0;

$summary = $conn->query("
    SELECT
        COUNT(*) AS total_records,
        COALESCE(SUM(amount),0) AS total_amount,
        SUM(status = 'Pending') AS pending_records,
        COALESCE(SUM(
            CASE
                WHEN status = 'Pending'
                THEN amount
                ELSE 0
            END
        ),0) AS pending_amount,
        SUM(status = 'Confirmed') AS confirmed_records,
        COALESCE(SUM(
            CASE
                WHEN status = 'Confirmed'
                THEN amount
                ELSE 0
            END
        ),0) AS confirmed_amount
    FROM contributions
");

if ($summary) {
    $data = $summary->fetch_assoc();

    $total_records = (int)$data["total_records"];
    $total_amount = (float)$data["total_amount"];

    $pending_records = (int)$data["pending_records"];
    $pending_amount = (float)$data["pending_amount"];

    $confirmed_records = (int)$data["confirmed_records"];
    $confirmed_amount = (float)$data["confirmed_amount"];
}

/* =========================
   CONTRIBUTIONS LIST
========================= */

$contributions = $conn->query("
    SELECT
        c.contribution_id,
        c.amount,
        c.payment_method,
        c.payment_date,
        c.status,
        u.full_name,
        u.email,
        u.phone
    FROM contributions c

    INNER JOIN members m
        ON c.member_id = m.member_id

    INNER JOIN users u
        ON m.user_id = u.user_id

    ORDER BY c.contribution_id DESC
");

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Contribution Reports</title>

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
    background: #14532d;
    color: white;

    padding: 20px 30px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    box-shadow: 0 2px 8px rgba(0,0,0,.15);
}

.header h1 {
    margin: 0;
    font-size: 23px;
}

.header p {
    margin: 5px 0 0;
    opacity: .85;
}

.back {
    background: white;
    color: #166534;

    text-decoration: none;

    padding: 10px 15px;

    border-radius: 7px;

    font-weight: bold;
}

/* CONTAINER */

.container {
    max-width: 1250px;
    margin: auto;
    padding: 30px 20px;
}

/* TITLE */

.page-title {
    margin-bottom: 25px;
}

.page-title h2 {
    margin: 0;
    color: #166534;
}

.page-title p {
    color: #64748b;
}

/* SUMMARY */

.summary {
    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(220px, 1fr));

    gap: 20px;

    margin-bottom: 30px;
}

.box {
    background: white;

    padding: 22px;

    border-radius: 13px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.icon {
    font-size: 30px;
}

.label {
    color: #64748b;
    font-size: 14px;
    margin-top: 8px;
}

.number {
    font-size: 25px;
    font-weight: bold;
    color: #166534;
    margin-top: 7px;
}

.amount {
    color: #475569;
    margin-top: 5px;
}

/* REPORT TABLE */

.report {
    background: white;

    padding: 25px;

    border-radius: 13px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);

    overflow-x: auto;
}

.report h2 {
    color: #166534;
    margin-top: 0;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 900px;
}

th {
    background: #166534;
    color: white;
    padding: 13px;
    text-align: left;
}

td {
    padding: 12px;
    border-bottom: 1px solid #e5e7eb;
}

tr:hover {
    background: #f8fafc;
}

/* STATUS */

.status {
    padding: 6px 11px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}

.pending {
    background: #fef3c7;
    color: #92400e;
}

.confirmed {
    background: #dcfce7;
    color: #166534;
}

/* PRINT */

.print-btn {
    background: #2563eb;
    color: white;

    border: none;

    padding: 10px 17px;

    border-radius: 7px;

    cursor: pointer;

    margin-bottom: 20px;
}

.print-btn:hover {
    background: #1d4ed8;
}

/* PRINT STYLE */

@media print {

    .header {
        background: white;
        color: black;
    }

    .back,
    .print-btn {
        display: none;
    }

    body {
        background: white;
    }

    .box,
    .report {
        box-shadow: none;
        border: 1px solid #ddd;
    }
}

/* MOBILE */

@media (max-width: 700px) {

    .header {
        flex-direction: column;
        align-items: flex-start;
        gap: 15px;
    }

    .container {
        padding: 20px 12px;
    }
}

</style>

</head>

<body>


<!-- HEADER -->

<div class="header">

<div>

<h1>
📊 Contribution Reports
</h1>

<p>
Financial contribution summary and records
</p>

</div>

<a
href="../treasurer/dashboard.php"
class="back"
>
← Dashboard
</a>

</div>


<div class="container">


<!-- TITLE -->

<div class="page-title">

<h2>
Contribution Financial Report
</h2>

<p>
Review all member contributions and their current status.
</p>

</div>


<!-- SUMMARY -->

<div class="summary">


<!-- TOTAL -->

<div class="box">

<div class="icon">
💰
</div>

<div class="label">
Total Contributions
</div>

<div class="number">
<?= $total_records; ?>
</div>

<div class="amount">
<?= number_format($total_amount, 2); ?> RWF
</div>

</div>


<!-- PENDING -->

<div class="box">

<div class="icon">
⏳
</div>

<div class="label">
Pending Contributions
</div>

<div class="number">
<?= $pending_records; ?>
</div>

<div class="amount">
<?= number_format($pending_amount, 2); ?> RWF
</div>

</div>


<!-- CONFIRMED -->

<div class="box">

<div class="icon">
✅
</div>

<div class="label">
Confirmed Contributions
</div>

<div class="number">
<?= $confirmed_records; ?>
</div>

<div class="amount">
<?= number_format($confirmed_amount, 2); ?> RWF
</div>

</div>


</div>


<!-- PRINT -->

<button
class="print-btn"
onclick="window.print()"
>
🖨 Print Report
</button>


<!-- TABLE -->

<div class="report">

<h2>
All Contributions
</h2>

<table>

<thead>

<tr>

<th>ID</th>
<th>Member</th>
<th>Email</th>
<th>Phone</th>
<th>Amount</th>
<th>Payment Method</th>
<th>Date</th>
<th>Status</th>

</tr>

</thead>

<tbody>

<?php if ($contributions && $contributions->num_rows > 0): ?>

<?php while ($row = $contributions->fetch_assoc()): ?>

<tr>

<td>
<?= (int)$row["contribution_id"]; ?>
</td>

<td>
<strong>
<?= htmlspecialchars($row["full_name"]); ?>
</strong>
</td>

<td>
<?= htmlspecialchars($row["email"]); ?>
</td>

<td>
<?= htmlspecialchars($row["phone"] ?? "N/A"); ?>
</td>

<td>

<strong>
<?= number_format(
    (float)$row["amount"],
    2
); ?>
RWF
</strong>

</td>

<td>
<?= htmlspecialchars(
    $row["payment_method"] ?? "N/A"
); ?>
</td>

<td>
<?= htmlspecialchars(
    $row["payment_date"] ?? "N/A"
); ?>
</td>

<td>

<?php if ($row["status"] === "Confirmed"): ?>

<span class="status confirmed">
✓ Confirmed
</span>

<?php else: ?>

<span class="status pending">
⏳ Pending
</span>

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td
colspan="8"
style="text-align:center;padding:35px;"
>

No contribution records found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>

</div>


</div>

</body>

</html>