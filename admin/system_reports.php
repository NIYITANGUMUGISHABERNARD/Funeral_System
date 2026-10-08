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

if (!isset($_SESSION["role"]) || $_SESSION["role"] !== "Administrator") {
    die("Access denied. Administrator only.");
}


/* =========================
   HELPER FUNCTION
========================= */
function getCount($conn, $sql)
{
    $result = $conn->query($sql);

    if ($result && $row = $result->fetch_assoc()) {
        return $row["total"];
    }

    return 0;
}


/* =========================
   USER STATISTICS
========================= */
$total_users = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM users"
);

$total_members = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'Member'"
);

$total_treasurers = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'Treasurer'"
);

$total_family_reps = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'Beneficiary Family Representative'"
);

$active_users = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE status = 'Active'"
);

$inactive_users = getCount(
    $conn,
    "SELECT COUNT(*) AS total
     FROM users
     WHERE status = 'Inactive'"
);


/* =========================
   FINANCIAL STATISTICS
========================= */

$result = $conn->query(
    "SELECT COALESCE(SUM(amount), 0) AS total
     FROM contributions
     WHERE status = 'Confirmed'"
);

if ($result && $row = $result->fetch_assoc()) {
    $confirmed_contributions = $row["total"];
} else {
    $confirmed_contributions = 0;
}


$total_contribution_records = getCount(
    $conn,
    "SELECT COUNT(*) AS total FROM contributions"
);


/* =========================
   FUNERAL REQUESTS
========================= */

$funeral_requests = 0;

$table_check = $conn->query(
    "SHOW TABLES LIKE 'funeral_requests'"
);

if ($table_check && $table_check->num_rows > 0) {

    $funeral_requests = getCount(
        $conn,
        "SELECT COUNT(*) AS total FROM funeral_requests"
    );
}


/* =========================
   SUPPORT PAYMENTS
========================= */

$support_payments = 0;

$table_check = $conn->query(
    "SHOW TABLES LIKE 'support_payments'"
);

if ($table_check && $table_check->num_rows > 0) {

    $support_payments = getCount(
        $conn,
        "SELECT COUNT(*) AS total FROM support_payments"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>System Report - Funeral Support System</title>


    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }


        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #eaf2ff;
            color: #17324d;
            min-height: 100vh;
        }


        /* =========================
           TOP BAR
        ========================= */

        .topbar {
            width: 100%;
            background: #0d47a1;
            color: white;
            padding: 16px 35px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }


        .brand {
            display: flex;
            align-items: center;
            gap: 14px;
        }


        .brand-logo {
            width: 48px;
            height: 48px;

            background: #dbeafe;
            color: #0d47a1;

            border-radius: 10px;

            display: flex;
            justify-content: center;
            align-items: center;

            font-size: 24px;
            font-weight: bold;
        }


        .brand-text h2 {
            font-size: 21px;
            margin-bottom: 3px;
        }


        .brand-text span {
            font-size: 13px;
            color: #dbeafe;
        }


        .admin-badge {
            background: #dbeafe;
            color: #0d47a1;

            padding: 9px 17px;
            border-radius: 20px;

            font-size: 14px;
            font-weight: bold;
        }


        /* =========================
           MAIN CONTAINER
        ========================= */

        .container {
            width: 94%;
            max-width: 1400px;

            margin: 30px auto 50px;
        }


        /* =========================
           REPORT HEADER
        ========================= */

        .report-header {
            background: #dbeafe;

            border: 2px solid #90caf9;

            border-radius: 16px;

            padding: 28px 30px;

            margin-bottom: 25px;

            display: flex;
            justify-content: space-between;
            align-items: center;

            gap: 20px;

            box-shadow: 0 5px 18px rgba(13,71,161,0.10);
        }


        .report-title {
            color: #0d47a1;
            font-size: 34px;
            font-weight: 800;

            margin-bottom: 8px;
        }


        .report-subtitle {
            color: #4f6f8f;
            font-size: 16px;
            line-height: 1.6;
        }


        .header-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }


        .btn {
            text-decoration: none;

            border: none;

            padding: 13px 20px;

            border-radius: 8px;

            font-size: 15px;
            font-weight: bold;

            cursor: pointer;

            transition: 0.25s ease;

            display: inline-block;
        }


        .btn-dashboard {
            background: #0d47a1;
            color: white;
        }


        .btn-dashboard:hover {
            background: #08306b;
            transform: translateY(-2px);
        }


        .btn-print {
            background: #1565c0;
            color: white;
        }


        .btn-print:hover {
            background: #0d47a1;
            transform: translateY(-2px);
        }


        /* =========================
           SECTION
        ========================= */

        .section {
            background: #dbeafe;

            border: 2px solid #90caf9;

            border-radius: 16px;

            padding: 25px;

            margin-bottom: 25px;

            box-shadow: 0 5px 18px rgba(13,71,161,0.08);
        }


        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;

            gap: 15px;

            padding-bottom: 16px;

            margin-bottom: 20px;

            border-bottom: 2px solid #bbdefb;
        }


        .section-title {
            color: #1565c0;

            font-size: 24px;
            font-weight: 800;
        }


        .section-description {
            color: #4f6f8f;

            font-size: 15px;
            line-height: 1.5;
        }


        /* =========================
           STAT GRID
        ========================= */

        .stat-grid {
            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 18px;
        }


        /* =========================
           STAT CARD
        ========================= */

        .stat-card {
            background: #edf5ff;

            border: 1px solid #90caf9;

            border-radius: 12px;

            padding: 22px;

            min-height: 150px;

            transition: 0.25s ease;

            box-shadow: 0 3px 10px rgba(13,71,161,0.05);
        }


        .stat-card:hover {
            border-color: #42a5f5;

            box-shadow:
                0 9px 22px rgba(13,71,161,0.15);

            transform: translateY(-3px);
        }


        .stat-label {
            color: #315a7d;

            font-size: 16px;

            font-weight: 700;

            margin-bottom: 12px;
        }


        .stat-value {
            color: #0d47a1;

            font-size: 34px;

            font-weight: 800;

            line-height: 1.2;

            margin-bottom: 8px;
        }


        .stat-note {
            color: #5d7891;

            font-size: 14px;
        }


        /* =========================
           CARD ACCENTS
        ========================= */

        .card-orange {
            border-left: 5px solid #2196f3;
        }


        .card-dark-orange {
            border-left: 5px solid #0d47a1;
        }


        .card-light-orange {
            border-left: 5px solid #42a5f5;
        }


        .card-deep-orange {
            border-left: 5px solid #1565c0;
        }


        .card-red {
            border-left: 5px solid #bb2d3b;
        }


        .card-amber {
            border-left: 5px solid #1976d2;
        }


        /* =========================
           FINANCIAL GRID
        ========================= */

        .financial-grid {
            display: grid;

            grid-template-columns:
                repeat(2, 1fr);

            gap: 20px;
        }


        .financial-card {
            background: #edf5ff;

            border: 1px solid #90caf9;

            border-radius: 14px;

            padding: 28px;

            min-height: 180px;

            box-shadow: 0 3px 10px rgba(13,71,161,0.05);
        }


        .financial-title {
            color: #315a7d;

            font-size: 17px;

            font-weight: 700;

            margin-bottom: 14px;
        }


        .financial-value {
            color: #0d47a1;

            font-size: 35px;

            font-weight: 800;

            margin-bottom: 8px;
        }


        .financial-note {
            color: #5d7891;

            font-size: 14px;
        }


        /* =========================
           SPECIAL VALUES
        ========================= */

        .success-value {
            color: #198754;
        }


        .warning-value {
            color: #1565c0;
        }


        /* =========================
           FOOTER
        ========================= */

        .report-footer {
            text-align: center;

            color: #5d7891;

            font-size: 14px;

            padding: 20px 10px;
        }


        .report-footer strong {
            color: #0d47a1;
        }


        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 1000px) {

            .stat-grid {
                grid-template-columns:
                    repeat(2, 1fr);
            }

            .report-header {
                flex-direction: column;
                align-items: flex-start;
            }

        }


        @media (max-width: 700px) {

            .topbar {
                padding: 14px 18px;
            }


            .brand-text h2 {
                font-size: 17px;
            }


            .brand-text span {
                font-size: 11px;
            }


            .admin-badge {
                font-size: 12px;
                padding: 7px 12px;
            }


            .container {
                width: 94%;
                margin-top: 20px;
            }


            .report-header {
                padding: 22px;
            }


            .report-title {
                font-size: 28px;
            }


            .report-subtitle {
                font-size: 14px;
            }


            .section {
                padding: 20px;
            }


            .section-title {
                font-size: 21px;
            }


            .stat-grid {
                grid-template-columns: 1fr;
            }


            .financial-grid {
                grid-template-columns: 1fr;
            }


            .header-buttons {
                width: 100%;
            }


            .btn {
                width: 100%;
                text-align: center;
            }

        }


        @media (max-width: 450px) {

            .topbar {
                flex-direction: column;
                gap: 12px;
                align-items: flex-start;
            }


            .brand-logo {
                width: 42px;
                height: 42px;
                font-size: 20px;
            }


            .report-title {
                font-size: 25px;
            }


            .section-title {
                font-size: 19px;
            }


            .stat-value {
                font-size: 30px;
            }


            .financial-value {
                font-size: 30px;
            }

        }


        /* =========================
           PRINT
        ========================= */

        @media print {

            body {
                background: white;
            }


            .topbar {
                background: #0d47a1 !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }


            .header-buttons {
                display: none;
            }


            .container {
                width: 100%;
                margin: 0;
            }


            .report-header,
            .section,
            .stat-card,
            .financial-card {
                box-shadow: none;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }


            .report-header,
            .section {
                page-break-inside: avoid;
            }


            .stat-card,
            .financial-card {
                page-break-inside: avoid;
            }


            .report-footer {
                margin-top: 20px;
            }

        }

    </style>

</head>


<body>


    <!-- =========================
         TOP BAR
    ========================= -->

    <div class="topbar">

        <div class="brand">

            <div class="brand-logo">
                F
            </div>

            <div class="brand-text">

                <h2>
                    Funeral Support System
                </h2>

                <span>
                    Management & Administration
                </span>

            </div>

        </div>


        <div class="admin-badge">
            Administrator
        </div>

    </div>



    <!-- =========================
         MAIN CONTENT
    ========================= -->

    <div class="container">


        <!-- REPORT HEADER -->

        <div class="report-header">

            <div>

                <div class="report-title">
                    System Report
                </div>

                <div class="report-subtitle">
                    Overall system performance and activity summary
                </div>

            </div>


            <div class="header-buttons">

                <a
                    href="dashboard.php"
                    class="btn btn-dashboard"
                >
                    Dashboard
                </a>


                <button
                    type="button"
                    class="btn btn-print"
                    onclick="window.print()"
                >
                    Print Report
                </button>

            </div>

        </div>



        <!-- =========================
             USER STATISTICS
        ========================= -->

        <div class="section">

            <div class="section-header">

                <div>

                    <div class="section-title">
                        User Statistics
                    </div>

                    <div class="section-description">
                        Summary of registered users and their account status.
                    </div>

                </div>

            </div>


            <div class="stat-grid">


                <!-- TOTAL USERS -->

                <div class="stat-card card-dark-orange">

                    <div class="stat-label">
                        Total Users
                    </div>

                    <div class="stat-value">
                        <?= number_format($total_users) ?>
                    </div>

                    <div class="stat-note">
                        All registered system users
                    </div>

                </div>



                <!-- MEMBERS -->

                <div class="stat-card card-orange">

                    <div class="stat-label">
                        Members
                    </div>

                    <div class="stat-value">
                        <?= number_format($total_members) ?>
                    </div>

                    <div class="stat-note">
                        Registered members
                    </div>

                </div>



                <!-- TREASURERS -->

                <div class="stat-card card-light-orange">

                    <div class="stat-label">
                        Treasurers
                    </div>

                    <div class="stat-value">
                        <?= number_format($total_treasurers) ?>
                    </div>

                    <div class="stat-note">
                        Financial management users
                    </div>

                </div>



                <!-- FAMILY REPRESENTATIVES -->

                <div class="stat-card card-deep-orange">

                    <div class="stat-label">
                        Family Representatives
                    </div>

                    <div class="stat-value">
                        <?= number_format($total_family_reps) ?>
                    </div>

                    <div class="stat-note">
                        Beneficiary family representatives
                    </div>

                </div>



                <!-- ACTIVE USERS -->

                <div class="stat-card card-amber">

                    <div class="stat-label">
                        Active Users
                    </div>

                    <div class="stat-value success-value">
                        <?= number_format($active_users) ?>
                    </div>

                    <div class="stat-note">
                        Currently active accounts
                    </div>

                </div>



                <!-- INACTIVE USERS -->

                <div class="stat-card card-red">

                    <div class="stat-label">
                        Inactive Users
                    </div>

                    <div class="stat-value"
                         style="color:#bb2d3b;">

                        <?= number_format($inactive_users) ?>

                    </div>

                    <div class="stat-note">
                        Currently inactive accounts
                    </div>

                </div>


            </div>

        </div>



        <!-- =========================
             FINANCIAL STATISTICS
        ========================= -->

        <div class="section">

            <div class="section-header">

                <div>

                    <div class="section-title">
                        Financial Statistics
                    </div>

                    <div class="section-description">
                        Overview of contributions recorded in the system.
                    </div>

                </div>

            </div>


            <div class="financial-grid">


                <!-- CONFIRMED CONTRIBUTIONS -->

                <div class="financial-card">

                    <div class="financial-title">
                        Confirmed Contributions
                    </div>

                    <div class="financial-value success-value">

                        <?= number_format(
                            $confirmed_contributions,
                            2
                        ) ?>

                    </div>

                    <div class="financial-note">
                        Total confirmed contribution amount
                    </div>

                </div>



                <!-- CONTRIBUTION RECORDS -->

                <div class="financial-card">

                    <div class="financial-title">
                        Contribution Records
                    </div>

                    <div class="financial-value">

                        <?= number_format(
                            $total_contribution_records
                        ) ?>

                    </div>

                    <div class="financial-note">
                        Total contribution transactions
                    </div>

                </div>


            </div>

        </div>



        <!-- =========================
             FUNERAL & SUPPORT
        ========================= -->

        <div class="section">

            <div class="section-header">

                <div>

                    <div class="section-title">
                        Funeral & Support Statistics
                    </div>

                    <div class="section-description">
                        Summary of funeral requests and support payments.
                    </div>

                </div>

            </div>


            <div class="financial-grid">


                <!-- FUNERAL REQUESTS -->

                <div class="financial-card">

                    <div class="financial-title">
                        Funeral Requests
                    </div>

                    <div class="financial-value warning-value">

                        <?= number_format(
                            $funeral_requests
                        ) ?>

                    </div>

                    <div class="financial-note">
                        Total funeral requests recorded
                    </div>

                </div>



                <!-- SUPPORT PAYMENTS -->

                <div class="financial-card">

                    <div class="financial-title">
                        Support Payments
                    </div>

                    <div class="financial-value success-value">

                        <?= number_format(
                            $support_payments
                        ) ?>

                    </div>

                    <div class="financial-note">
                        Total support payment records
                    </div>

                </div>


            </div>

        </div>



        <!-- =========================
             FOOTER
        ========================= -->

        <div class="report-footer">

            <strong>
                Funeral Support System
            </strong>

            &nbsp; | &nbsp;

            Administrator System Report

        </div>


    </div>


</body>

</html>
