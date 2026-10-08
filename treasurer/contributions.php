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
$role = strtolower(trim($_SESSION["role"] ?? ""));

if ($role !== "treasurer" && $role !== "administrator") {
    header("Location: ../login.php");
    exit();
}


/* =========================
   VARIABLES
========================= */

$message = "";
$error = "";

$search = trim($_GET["search"] ?? "");
$status_filter = trim($_GET["status"] ?? "");


/* =========================
   CONFIRM CONTRIBUTION
========================= */

if (isset($_GET["confirm"])) {

    $contribution_id = (int) $_GET["confirm"];

    if ($contribution_id > 0) {

        $stmt = $conn->prepare("
            SELECT
                c.contribution_id,
                c.amount,
                c.status,
                m.user_id,
                u.full_name
            FROM contributions c
            INNER JOIN members m
                ON c.member_id = m.member_id
            INNER JOIN users u
                ON m.user_id = u.user_id
            WHERE c.contribution_id = ?
        ");

        $stmt->bind_param("i", $contribution_id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $row = $result->fetch_assoc();

            if ($row["status"] === "Pending") {

                $update = $conn->prepare("
                    UPDATE contributions
                    SET status = 'Confirmed'
                    WHERE contribution_id = ?
                ");

                $update->bind_param("i", $contribution_id);

                if ($update->execute()) {

                    /* MEMBER NOTIFICATION */

                    $notification_message =
                        "Your contribution of "
                        . number_format((float)$row["amount"], 2)
                        . " RWF has been confirmed successfully.";

                    $notify = $conn->prepare("
                        INSERT INTO notifications
                        (user_id, message, status)
                        VALUES (?, ?, 'Unread')
                    ");

                    $notify->bind_param(
                        "is",
                        $row["user_id"],
                        $notification_message
                    );

                    $notify->execute();

                    $message =
                        "Contribution confirmed successfully.";

                } else {

                    $error =
                        "Failed to confirm contribution.";
                }

            } else {

                $error =
                    "This contribution is already confirmed.";
            }

        } else {

            $error =
                "Contribution not found.";
        }
    }
}


/* =========================
   DELETE CONTRIBUTION
========================= */

if (isset($_GET["delete"])) {

    $contribution_id = (int) $_GET["delete"];

    if ($contribution_id > 0) {

        $delete = $conn->prepare("
            DELETE FROM contributions
            WHERE contribution_id = ?
        ");

        $delete->bind_param("i", $contribution_id);

        if ($delete->execute()) {

            $message =
                "Contribution deleted successfully.";

        } else {

            $error =
                "Failed to delete contribution.";
        }
    }
}


/* =========================
   SUMMARY
========================= */

$total_contributions = 0;
$total_amount = 0;

$pending_contributions = 0;
$pending_amount = 0;

$confirmed_contributions = 0;
$confirmed_amount = 0;


/* TOTAL */

$result = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(amount), 0) AS amount
    FROM contributions
");

if ($result) {

    $data = $result->fetch_assoc();

    $total_contributions =
        (int)$data["total"];

    $total_amount =
        (float)$data["amount"];
}


/* PENDING */

$result = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(amount), 0) AS amount
    FROM contributions
    WHERE status = 'Pending'
");

if ($result) {

    $data = $result->fetch_assoc();

    $pending_contributions =
        (int)$data["total"];

    $pending_amount =
        (float)$data["amount"];
}


/* CONFIRMED */

$result = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(amount), 0) AS amount
    FROM contributions
    WHERE status = 'Confirmed'
");

if ($result) {

    $data = $result->fetch_assoc();

    $confirmed_contributions =
        (int)$data["total"];

    $confirmed_amount =
        (float)$data["amount"];
}


/* =========================
   CONTRIBUTIONS QUERY
========================= */

$sql = "
    SELECT
        c.contribution_id,
        c.amount,
        c.payment_method,
        c.payment_date,
        c.status,

        m.member_id,

        u.full_name,
        u.email,
        u.phone

    FROM contributions c

    INNER JOIN members m
        ON c.member_id = m.member_id

    INNER JOIN users u
        ON m.user_id = u.user_id

    WHERE 1=1
";


$params = [];
$types = "";


/* SEARCH */

if ($search !== "") {

    $sql .= "
        AND (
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


/* STATUS */

if (
    $status_filter === "Pending"
    ||
    $status_filter === "Confirmed"
) {

    $sql .= "
        AND c.status = ?
    ";

    $params[] = $status_filter;

    $types .= "s";
}


$sql .= "
    ORDER BY c.contribution_id DESC
";


$stmt = $conn->prepare($sql);

if (!$stmt) {

    die(
        "Database query error: "
        . htmlspecialchars($conn->error)
    );
}


if (count($params) > 0) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}


$stmt->execute();

$contributions =
    $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
content="width=device-width, initial-scale=1.0">

<title>Treasurer Contributions</title>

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

    padding: 22px 30px;

    display: flex;

    justify-content: space-between;

    align-items: center;
}

.header h1 {

    margin: 0;

    font-size: 25px;
}

.header p {

    margin: 5px 0 0;

    opacity: .85;
}

.back {

    background: white;

    color: #166534;

    padding: 10px 16px;

    text-decoration: none;

    border-radius: 7px;

    font-weight: bold;
}


/* CONTAINER */

.container {

    max-width: 1250px;

    margin: auto;

    padding: 30px 20px;
}


/* WELCOME */

.welcome h2 {

    margin-bottom: 5px;

    color: #166534;
}

.welcome p {

    color: #64748b;
}


/* ALERTS */

.success {

    background: #dcfce7;

    color: #166534;

    padding: 14px;

    margin: 20px 0;

    border-radius: 8px;
}

.error {

    background: #fee2e2;

    color: #991b1b;

    padding: 14px;

    margin: 20px 0;

    border-radius: 8px;
}


/* SUMMARY */

.summary {

    display: grid;

    grid-template-columns:
        repeat(3, 1fr);

    gap: 20px;

    margin: 25px 0;
}

.card {

    background: white;

    padding: 22px;

    border-radius: 12px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.card-title {

    color: #64748b;

    font-size: 14px;
}

.card-number {

    margin-top: 8px;

    color: #166534;

    font-size: 24px;

    font-weight: bold;
}


/* FILTER */

.filter-box {

    background: white;

    padding: 20px;

    border-radius: 12px;

    margin-bottom: 25px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.filter-form {

    display: flex;

    gap: 10px;

    flex-wrap: wrap;
}

.filter-form input,
.filter-form select {

    padding: 12px;

    border:
        1px solid #cbd5e1;

    border-radius: 7px;

    min-width: 220px;

    font-size: 14px;
}

.filter-btn {

    background: #166534;

    color: white;

    border: none;

    padding: 12px 20px;

    border-radius: 7px;

    cursor: pointer;

    font-weight: bold;
}

.clear-btn {

    background: #64748b;

    color: white;

    text-decoration: none;

    padding: 12px 20px;

    border-radius: 7px;

    font-weight: bold;
}


/* TABLE */

.table-box {

    background: white;

    padding: 20px;

    border-radius: 12px;

    overflow-x: auto;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

table {

    width: 100%;

    border-collapse: collapse;

    min-width: 1000px;
}

th {

    background: #166534;

    color: white;

    padding: 13px;

    text-align: left;
}

td {

    padding: 12px;

    border-bottom:
        1px solid #e5e7eb;
}

tr:hover {

    background: #f8fafc;
}


/* STATUS */

.status {

    padding: 6px 10px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}

.confirmed {

    background: #dcfce7;

    color: #166534;
}

.pending {

    background: #fef3c7;

    color: #92400e;
}


/* BUTTONS */

.btn {

    display: inline-block;

    padding: 7px 10px;

    margin: 2px;

    border-radius: 6px;

    text-decoration: none;

    font-size: 12px;

    font-weight: bold;
}

.confirm {

    background: #16a34a;

    color: white;
}

.delete {

    background: #dc2626;

    color: white;
}

.disabled {

    background: #e5e7eb;

    color: #64748b;
}

.empty {

    text-align: center;

    padding: 35px;

    color: #64748b;
}


/* MOBILE */

@media(max-width:800px) {

    .summary {

        grid-template-columns: 1fr;
    }

    .header {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }
}

</style>

</head>

<body>


<div class="header">

<div>

<h1>
💰 Contributions
</h1>

<p>
Treasurer Contribution Management
</p>

</div>

<a
href="dashboard.php"
class="back"
>
← Dashboard
</a>

</div>


<div class="container">


<div class="welcome">

<h2>

Welcome,
<?= htmlspecialchars(
    $_SESSION["full_name"] ?? "Treasurer"
); ?>

</h2>

<p>
Manage member contributions, confirm payments and monitor financial contribution records.
</p>

</div>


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


<!-- SUMMARY -->

<div class="summary">


<div class="card">

<div class="card-title">
Total Contributions
</div>

<div class="card-number">

<?= $total_contributions; ?>

<br>

<?= number_format(
    $total_amount,
    2
); ?>

RWF

</div>

</div>


<div class="card">

<div class="card-title">
Pending Contributions
</div>

<div class="card-number">

<?= $pending_contributions; ?>

<br>

<?= number_format(
    $pending_amount,
    2
); ?>

RWF

</div>

</div>


<div class="card">

<div class="card-title">
Confirmed Contributions
</div>

<div class="card-number">

<?= $confirmed_contributions; ?>

<br>

<?= number_format(
    $confirmed_amount,
    2
); ?>

RWF

</div>

</div>


</div>


<!-- SEARCH -->

<div class="filter-box">

<form
method="GET"
action="contributions.php"
class="filter-form"
>

<input
type="text"
name="search"
value="<?= htmlspecialchars($search); ?>"
placeholder="Search member, email or phone..."
autocomplete="off"
>


<select name="status">

<option value="">
All Status
</option>

<option
value="Pending"
<?= $status_filter === "Pending"
    ? "selected"
    : ""; ?>
>
Pending
</option>

<option
value="Confirmed"
<?= $status_filter === "Confirmed"
    ? "selected"
    : ""; ?>
>
Confirmed
</option>

</select>


<button
type="submit"
class="filter-btn"
>
🔎 Search
</button>


<a
href="contributions.php"
class="clear-btn"
>
Clear
</a>

</form>

</div>


<!-- TABLE -->

<div class="table-box">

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

<th>Action</th>

</tr>

</thead>


<tbody>


<?php if (
    $contributions
    &&
    $contributions->num_rows > 0
): ?>


<?php while (
    $row =
    $contributions->fetch_assoc()
): ?>


<tr>

<td>

#<?= (int)
    $row["contribution_id"]; ?>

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


<td>


<?php if (
    $row["status"] === "Pending"
): ?>

<a
href="contributions.php?confirm=<?= (int)$row["contribution_id"]; ?>"
class="btn confirm"
onclick="return confirm('Confirm this contribution?');"
>

✓ Confirm

</a>

<?php else: ?>

<span class="btn disabled">

✓ Confirmed

</span>

<?php endif; ?>


<a
href="contributions.php?delete=<?= (int)$row["contribution_id"]; ?>"
class="btn delete"
onclick="return confirm('Delete this contribution?');"
>

🗑 Delete

</a>


</td>

</tr>


<?php endwhile; ?>


<?php else: ?>

<tr>

<td
colspan="9"
class="empty"
>

No contributions found.

</td>

</tr>

<?php endif; ?>


</tbody>

</table>

</div>


</div>

</body>

</html>