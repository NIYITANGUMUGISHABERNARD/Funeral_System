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

$treasurer_id = (int)$_SESSION["user_id"];

$message = "";
$error = "";


/* =========================
   PROCESS SUPPORT PAYMENT
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST"
    && isset($_POST["make_payment"])) {

    $request_id = (int)($_POST["request_id"] ?? 0);
    $amount = (float)($_POST["amount"] ?? 0);

    if ($request_id <= 0 || $amount <= 0) {

        $error = "Please enter a valid payment amount.";

    } else {

        /* Check if request is approved */

        $check = $conn->prepare("
            SELECT
                fr.request_id,
                fr.member_id,
                fr.deceased_name,
                u.user_id
            FROM funeral_requests fr

            INNER JOIN members m
                ON fr.member_id = m.member_id

            INNER JOIN users u
                ON m.user_id = u.user_id

            WHERE fr.request_id = ?
            AND fr.status = 'Approved'
        ");

        $check->bind_param("i", $request_id);
        $check->execute();

        $result = $check->get_result();

        if ($result->num_rows === 0) {

            $error =
                "This funeral request is not approved or does not exist.";

        } else {

            $request = $result->fetch_assoc();

            $member_user_id =
                (int)$request["user_id"];

            $deceased_name =
                $request["deceased_name"];


            /* Check whether payment already exists */

            $paid = $conn->prepare("
                SELECT payment_id
                FROM support_payments
                WHERE request_id = ?
            ");

            $paid->bind_param("i", $request_id);
            $paid->execute();

            $paid_result = $paid->get_result();


            if ($paid_result->num_rows > 0) {

                $error =
                    "Payment has already been made for this request.";

            } else {

                /* Insert payment */

                $insert = $conn->prepare("
                    INSERT INTO support_payments
                    (
                        request_id,
                        amount,
                        payment_date,
                        approved_by
                    )
                    VALUES
                    (?, ?, CURDATE(), ?)
                ");

                $insert->bind_param(
                    "idi",
                    $request_id,
                    $amount,
                    $treasurer_id
                );


                if ($insert->execute()) {

                    /* =========================
                       CREATE MEMBER NOTIFICATION
                    ========================= */

                    $notification_message =
                        "Support payment of "
                        . number_format($amount, 2)
                        . " RWF has been processed for the funeral request of "
                        . $deceased_name
                        . ".";


                    $notification = $conn->prepare("
                        INSERT INTO notifications
                        (
                            user_id,
                            message,
                            status
                        )
                        VALUES (?, ?, 'Unread')
                    ");

                    $notification->bind_param(
                        "is",
                        $member_user_id,
                        $notification_message
                    );

                    $notification->execute();


                    $message =
                        "Support payment successfully recorded and member notified.";

                } else {

                    $error =
                        "Failed to record support payment.";
                }
            }
        }
    }
}


/* =========================
   TOTAL PAYMENTS
========================= */

$total_payments = 0;
$total_amount = 0;

$summary = $conn->query("
    SELECT
        COUNT(*) AS total_payments,
        COALESCE(SUM(amount), 0) AS total_amount
    FROM support_payments
");

if ($summary) {

    $data = $summary->fetch_assoc();

    $total_payments =
        (int)$data["total_payments"];

    $total_amount =
        (float)$data["total_amount"];
}


/* =========================
   APPROVED REQUESTS
========================= */

$requests = $conn->query("
    SELECT
        fr.request_id,
        fr.deceased_name,
        fr.relationship,
        fr.death_date,
        fr.funeral_location,
        fr.status,

        u.full_name,
        u.email,
        u.phone

    FROM funeral_requests fr

    INNER JOIN members m
        ON fr.member_id = m.member_id

    INNER JOIN users u
        ON m.user_id = u.user_id

    WHERE fr.status = 'Approved'

    ORDER BY fr.request_id DESC
");


/* =========================
   RECENT PAYMENTS
========================= */

$recent_payments = $conn->query("
    SELECT
        sp.payment_id,
        sp.request_id,
        sp.amount,
        sp.payment_date,
        u.full_name,
        fr.deceased_name

    FROM support_payments sp

    INNER JOIN funeral_requests fr
        ON sp.request_id = fr.request_id

    INNER JOIN members m
        ON fr.member_id = m.member_id

    INNER JOIN users u
        ON m.user_id = u.user_id

    ORDER BY sp.payment_id DESC

    LIMIT 10
");

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Treasurer - Support Payments</title>

<style>

* {
    box-sizing: border-box;
}

body {

    margin: 0;

    font-family:
        Arial,
        Helvetica,
        sans-serif;

    background: #f1f5f9;

    color: #1f2937;
}


/* =========================
   HEADER
========================= */

.header {

    background: #14532d;

    color: white;

    padding: 20px 30px;

    display: flex;

    justify-content: space-between;

    align-items: center;

    box-shadow:
        0 2px 8px rgba(0,0,0,.15);
}

.header h1 {

    margin: 0;

    font-size: 24px;
}

.header p {

    margin: 5px 0 0;

    opacity: .85;

    font-size: 14px;
}

.back {

    background: white;

    color: #166534;

    text-decoration: none;

    padding: 10px 16px;

    border-radius: 7px;

    font-weight: bold;
}

.back:hover {

    background: #dcfce7;
}


/* =========================
   CONTAINER
========================= */

.container {

    max-width: 1250px;

    margin: auto;

    padding: 30px 20px;
}


/* =========================
   ALERTS
========================= */

.success {

    background: #dcfce7;

    color: #166534;

    padding: 14px 18px;

    border-radius: 8px;

    margin-bottom: 20px;

    border-left:
        5px solid #16a34a;
}

.error {

    background: #fee2e2;

    color: #991b1b;

    padding: 14px 18px;

    border-radius: 8px;

    margin-bottom: 20px;

    border-left:
        5px solid #dc2626;
}


/* =========================
   SUMMARY
========================= */

.summary {

    display: grid;

    grid-template-columns:
        repeat(auto-fit, minmax(230px, 1fr));

    gap: 20px;

    margin-bottom: 25px;
}

.summary-card {

    background: white;

    padding: 23px;

    border-radius: 13px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);
}

.summary-icon {

    font-size: 30px;
}

.summary-title {

    margin-top: 8px;

    color: #64748b;

    font-size: 14px;
}

.summary-number {

    margin-top: 7px;

    color: #166534;

    font-size: 26px;

    font-weight: bold;
}


/* =========================
   SECTION
========================= */

.section {

    background: white;

    padding: 25px;

    border-radius: 13px;

    box-shadow:
        0 3px 12px rgba(0,0,0,.08);

    margin-bottom: 25px;

    overflow-x: auto;
}

.section h2 {

    color: #166534;

    margin-top: 0;

    margin-bottom: 20px;
}


/* =========================
   TABLE
========================= */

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

    vertical-align: middle;
}

tr:hover {

    background: #f8fafc;
}


/* =========================
   PAYMENT FORM
========================= */

.payment-form {

    display: flex;

    gap: 7px;

    align-items: center;
}

.amount-input {

    width: 120px;

    padding: 9px;

    border:
        1px solid #cbd5e1;

    border-radius: 6px;

    outline: none;
}

.amount-input:focus {

    border-color: #16a34a;
}

.pay-btn {

    background: #16a34a;

    color: white;

    border: none;

    padding: 9px 14px;

    border-radius: 6px;

    cursor: pointer;

    font-weight: bold;
}

.pay-btn:hover {

    background: #15803d;
}


/* =========================
   PAYMENT STATUS
========================= */

.paid {

    background: #dcfce7;

    color: #166534;

    padding: 7px 12px;

    border-radius: 20px;

    font-size: 12px;

    font-weight: bold;
}


/* =========================
   EMPTY
========================= */

.empty {

    text-align: center;

    padding: 35px;

    color: #64748b;
}


/* =========================
   MOBILE
========================= */

@media (max-width: 700px) {

    .header {

        flex-direction: column;

        align-items: flex-start;

        gap: 15px;
    }

    .container {

        padding:
            20px 12px;
    }

}

</style>

</head>

<body>


<!-- =========================
     HEADER
========================= -->

<div class="header">

<div>

<h1>
💳 Support Payments
</h1>

<p>
Treasurer Payment Management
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


<!-- =========================
     ALERTS
========================= -->

<?php if ($message): ?>

<div class="success">

✓
<?= htmlspecialchars($message); ?>

</div>

<?php endif; ?>


<?php if ($error): ?>

<div class="error">

⚠
<?= htmlspecialchars($error); ?>

</div>

<?php endif; ?>


<!-- =========================
     SUMMARY
========================= -->

<div class="summary">


<div class="summary-card">

<div class="summary-icon">
💳
</div>

<div class="summary-title">
Total Payments
</div>

<div class="summary-number">

<?= $total_payments; ?>

</div>

</div>


<div class="summary-card">

<div class="summary-icon">
💰
</div>

<div class="summary-title">
Total Amount Paid
</div>

<div class="summary-number">

<?= number_format(
    $total_amount,
    2
); ?>

RWF

</div>

</div>


</div>


<!-- =========================
     APPROVED REQUESTS
========================= -->

<div class="section">

<h2>
📋 Approved Funeral Requests
</h2>


<table>

<thead>

<tr>

<th>Request ID</th>

<th>Member</th>

<th>Phone</th>

<th>Deceased</th>

<th>Relationship</th>

<th>Location</th>

<th>Payment</th>

</tr>

</thead>


<tbody>


<?php if ($requests && $requests->num_rows > 0): ?>


<?php while ($row = $requests->fetch_assoc()): ?>


<?php

$request_id =
    (int)$row["request_id"];

?>


<tr>


<td>

<strong>
#<?= $request_id; ?>
</strong>

</td>


<td>

<?= htmlspecialchars(
    $row["full_name"]
); ?>

<br>

<small>

<?= htmlspecialchars(
    $row["email"]
); ?>

</small>

</td>


<td>

<?= htmlspecialchars(
    $row["phone"] ?? "N/A"
); ?>

</td>


<td>

<strong>

<?= htmlspecialchars(
    $row["deceased_name"]
); ?>

</strong>

</td>


<td>

<?= htmlspecialchars(
    $row["relationship"] ?? "N/A"
); ?>

</td>


<td>

<?= htmlspecialchars(
    $row["funeral_location"] ?? "N/A"
); ?>

</td>


<td>


<?php

$already_paid = false;

$check_payment = $conn->prepare("
    SELECT payment_id
    FROM support_payments
    WHERE request_id = ?
");

$check_payment->bind_param(
    "i",
    $request_id
);

$check_payment->execute();

$payment_result =
    $check_payment->get_result();

if ($payment_result->num_rows > 0) {

    $already_paid = true;
}

?>


<?php if ($already_paid): ?>

<span class="paid">
✓ Paid
</span>

<?php else: ?>


<form
method="POST"
class="payment-form"
>

<input
type="hidden"
name="request_id"
value="<?= $request_id; ?>"
>

<input
type="number"
name="amount"
class="amount-input"
placeholder="Amount"
min="1"
step="0.01"
required
>

<button
type="submit"
name="make_payment"
class="pay-btn"
>
Pay
</button>

</form>


<?php endif; ?>


</td>


</tr>


<?php endwhile; ?>


<?php else: ?>


<tr>

<td
colspan="7"
class="empty"
>

No approved funeral requests available.

</td>

</tr>


<?php endif; ?>


</tbody>

</table>

</div>


<!-- =========================
     RECENT PAYMENTS
========================= -->

<div class="section">

<h2>
💰 Recent Support Payments
</h2>


<table>

<thead>

<tr>

<th>Payment ID</th>

<th>Request ID</th>

<th>Member</th>

<th>Deceased</th>

<th>Amount</th>

<th>Payment Date</th>

</tr>

</thead>


<tbody>


<?php if (
    $recent_payments
    && $recent_payments->num_rows > 0
): ?>


<?php while (
    $payment =
    $recent_payments->fetch_assoc()
): ?>


<tr>

<td>

#<?= (int)$payment["payment_id"]; ?>

</td>


<td>

#<?= (int)$payment["request_id"]; ?>

</td>


<td>

<?= htmlspecialchars(
    $payment["full_name"]
); ?>

</td>


<td>

<?= htmlspecialchars(
    $payment["deceased_name"]
); ?>

</td>


<td>

<strong>

<?= number_format(
    (float)$payment["amount"],
    2
); ?>

RWF

</strong>

</td>


<td>

<?= htmlspecialchars(
    $payment["payment_date"]
); ?>

</td>

</tr>


<?php endwhile; ?>


<?php else: ?>


<tr>

<td
colspan="6"
class="empty"
>

No support payments have been recorded yet.

</td>

</tr>


<?php endif; ?>


</tbody>

</table>

</div>


</div>

</body>

</html>