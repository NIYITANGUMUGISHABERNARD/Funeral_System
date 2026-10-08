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

if ($role !== "treasurer") {
    header("Location: ../login.php");
    exit();
}


/* =========================
   FILTERS
========================= */

$status = trim($_GET["status"] ?? "");
$from_date = trim($_GET["from_date"] ?? "");
$to_date = trim($_GET["to_date"] ?? "");
$search = trim($_GET["search"] ?? "");


/* =========================
   BUILD CONDITIONS
========================= */

$where = [];
$params = [];
$types = "";


if ($status !== "") {

    $where[] = "c.status = ?";

    $params[] = $status;

    $types .= "s";
}


if ($from_date !== "") {

    $where[] = "c.payment_date >= ?";

    $params[] = $from_date;

    $types .= "s";
}


if ($to_date !== "") {

    $where[] = "c.payment_date <= ?";

    $params[] = $to_date;

    $types .= "s";
}


if ($search !== "") {

    $where[] = "
        (
            u.full_name LIKE ?
            OR u.email LIKE ?
            OR u.phone LIKE ?
        )
    ";

    $search_value = "%" . $search . "%";

    $params[] = $search_value;
    $params[] = $search_value;
    $params[] = $search_value;

    $types .= "sss";
}


$where_sql = "";

if (!empty($where)) {

    $where_sql =
        " WHERE "
        . implode(" AND ", $where);
}


/* =========================
   MAIN REPORT
========================= */

$sql = "
    SELECT
        c.contribution_id,
        c.member_id,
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

    $where_sql

    ORDER BY
        c.payment_date DESC,
        c.contribution_id DESC
";


$stmt = $conn->prepare($sql);


if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}


$stmt->execute();

$result = $stmt->get_result();


/* =========================
   SUMMARY
========================= */

$summary_sql = "
    SELECT

        COUNT(*) AS total_records,

        COALESCE(
            SUM(c.amount),
            0
        ) AS total_amount,

        COALESCE(
            SUM(
                CASE
                    WHEN c.status = 'Pending'
                    THEN c.amount
                    ELSE 0
                END
            ),
            0
        ) AS pending_amount,

        COALESCE(
            SUM(
                CASE
                    WHEN c.status = 'Confirmed'
                    THEN c.amount
                    ELSE 0
                END
            ),
            0
        ) AS confirmed_amount,

        SUM(
            CASE
                WHEN c.status = 'Pending'
                THEN 1
                ELSE 0
            END
        ) AS pending_count,

        SUM(
            CASE
                WHEN c.status = 'Confirmed'
                THEN 1
                ELSE 0
            END
        ) AS confirmed_count

    FROM contributions c

    INNER JOIN members m
        ON c.member_id = m.member_id

    INNER JOIN users u
        ON m.user_id = u.user_id

    $where_sql
";


$summary_stmt =
    $conn->prepare($summary_sql);


if (!empty($params)) {

    $summary_stmt->bind_param(
        $types,
        ...$params
    );
}


$summary_stmt->execute();

$summary =
    $summary_stmt
        ->get_result()
        ->fetch_assoc();


$total_records =
    (int)($summary["total_records"] ?? 0);

$total_amount =
    (float)($summary["total_amount"] ?? 0);

$pending_amount =
    (float)($summary["pending_amount"] ?? 0);

$confirmed_amount =
    (float)($summary["confirmed_amount"] ?? 0);

$pending_count =
    (int)($summary["pending_count"] ?? 0);

$confirmed_count =
    (int)($summary["confirmed_count"] ?? 0);

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Treasurer Contribution Report</title>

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


/* SIDEBAR */

.sidebar {

    position: fixed;

    left: 0;

    top: 0;

    width: 250px;

    height: 100vh;

    background: #14532d;

    color: white;

    padding: 25px 15px;
}

.logo {

    text-align: center;

    margin-bottom: 30px;
}

.logo h2 {

    margin: 0;
}

.logo p {

    font-size: 13px;

    opacity: .8;
}

.menu a {

    display: block;

    color: white;

    text-decoration: none;

    padding: 13px 15px;

    margin-bottom: 7px;

    border-radius: 8px;

    font-weight: bold;
}

.menu a:hover {

    background: #166534;
}

.menu .active {

    background: #16a34a;
}

.logout {

    margin-top: 20px;

    background: #dc2626;
}


/* MAIN */

.main {

    margin-left: 250px;

    padding: 30px;
}

.header {

    background: white;

    padding: 22px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.header h1 {

    margin: 0;

    color: #166534;
}


/* FILTER */

.filters {

    background: white;

    margin-top: 20px;

    padding: 20px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.filters form {

    display: grid;

    grid-template-columns:
        2fr 1fr 1fr 1fr auto auto;

    gap: 10px;

    align-items: end;
}

.field label {

    display: block;

    font-size: 13px;

    font-weight: bold;

    margin-bottom: 6px;

    color: #475569;
}

.field input,
.field select {

    width: 100%;

    padding: 11px;

    border: 1px solid #cbd5e1;

    border-radius: 7px;

    outline: none;
}

.field input:focus,
.field select:focus {

    border-color: #16a34a;
}

.btn {

    border: none;

    padding: 11px 16px;

    border-radius: 7px;

    cursor: pointer;

    font-weight: bold;

    text-decoration: none;

    display: inline-block;

    text-align: center;
}

.search-btn {

    background: #166534;

    color: white;
}

.clear-btn {

    background: #64748b;

    color: white;
}

.print-btn {

    background: #2563eb;

    color: white;

    margin-top: 15px;
}


/* SUMMARY */

.cards {

    display: grid;

    grid-template-columns:
        repeat(4, 1fr);

    gap: 18px;

    margin-top: 20px;
}

.card {

    background: white;

    padding: 20px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.card h3 {

    margin-top: 0;

    color: #475569;

    font-size: 15px;
}

.amount {

    font-size: 23px;

    font-weight: bold;

    margin-top: 10px;
}

.green {

    color: #15803d;
}

.orange {

    color: #d97706;
}

.blue {

    color: #2563eb;
}


/* REPORT */

.report {

    background: white;

    margin-top: 20px;

    padding: 20px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);

    overflow-x: auto;
}

.report-header {

    display: flex;

    justify-content: space-between;

    align-items: center;

    margin-bottom: 15px;
}

.report-header h2 {

    margin: 0;

    color: #166534;
}

table {

    width: 100%;

    border-collapse: collapse;

    min-width: 950px;
}

th,
td {

    padding: 12px;

    border-bottom:
        1px solid #e2e8f0;

    text-align: left;
}

th {

    background: #166534;

    color: white;
}

tr:hover {

    background: #f8fafc;
}

.status {

    display: inline-block;

    padding: 5px 10px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}

.status.pending {

    background: #fef3c7;

    color: #92400e;
}

.status.confirmed {

    background: #dcfce7;

    color: #166534;
}

.no-records {

    text-align: center;

    padding: 30px;

    color: #64748b;
}


/* FOOTER TOTAL */

.grand-total {

    margin-top: 20px;

    padding: 18px;

    background: #dcfce7;

    border-radius: 10px;

    display: flex;

    justify-content: space-between;

    font-weight: bold;

    color: #166534;
}


/* PRINT */

@media print {

    .sidebar,
    .filters,
    .print-btn {

        display: none !important;
    }

    .main {

        margin-left: 0;

        padding: 0;
    }

    body {

        background: white;
    }

    .header,
    .card,
    .report {

        box-shadow: none;

        border: 1px solid #ddd;
    }
}


/* RESPONSIVE */

@media(max-width:1100px) {

    .filters form {

        grid-template-columns:
            repeat(2, 1fr);
    }

    .cards {

        grid-template-columns:
            repeat(2, 1fr);
    }
}

@media(max-width:700px) {

    .sidebar {

        position: relative;

        width: 100%;

        height: auto;
    }

    .main {

        margin-left: 0;
    }

    .filters form {

        grid-template-columns: 1fr;
    }

    .cards {

        grid-template-columns: 1fr;
    }
}

</style>

</head>

<body>


<!-- SIDEBAR -->

<div class="sidebar">

<div class="logo">

<h2>💰 Treasurer</h2>

<p>Funeral Support System</p>

</div>


<div class="menu">

<a href="dashboard.php">
🏠 Dashboard
</a>

<a href="contributions.php">
💰 Contributions
</a>

<a
href="contribution_reports.php"
class="active"
>
📊 Contribution Reports
</a>

<a href="support_payments.php">
💳 Support Payments
</a>

<a href="notifications.php">
🔔 Notifications
</a>

<a href="profile.php">
👤 My Profile
</a>

<a href="change_password.php">
🔐 Change Password
</a>

<a
href="../logout.php"
class="logout"
>
🚪 Logout
</a>

</div>

</div>


<!-- MAIN -->

<div class="main">


<div class="header">

<h1>
📊 Contribution Reports
</h1>

<p>
Treasurer financial contribution report
</p>

</div>


<!-- FILTER -->

<div class="filters">

<form method="GET">


<div class="field">

<label>
Search Member
</label>

<input
type="text"
name="search"
placeholder="Name, email or phone"
value="<?= htmlspecialchars($search); ?>"
>

</div>


<div class="field">

<label>
Status
</label>

<select name="status">

<option value="">
All Status
</option>

<option
value="Pending"
<?= $status === "Pending"
    ? "selected"
    : ""; ?>
>
Pending
</option>

<option
value="Confirmed"
<?= $status === "Confirmed"
    ? "selected"
    : ""; ?>
>
Confirmed
</option>

</select>

</div>


<div class="field">

<label>
From Date
</label>

<input
type="date"
name="from_date"
value="<?= htmlspecialchars($from_date); ?>"
>

</div>


<div class="field">

<label>
To Date
</label>

<input
type="date"
name="to_date"
value="<?= htmlspecialchars($to_date); ?>"
>

</div>


<button
type="submit"
class="btn search-btn"
>
🔎 Search
</button>


<a
href="contribution_reports.php"
class="btn clear-btn"
>
Clear
</a>


</form>

</div>


<!-- SUMMARY -->

<div class="cards">


<div class="card">

<h3>
Total Records
</h3>

<div class="amount blue">

<?= $total_records; ?>

</div>

</div>


<div class="card">

<h3>
Total Amount
</h3>

<div class="amount green">

<?= number_format(
    $total_amount,
    2
); ?>

RWF

</div>

</div>


<div class="card">

<h3>
Pending
</h3>

<div class="amount orange">

<?= number_format(
    $pending_amount,
    2
); ?>

RWF

</div>

<p>
<?= $pending_count; ?> records
</p>

</div>


<div class="card">

<h3>
Confirmed
</h3>

<div class="amount green">

<?= number_format(
    $confirmed_amount,
    2
); ?>

RWF

</div>

<p>
<?= $confirmed_count; ?> records
</p>

</div>


</div>


<!-- REPORT -->

<div class="report">


<div class="report-header">

<h2>
Contribution Records
</h2>

<button
type="button"
class="btn print-btn"
onclick="window.print()"
>
🖨 Print Report
</button>

</div>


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

<?php if (
    $result->num_rows > 0
): ?>


<?php while (
    $row =
    $result->fetch_assoc()
): ?>

<tr>

<td>
#<?= (int)$row["contribution_id"]; ?>
</td>

<td>
<strong>
<?= htmlspecialchars(
    $row["full_name"]
); ?>
</strong>
</td>

<td>
<?= htmlspecialchars(
    $row["email"]
); ?>
</td>

<td>
<?= htmlspecialchars(
    $row["phone"] ?? "N/A"
); ?>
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
    $row["payment_method"]
    ?? "N/A"
); ?>
</td>

<td>
<?= htmlspecialchars(
    $row["payment_date"]
    ?? "N/A"
); ?>
</td>

<td>

<?php if (
    $row["status"] === "Confirmed"
): ?>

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
class="no-records"
>

No contribution records found.

</td>

</tr>

<?php endif; ?>

</tbody>

</table>


<div class="grand-total">

<span>
Grand Total
</span>

<span>

<?= number_format(
    $total_amount,
    2
); ?>

RWF

</span>

</div>


</div>


</div>

</body>

</html>