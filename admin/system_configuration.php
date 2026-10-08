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
    header("Location: ../login.php");
    exit();
}

/* =========================
   SETTINGS
========================= */

$settings = [];

$result = $conn->query(
    "SELECT setting_key, setting_value
     FROM system_settings"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $settings[$row["setting_key"]] = $row["setting_value"];
    }
}

/* =========================
   DEFAULT VALUES
========================= */

$organization_name =
    $settings["organization_name"]
    ?? "Funeral & Mourning Support Management System";

$phone =
    $settings["phone"]
    ?? "";

$email =
    $settings["email"]
    ?? "";

$address =
    $settings["address"]
    ?? "";

$default_contribution =
    $settings["default_contribution"]
    ?? "5000";

$currency =
    $settings["currency"]
    ?? "RWF";

$notifications =
    $settings["notifications"]
    ?? "1";

$message = "";
$message_type = "";

/* =========================
   SAVE SETTINGS
========================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $organization_name =
        trim($_POST["organization_name"] ?? "");

    $phone =
        trim($_POST["phone"] ?? "");

    $email =
        trim($_POST["email"] ?? "");

    $address =
        trim($_POST["address"] ?? "");

    $default_contribution =
        trim($_POST["default_contribution"] ?? "");

    $currency =
        trim($_POST["currency"] ?? "RWF");

    $notifications =
        isset($_POST["notifications"]) ? "1" : "0";


    /* =========================
       VALIDATION
    ========================= */

    if ($organization_name === "") {

        $message = "Organization name is required.";
        $message_type = "error";

    } elseif (
        $email !== "" &&
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {

        $message = "Please enter a valid email address.";
        $message_type = "error";

    } elseif (
        $default_contribution === "" ||
        !is_numeric($default_contribution) ||
        (float)$default_contribution < 0
    ) {

        $message = "Please enter a valid contribution amount.";
        $message_type = "error";

    } else {

        $data = [
            "organization_name" => $organization_name,
            "phone" => $phone,
            "email" => $email,
            "address" => $address,
            "default_contribution" => $default_contribution,
            "currency" => $currency,
            "notifications" => $notifications
        ];

        $success = true;

        foreach ($data as $key => $value) {

            $stmt = $conn->prepare(
                "INSERT INTO system_settings
                 (setting_key, setting_value)
                 VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE
                 setting_value = VALUES(setting_value)"
            );

            if (!$stmt) {
                $success = false;
                break;
            }

            $stmt->bind_param("ss", $key, $value);

            if (!$stmt->execute()) {
                $success = false;
                $stmt->close();
                break;
            }

            $stmt->close();
        }

        if ($success) {

            $message =
                "System configuration saved successfully.";

            $message_type = "success";

        } else {

            $message =
                "Failed to save system configuration.";

            $message_type = "error";
        }
    }
}

?>

<!DOCTYPE html>

<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>System Configuration</title>

<style>

/* =========================
   RESET
========================= */

* {
    box-sizing: border-box;
}

html,
body {
    width: 100%;
    height: 100%;
    margin: 0;
}

body {
    font-family: Arial, Helvetica, sans-serif;
    background: #eef5ff;
    color: #1e293b;
    overflow: hidden;
}

/* =========================
   HEADER
========================= */

.header {
    height: 72px;
    background: linear-gradient(
        135deg,
        #0d47a1,
        #1565c0
    );

    color: white;

    display: flex;
    align-items: center;
    justify-content: space-between;

    padding: 0 32px;

    box-shadow: 0 4px 15px rgba(0,0,0,.12);
}

.header-left {
    display: flex;
    align-items: center;
    gap: 14px;
}

.header-icon {
    width: 42px;
    height: 42px;

    border-radius: 11px;

    background: rgba(255,255,255,.18);

    display: flex;
    align-items: center;
    justify-content: center;

    font-size: 21px;
}

.header h1 {
    margin: 0;
    font-size: 22px;
    font-weight: 700;
}

.header small {
    display: block;
    margin-top: 3px;
    font-size: 12px;
    opacity: .85;
}

.back {
    text-decoration: none;
    color: #0d47a1;

    background: white;

    padding: 10px 17px;

    border-radius: 8px;

    font-size: 14px;
    font-weight: 700;

    transition: .2s;
}

.back:hover {
    background: #e3f2fd;
    transform: translateY(-1px);
}

/* =========================
   MAIN
========================= */

.main {
    height: calc(100vh - 72px);

    padding: 20px 28px;

    display: flex;
    justify-content: center;
    align-items: center;
}

/* =========================
   CONFIGURATION CARD
========================= */

.card {
    width: 100%;
    max-width: 1180px;

    height: calc(100vh - 112px);

    max-height: 650px;

    background: white;

    border-radius: 18px;

    box-shadow:
        0 10px 35px rgba(15, 23, 42, .10);

    border: 1px solid #dbeafe;

    display: flex;
    flex-direction: column;

    overflow: hidden;
}

/* =========================
   CARD TOP
========================= */

.card-top {
    padding: 17px 24px;

    border-bottom: 1px solid #e2e8f0;

    display: flex;
    justify-content: space-between;
    align-items: center;
}

.card-title h2 {
    margin: 0;

    color: #0d47a1;

    font-size: 19px;
}

.card-title p {
    margin: 4px 0 0;

    color: #64748b;

    font-size: 12px;
}

.admin-label {
    background: #e3f2fd;
    color: #1565c0;

    padding: 7px 12px;

    border-radius: 20px;

    font-size: 12px;
    font-weight: 700;
}

/* =========================
   MESSAGE
========================= */

.message-area {
    padding: 10px 24px 0;
}

.message {
    padding: 9px 13px;

    border-radius: 8px;

    font-size: 13px;
    font-weight: 600;
}

.success {
    background: #dcfce7;
    color: #166534;

    border: 1px solid #86efac;
}

.error {
    background: #fee2e2;
    color: #991b1b;

    border: 1px solid #fecaca;
}

/* =========================
   FORM
========================= */

form {
    flex: 1;

    display: flex;
    flex-direction: column;

    min-height: 0;
}

/* =========================
   FORM CONTENT
========================= */

.form-content {
    flex: 1;

    padding: 17px 24px;

    display: grid;

    grid-template-columns: 1.15fr .85fr;

    gap: 22px;

    min-height: 0;
}

/* =========================
   SECTIONS
========================= */

.section {
    border: 1px solid #dbeafe;

    border-radius: 13px;

    padding: 15px;

    background: #f8fbff;
}

.section h3 {
    margin: 0 0 13px;

    color: #1565c0;

    font-size: 14px;

    display: flex;
    align-items: center;

    gap: 7px;
}

.section h3::before {
    content: "";

    width: 4px;
    height: 16px;

    border-radius: 5px;

    background: #2196f3;
}

/* =========================
   FIELD
========================= */

.form-group {
    margin-bottom: 12px;
}

.form-group:last-child {
    margin-bottom: 0;
}

label {
    display: block;

    margin-bottom: 5px;

    color: #334155;

    font-size: 12px;

    font-weight: 700;
}

input,
textarea,
select {
    width: 100%;

    border: 1px solid #cbd5e1;

    background: white;

    color: #1e293b;

    border-radius: 7px;

    padding: 9px 11px;

    font-size: 13px;

    font-family: inherit;

    transition: .2s;
}

input {
    height: 38px;
}

select {
    height: 38px;
}

textarea {
    height: 65px;

    min-height: 65px;

    resize: none;
}

input:focus,
textarea:focus,
select:focus {
    outline: none;

    border-color: #2196f3;

    box-shadow: 0 0 0 3px rgba(33,150,243,.10);
}

/* =========================
   RIGHT COLUMN
========================= */

.right-column {
    display: flex;
    flex-direction: column;
    gap: 15px;
}

/* =========================
   CONTRIBUTION
========================= */

.contribution-section {
    flex: 1;
}

/* =========================
   NOTIFICATION
========================= */

.notification-box {
    background: white;

    border: 1px solid #dbeafe;

    border-radius: 10px;

    padding: 11px;

    display: flex;

    align-items: center;

    gap: 11px;
}

.notification-box input {
    width: 17px;
    height: 17px;

    accent-color: #1565c0;

    cursor: pointer;
}

.notification-text strong {
    display: block;

    color: #1e293b;

    font-size: 13px;
}

.notification-text span {
    display: block;

    margin-top: 2px;

    color: #64748b;

    font-size: 11px;
}

/* =========================
   SAVE AREA
========================= */

.action-area {
    padding: 13px 24px;

    border-top: 1px solid #e2e8f0;

    background: #f8fafc;

    display: flex;

    justify-content: flex-end;

    gap: 10px;
}

button {
    border: none;

    min-width: 190px;

    height: 40px;

    border-radius: 8px;

    background: linear-gradient(
        135deg,
        #1565c0,
        #1976d2
    );

    color: white;

    font-size: 13px;

    font-weight: 700;

    cursor: pointer;

    box-shadow: 0 4px 10px rgba(21,101,192,.20);

    transition: .2s;
}

button:hover {
    transform: translateY(-1px);

    box-shadow: 0 6px 14px rgba(21,101,192,.28);
}

/* =========================
   RESPONSIVE
========================= */

@media (max-width: 900px) {

    body {
        overflow: auto;
    }

    .header {
        height: auto;
        min-height: 70px;

        padding: 14px 18px;
    }

    .header h1 {
        font-size: 18px;
    }

    .main {
        height: auto;

        padding: 15px;
    }

    .card {
        height: auto;
        max-height: none;
    }

    .form-content {
        grid-template-columns: 1fr;
    }

    .action-area {
        justify-content: stretch;
    }

    button {
        width: 100%;
    }
}

@media (max-height: 700px) and (min-width: 901px) {

    .header {
        height: 62px;
    }

    .main {
        height: calc(100vh - 62px);
        padding: 12px 20px;
    }

    .card {
        height: calc(100vh - 86px);
    }

    .card-top {
        padding: 12px 20px;
    }

    .form-content {
        padding: 12px 20px;
        gap: 15px;
    }

    .section {
        padding: 12px;
    }

    .form-group {
        margin-bottom: 8px;
    }

    textarea {
        height: 52px;
        min-height: 52px;
    }

    .action-area {
        padding: 9px 20px;
    }
}

</style>

</head>

<body>


<!-- =========================
     HEADER
========================= -->

<div class="header">

    <div class="header-left">

        <div class="header-icon">
            ⚙️
        </div>

        <div>

            <h1>
                System Configuration
            </h1>

            <small>
                Manage system information and operational settings
            </small>

        </div>

    </div>


    <a href="dashboard.php" class="back">
        ← Dashboard
    </a>

</div>


<!-- =========================
     MAIN
========================= -->

<div class="main">

    <div class="card">


        <!-- CARD HEADER -->

        <div class="card-top">

            <div class="card-title">

                <h2>
                    System Settings
                </h2>

                <p>
                    Configure the basic information and operational settings
                    of the Funeral & Mourning Support Management System.
                </p>

            </div>

            <div class="admin-label">
                Administrator
            </div>

        </div>


        <!-- MESSAGE -->

        <?php if ($message !== ""): ?>

            <div class="message-area">

                <div class="message <?= htmlspecialchars($message_type); ?>">

                    <?= htmlspecialchars($message); ?>

                </div>

            </div>

        <?php endif; ?>


        <!-- FORM -->

        <form method="POST">


            <div class="form-content">


                <!-- =========================
                     ORGANIZATION INFORMATION
                ========================= -->

                <div class="section">

                    <h3>
                        Organization Information
                    </h3>


                    <div class="form-group">

                        <label>
                            Organization / System Name
                        </label>

                        <input
                            type="text"
                            name="organization_name"
                            value="<?= htmlspecialchars($organization_name); ?>"
                            required
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Phone Number
                        </label>

                        <input
                            type="text"
                            name="phone"
                            value="<?= htmlspecialchars($phone); ?>"
                            placeholder="0780000000"
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Email Address
                        </label>

                        <input
                            type="email"
                            name="email"
                            value="<?= htmlspecialchars($email); ?>"
                            placeholder="info@example.com"
                        >

                    </div>


                    <div class="form-group">

                        <label>
                            Address
                        </label>

                        <textarea
                            name="address"
                            placeholder="Enter organization address"
                        ><?= htmlspecialchars($address); ?></textarea>

                    </div>

                </div>


                <!-- =========================
                     RIGHT COLUMN
                ========================= -->

                <div class="right-column">


                    <!-- CONTRIBUTION -->

                    <div class="section contribution-section">

                        <h3>
                            Contribution Settings
                        </h3>


                        <div class="form-group">

                            <label>
                                Default Contribution Amount
                            </label>

                            <input
                                type="number"
                                name="default_contribution"
                                value="<?= htmlspecialchars($default_contribution); ?>"
                                min="0"
                                step="0.01"
                                required
                            >

                        </div>


                        <div class="form-group">

                            <label>
                                Currency
                            </label>

                            <select name="currency">

                                <option
                                    value="RWF"
                                    <?= $currency === "RWF" ? "selected" : ""; ?>
                                >
                                    RWF - Rwandan Franc
                                </option>

                                <option
                                    value="USD"
                                    <?= $currency === "USD" ? "selected" : ""; ?>
                                >
                                    USD - US Dollar
                                </option>

                                <option
                                    value="EUR"
                                    <?= $currency === "EUR" ? "selected" : ""; ?>
                                >
                                    EUR - Euro
                                </option>

                            </select>

                        </div>

                    </div>


                    <!-- NOTIFICATIONS -->

                    <div class="section">

                        <h3>
                            Notification Settings
                        </h3>


                        <div class="notification-box">

                            <input
                                type="checkbox"
                                name="notifications"
                                id="notifications"
                                <?= $notifications === "1" ? "checked" : ""; ?>
                            >

                            <div class="notification-text">

                                <strong>
                                    Enable system notifications
                                </strong>

                                <span>
                                    Allow the system to display notifications
                                    to users.
                                </span>

                            </div>

                        </div>

                    </div>

                </div>

            </div>


            <!-- SAVE -->

            <div class="action-area">

                <button type="submit">
                    💾 Save Configuration
                </button>

            </div>

        </form>

    </div>

</div>

</body>

</html>