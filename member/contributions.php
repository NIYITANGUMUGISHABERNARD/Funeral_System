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
   ADD CONTRIBUTION
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $amount = trim($_POST["amount"] ?? "");
    $payment_method = trim($_POST["payment_method"] ?? "");
    $payment_date = trim($_POST["payment_date"] ?? "");

    if ($amount === "" || $payment_method === "" || $payment_date === "") {

        $message = "Please fill in all contribution information.";
        $message_type = "error";

    } elseif (!is_numeric($amount) || (float)$amount <= 0) {

        $message = "Please enter a valid contribution amount.";
        $message_type = "error";

    } else {

        $amount = (float) $amount;

        $stmt = $conn->prepare(
            "INSERT INTO contributions
             (member_id, amount, payment_method, payment_date, status)
             VALUES (?, ?, ?, ?, 'Pending')"
        );

        $stmt->bind_param(
            "idss",
            $member_id,
            $amount,
            $payment_method,
            $payment_date
        );

        if ($stmt->execute()) {

            $message = "Contribution submitted successfully. It is waiting for confirmation.";
            $message_type = "success";

        } else {

            $message = "Unable to submit contribution.";
            $message_type = "error";
        }

        $stmt->close();
    }
}

/* =========================
   GET CONTRIBUTION HISTORY
========================= */

$stmt = $conn->prepare(
    "SELECT
        contribution_id,
        amount,
        payment_method,
        payment_date,
        status
     FROM contributions
     WHERE member_id = ?
     ORDER BY payment_date DESC, contribution_id DESC"
);

$stmt->bind_param("i", $member_id);
$stmt->execute();

$contributions = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>My Contributions</title>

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

    display: flex;

    justify-content: space-between;

    align-items: center;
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

/* CARD */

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

/* FORM */

.form-group {

    margin-bottom: 17px;
}

.form-group label {

    display: block;

    font-weight: bold;

    margin-bottom: 7px;
}

.form-group input,
.form-group select {

    width: 100%;

    padding: 11px;

    border: 1px solid #cbd5e1;

    border-radius: 7px;

    font-size: 15px;
}

.form-group input:focus,
.form-group select:focus {

    outline: none;

    border-color: #16a34a;
}

/* BUTTON */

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

/* MESSAGE */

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

.status-pending {

    background: #fef3c7;

    color: #92400e;
}

.status-confirmed {

    background: #dcfce7;

    color: #166534;
}

/* MOBILE */

@media (max-width: 700px) {

    .header {

        flex-direction: column;

        align-items: flex-start;

        gap: 5px;
    }

    .container {

        padding: 20px 15px;
    }

}

</style>

</head>

<body>

<div class="header">

<div>

<h1>💰 My Contributions</h1>

<p>
Manage your membership contributions
</p>

</div>

</div>


<div class="container">


<?php if ($message !== ""): ?>

<div class="message <?= $message_type; ?>">

<?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<!-- =========================
     MAKE CONTRIBUTION
========================= -->

<div class="card">

<h2>
💰 Make a Contribution
</h2>

<form method="POST">


<div class="form-group">

<label for="amount">
Amount
</label>

<input
type="number"
id="amount"
name="amount"
step="0.01"
min="1"
placeholder="Enter contribution amount"
required
>

</div>


<div class="form-group">

<label for="payment_method">
Payment Method
</label>

<select
id="payment_method"
name="payment_method"
required
>

<option value="">
-- Select Payment Method --
</option>

<option value="Cash">
Cash
</option>

<option value="Mobile Money">
Mobile Money
</option>

<option value="Bank Transfer">
Bank Transfer
</option>

</select>

</div>


<div class="form-group">

<label for="payment_date">
Payment Date
</label>

<input
type="date"
id="payment_date"
name="payment_date"
value="<?= date('Y-m-d'); ?>"
required
>

</div>


<button
type="submit"
class="btn btn-submit"
>

💾 Submit Contribution

</button>

</form>

</div>


<!-- =========================
     PAYMENT HISTORY
========================= -->

<div class="card">

<h2>
📋 Payment History
</h2>

<div class="table-container">

<table>

<thead>

<tr>

<th>#</th>

<th>Amount</th>

<th>Payment Method</th>

<th>Payment Date</th>

<th>Status</th>

</tr>

</thead>

<tbody>

<?php if ($contributions->num_rows > 0): ?>

<?php while ($row = $contributions->fetch_assoc()): ?>

<tr>

<td>
<?= (int)$row["contribution_id"]; ?>
</td>

<td>
<?= number_format((float)$row["amount"], 2); ?> RWF
</td>

<td>
<?= htmlspecialchars($row["payment_method"]); ?>
</td>

<td>
<?= htmlspecialchars($row["payment_date"]); ?>
</td>

<td>

<?php if ($row["status"] === "Confirmed"): ?>

<span class="status status-confirmed">
Confirmed
</span>

<?php else: ?>

<span class="status status-pending">
Pending
</span>

<?php endif; ?>

</td>

</tr>

<?php endwhile; ?>

<?php else: ?>

<tr>

<td colspan="5" style="text-align:center;">

No contributions found.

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