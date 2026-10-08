<?php
session_start();
require_once "../db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

if ($_SESSION["role"] !== "Administrator") {
    header("Location: ../login.php");
    exit();
}

$message = "";
$message_type = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $password = $_POST["password"];
    $role = $_POST["role"];

    $allowed_roles = [
        "Member",
        "Treasurer",
        "Beneficiary Family Representative"
    ];

    if ($full_name === "" || $email === "" || $password === "") {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email address.";
        $message_type = "error";
    } elseif (!in_array($role, $allowed_roles, true)) {
        $message = "Invalid user role.";
        $message_type = "error";
    } else {
        $check = $conn->prepare("SELECT user_id FROM users WHERE email = ?");
        $check->bind_param("s", $email);
        $check->execute();
        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {
            $message = "This email address already exists.";
            $message_type = "error";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $status = "Active";

            $stmt = $conn->prepare(
                "INSERT INTO users
                (full_name, email, phone, password, role, status)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $full_name,
                $email,
                $phone,
                $hashed_password,
                $role,
                $status
            );

            if ($stmt->execute()) {
                $message = "User account created successfully.";
                $message_type = "success";
                $_POST = [];
            } else {
                $message = "Failed to add user: " . $conn->error;
                $message_type = "error";
            }

            $stmt->close();
        }

        $check->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Create User Account | Funeral Support Management System</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

html,
body {
    width: 100%;
    height: 100%;
}

body {
    font-family: "Inter", sans-serif;
    background:
        radial-gradient(circle at 10% 20%, rgba(37, 99, 235, 0.30), transparent 30%),
        radial-gradient(circle at 90% 80%, rgba(6, 182, 212, 0.22), transparent 30%),
        linear-gradient(135deg, #071426 0%, #0b1f3a 48%, #07111f 100%);
    color: #ffffff;
    overflow: hidden;
}

/* MAIN PAGE */

.page {
    width: 100%;
    height: 100vh;
    padding: 22px 34px;
    display: flex;
    flex-direction: column;
}

/* HEADER */

.top-header {
    width: 100%;
    max-width: 1450px;
    margin: 0 auto 18px auto;

    display: flex;
    justify-content: space-between;
    align-items: center;
}

.brand {
    display: flex;
    align-items: center;
    gap: 12px;
}

.brand-logo {
    width: 45px;
    height: 45px;
    border-radius: 12px;

    display: flex;
    justify-content: center;
    align-items: center;

    background: linear-gradient(135deg, #2563eb, #06b6d4);

    font-size: 20px;
    font-weight: 800;

    box-shadow: 0 8px 25px rgba(37, 99, 235, 0.35);
}

.brand-text h1 {
    font-size: 16px;
    font-weight: 700;
    letter-spacing: 0.2px;
}

.brand-text p {
    margin-top: 3px;
    color: #94a3b8;
    font-size: 11px;
}

.admin-badge {
    padding: 9px 14px;
    border-radius: 30px;

    background: rgba(255,255,255,0.07);
    border: 1px solid rgba(255,255,255,0.10);

    color: #cbd5e1;
    font-size: 12px;
    font-weight: 600;
}

/* MAIN CONTENT */

.content {
    flex: 1;

    width: 100%;
    max-width: 1450px;
    margin: 0 auto;

    display: grid;
    grid-template-columns: 1fr 1.25fr 1fr;
    gap: 22px;

    min-height: 0;
}

/* SIDE PANELS */

.side-panel {
    display: flex;
    flex-direction: column;
    justify-content: center;
    gap: 15px;
}

.side-heading {
    margin-bottom: 4px;
}

.side-heading .small-title {
    color: #38bdf8;
    text-transform: uppercase;
    font-size: 10px;
    font-weight: 800;
    letter-spacing: 1.5px;
}

.side-heading h2 {
    margin-top: 7px;
    font-size: 24px;
    line-height: 1.2;
    font-weight: 800;
}

.side-heading p {
    margin-top: 8px;
    max-width: 330px;

    color: #94a3b8;
    font-size: 12px;
    line-height: 1.6;
}

/* INFO CARDS */

.info-card {
    padding: 15px 16px;

    display: flex;
    align-items: center;
    gap: 13px;

    background: rgba(15, 35, 60, 0.75);
    border: 1px solid rgba(148, 163, 184, 0.12);

    border-radius: 15px;

    box-shadow:
        0 15px 35px rgba(0,0,0,0.18),
        inset 0 1px rgba(255,255,255,0.03);

    backdrop-filter: blur(12px);
}

.info-icon {
    width: 40px;
    height: 40px;
    min-width: 40px;

    display: flex;
    justify-content: center;
    align-items: center;

    border-radius: 11px;

    background: rgba(37, 99, 235, 0.15);
    border: 1px solid rgba(56, 189, 248, 0.18);

    color: #38bdf8;

    font-size: 17px;
    font-weight: 700;
}

.info-card h3 {
    font-size: 12px;
    color: #f8fafc;
    margin-bottom: 4px;
}

.info-card p {
    font-size: 10px;
    color: #94a3b8;
    line-height: 1.45;
}

/* FORM CARD */

.form-card {
    height: 100%;

    background: rgba(248, 250, 252, 0.97);

    border-radius: 22px;

    color: #0f172a;

    box-shadow:
        0 25px 70px rgba(0,0,0,0.35),
        0 0 0 1px rgba(255,255,255,0.10);

    overflow: hidden;

    display: flex;
    flex-direction: column;
}

/* FORM HEADER */

.form-header {
    padding: 19px 25px;

    background: linear-gradient(
        135deg,
        #1d4ed8,
        #2563eb 55%,
        #0891b2
    );

    color: white;
}

.form-header-content {
    display: flex;
    align-items: center;
    gap: 13px;
}

.form-header-icon {
    width: 43px;
    height: 43px;

    display: flex;
    align-items: center;
    justify-content: center;

    border-radius: 12px;

    background: rgba(255,255,255,0.15);
    border: 1px solid rgba(255,255,255,0.22);

    font-size: 19px;
}

.form-header h2 {
    font-size: 18px;
    font-weight: 800;
}

.form-header p {
    margin-top: 3px;
    font-size: 10px;
    color: rgba(255,255,255,0.78);
}

/* FORM BODY */

.form-body {
    padding: 20px 25px 18px 25px;
    flex: 1;

    display: flex;
    flex-direction: column;
}

/* MESSAGE */

.message {
    padding: 9px 12px;
    border-radius: 9px;
    margin-bottom: 12px;

    font-size: 11px;
    font-weight: 600;
}

.message.success {
    background: #dcfce7;
    color: #166534;
    border: 1px solid #bbf7d0;
}

.message.error {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}

/* FORM GRID */

.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 13px 15px;
}

.form-group {
    display: flex;
    flex-direction: column;
}

.form-group.full {
    grid-column: 1 / -1;
}

label {
    margin-bottom: 6px;

    font-size: 11px;
    font-weight: 700;
    color: #334155;
}

.required {
    color: #ef4444;
}

.input-wrapper {
    position: relative;
}

.input-icon {
    position: absolute;
    left: 12px;
    top: 50%;

    transform: translateY(-50%);

    color: #64748b;
    font-size: 13px;

    pointer-events: none;
}

input,
select {
    width: 100%;
    height: 40px;

    border: 1px solid #cbd5e1;
    border-radius: 9px;

    background: #f8fafc;

    padding: 0 12px 0 36px;

    color: #0f172a;

    font-family: inherit;
    font-size: 11px;

    outline: none;

    transition: 0.2s ease;
}

select {
    cursor: pointer;
}

input::placeholder {
    color: #94a3b8;
}

input:focus,
select:focus {
    background: #ffffff;

    border-color: #2563eb;

    box-shadow:
        0 0 0 3px rgba(37,99,235,0.10);
}

/* PASSWORD */

.password-toggle {
    position: absolute;

    right: 11px;
    top: 50%;

    transform: translateY(-50%);

    border: none;
    background: transparent;

    color: #64748b;

    cursor: pointer;

    font-size: 11px;
    font-weight: 700;
}

.password-toggle:hover {
    color: #2563eb;
}

.password-input {
    padding-right: 58px;
}

/* FORM FOOTER */

.form-footer {
    margin-top: auto;
    padding-top: 17px;

    display: flex;
    justify-content: space-between;
    align-items: center;

    border-top: 1px solid #e2e8f0;
}

.security-text {
    color: #64748b;
    font-size: 9px;
    max-width: 180px;
    line-height: 1.4;
}

/* BUTTONS */

.buttons {
    display: flex;
    gap: 8px;
}

.btn {
    height: 37px;

    padding: 0 16px;

    border-radius: 8px;

    border: none;

    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;

    font-family: inherit;
    font-size: 10px;
    font-weight: 700;

    text-decoration: none;

    cursor: pointer;

    transition: 0.2s ease;
}

.btn-primary {
    color: white;

    background: linear-gradient(
        135deg,
        #2563eb,
        #0891b2
    );

    box-shadow: 0 7px 18px rgba(37,99,235,0.25);
}

.btn-primary:hover {
    transform: translateY(-1px);

    box-shadow:
        0 10px 24px rgba(37,99,235,0.32);
}

.btn-secondary {
    color: #334155;

    background: #e2e8f0;
}

.btn-secondary:hover {
    background: #cbd5e1;
}

/* RIGHT SIDE */

.security-box {
    padding: 18px;

    border-radius: 17px;

    background:
        linear-gradient(
            135deg,
            rgba(37,99,235,0.18),
            rgba(8,145,178,0.10)
        );

    border: 1px solid rgba(56,189,248,0.16);
}

.security-box h3 {
    font-size: 13px;
    margin-bottom: 8px;
}

.security-box p {
    color: #94a3b8;
    font-size: 10px;
    line-height: 1.6;
}

.check-list {
    margin-top: 12px;

    display: flex;
    flex-direction: column;
    gap: 8px;
}

.check-item {
    display: flex;
    align-items: center;
    gap: 8px;

    color: #cbd5e1;
    font-size: 10px;
}

.check {
    width: 18px;
    height: 18px;

    display: flex;
    justify-content: center;
    align-items: center;

    border-radius: 50%;

    background: rgba(34,197,94,0.14);
    color: #4ade80;

    font-size: 9px;
}

/* FOOTER */

.bottom-footer {
    width: 100%;
    max-width: 1450px;

    margin: 14px auto 0 auto;

    display: flex;
    justify-content: space-between;

    color: #64748b;

    font-size: 9px;
}

/* RESPONSIVE */

@media (max-width: 1050px) {

    .page {
        padding: 18px 22px;
    }

    .content {
        grid-template-columns: 0.8fr 1.4fr;
    }

    .right-panel {
        display: none;
    }
}

@media (max-width: 760px) {

    body {
        overflow: auto;
    }

    .page {
        height: auto;
        min-height: 100vh;
        padding: 15px;
    }

    .top-header {
        margin-bottom: 15px;
    }

    .admin-badge {
        display: none;
    }

    .content {
        display: block;
    }

    .left-panel {
        display: none;
    }

    .form-card {
        min-height: auto;
        height: auto;
    }

    .form-body {
        padding: 18px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }

    .form-group.full {
        grid-column: auto;
    }

    .form-footer {
        flex-direction: column;
        align-items: stretch;
        gap: 13px;
    }

    .security-text {
        max-width: none;
    }

    .buttons {
        width: 100%;
    }

    .btn {
        flex: 1;
    }

    .bottom-footer {
        margin-top: 14px;
    }
}

@media (max-height: 700px) and (min-width: 761px) {

    .page {
        padding-top: 12px;
        padding-bottom: 10px;
    }

    .top-header {
        margin-bottom: 10px;
    }

    .content {
        gap: 16px;
    }

    .side-panel {
        gap: 10px;
    }

    .info-card {
        padding: 11px 13px;
    }

    .info-icon {
        width: 34px;
        height: 34px;
        min-width: 34px;
    }

    .form-header {
        padding: 14px 20px;
    }

    .form-body {
        padding: 14px 20px;
    }

    .form-grid {
        gap: 9px 12px;
    }

    label {
        margin-bottom: 4px;
    }

    input,
    select {
        height: 35px;
    }

    .form-footer {
        padding-top: 10px;
    }

    .bottom-footer {
        margin-top: 7px;
    }
}

</style>
</head>

<body>

<div class="page">

    <!-- HEADER -->
    <header class="top-header">

        <div class="brand">

            <div class="brand-logo">
                FS
            </div>

            <div class="brand-text">
                <h1>Funeral Support Management System</h1>
                <p>Administration & User Management</p>
            </div>

        </div>

        <div class="admin-badge">
            Administrator Panel
        </div>

    </header>


    <!-- MAIN CONTENT -->
    <main class="content">


        <!-- LEFT PANEL -->
        <section class="side-panel left-panel">

            <div class="side-heading">

                <div class="small-title">
                    Administration
                </div>

                <h2>
                    Manage your<br>
                    community users
                </h2>

                <p>
                    Create secure accounts and assign
                    the appropriate role for each member
                    of the Funeral Support Management System.
                </p>

            </div>


            <div class="info-card">

                <div class="info-icon">
                    +
                </div>

                <div>
                    <h3>Easy User Registration</h3>
                    <p>
                        Add new users with their basic
                        account information.
                    </p>
                </div>

            </div>


            <div class="info-card">

                <div class="info-icon">
                    ✓
                </div>

                <div>
                    <h3>Role-Based Access</h3>
                    <p>
                        Assign the correct role and control
                        system access securely.
                    </p>
                </div>

            </div>


            <div class="info-card">

                <div class="info-icon">
                    #
                </div>

                <div>
                    <h3>Organized Management</h3>
                    <p>
                        Keep user accounts structured and
                        easy to manage.
                    </p>
                </div>

            </div>

        </section>


        <!-- CENTER FORM -->
        <section class="form-card">

            <div class="form-header">

                <div class="form-header-content">

                    <div class="form-header-icon">
                        +
                    </div>

                    <div>
                        <h2>Create User Account</h2>

                        <p>
                            Add a new member to the system
                        </p>
                    </div>

                </div>

            </div>


            <div class="form-body">

                <?php if ($message !== ""): ?>

                    <div class="message <?php echo $message_type; ?>">
                        <?php echo htmlspecialchars($message); ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="">

                    <div class="form-grid">


                        <!-- FULL NAME -->
                        <div class="form-group full">

                            <label for="full_name">
                                Full Name
                                <span class="required">*</span>
                            </label>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    U
                                </span>

                                <input
                                    type="text"
                                    id="full_name"
                                    name="full_name"
                                    placeholder="Enter user's full name"
                                    value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>"
                                    autocomplete="name"
                                    required
                                >

                            </div>

                        </div>


                        <!-- EMAIL -->
                        <div class="form-group">

                            <label for="email">
                                Email Address
                                <span class="required">*</span>
                            </label>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    @
                                </span>

                                <input
                                    type="email"
                                    id="email"
                                    name="email"
                                    placeholder="name@example.com"
                                    value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                                    autocomplete="email"
                                    required
                                >

                            </div>

                        </div>


                        <!-- PHONE -->
                        <div class="form-group">

                            <label for="phone">
                                Phone Number
                            </label>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    #
                                </span>

                                <input
                                    type="text"
                                    id="phone"
                                    name="phone"
                                    placeholder="+250 7XX XXX XXX"
                                    value="<?php echo htmlspecialchars($_POST["phone"] ?? ""); ?>"
                                    autocomplete="tel"
                                >

                            </div>

                        </div>


                        <!-- PASSWORD -->
                        <div class="form-group">

                            <label for="password">
                                Password
                                <span class="required">*</span>
                            </label>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    *
                                </span>

                                <input
                                    type="password"
                                    id="password"
                                    name="password"
                                    class="password-input"
                                    placeholder="Create a secure password"
                                    autocomplete="new-password"
                                    required
                                >

                                <button
                                    type="button"
                                    class="password-toggle"
                                    onclick="togglePassword()"
                                    id="toggleBtn"
                                >
                                    Show
                                </button>

                            </div>

                        </div>


                        <!-- ROLE -->
                        <div class="form-group">

                            <label for="role">
                                User Role
                                <span class="required">*</span>
                            </label>

                            <div class="input-wrapper">

                                <span class="input-icon">
                                    R
                                </span>

                                <select
                                    id="role"
                                    name="role"
                                    required
                                >

                                    <option value="Member"
                                        <?php echo (($_POST["role"] ?? "") === "Member") ? "selected" : ""; ?>>
                                        Member
                                    </option>

                                    <option value="Treasurer"
                                        <?php echo (($_POST["role"] ?? "") === "Treasurer") ? "selected" : ""; ?>>
                                        Treasurer
                                    </option>

                                    <option value="Beneficiary Family Representative"
                                        <?php echo (($_POST["role"] ?? "") === "Beneficiary Family Representative") ? "selected" : ""; ?>>
                                        Beneficiary Family Representative
                                    </option>

                                </select>

                            </div>

                        </div>

                    </div>


                    <!-- FOOTER -->
                    <div class="form-footer">

                        <div class="security-text">
                            User accounts are protected using secure
                            password encryption and role-based access.
                        </div>

                        <div class="buttons">

                            <a
                                href="users.php"
                                class="btn btn-secondary"
                            >
                                ← Back
                            </a>

                            <button
                                type="submit"
                                class="btn btn-primary"
                            >
                                Create Account
                            </button>

                        </div>

                    </div>

                </form>

            </div>

        </section>


        <!-- RIGHT PANEL -->
        <section class="side-panel right-panel">

            <div class="security-box">

                <h3>
                    Account Security
                </h3>

                <p>
                    Every new account is registered with
                    controlled access and securely stored
                    credentials.
                </p>


                <div class="check-list">

                    <div class="check-item">

                        <span class="check">✓</span>

                        Secure password hashing

                    </div>


                    <div class="check-item">

                        <span class="check">✓</span>

                        Unique email verification

                    </div>


                    <div class="check-item">

                        <span class="check">✓</span>

                        Role-based authorization

                    </div>


                    <div class="check-item">

                        <span class="check">✓</span>

                        Active account status

                    </div>

                </div>

            </div>


            <div class="info-card">

                <div class="info-icon">
                    M
                </div>

                <div>
                    <h3>Member</h3>
                    <p>
                        Access services and community
                        support features.
                    </p>
                </div>

            </div>


            <div class="info-card">

                <div class="info-icon">
                    T
                </div>

                <div>
                    <h3>Treasurer</h3>
                    <p>
                        Manage contributions and
                        financial activities.
                    </p>
                </div>

            </div>


            <div class="info-card">

                <div class="info-icon">
                    F
                </div>

                <div>
                    <h3>Family Representative</h3>
                    <p>
                        Manage family support requests
                        and related information.
                    </p>
                </div>

            </div>

        </section>

    </main>


    <!-- FOOTER -->
    <footer class="bottom-footer">

        <span>
            Funeral & Mourning Support Management System
        </span>

        <span>
            © <?php echo date("Y"); ?> • Administrator
        </span>

    </footer>

</div>


<script>

function togglePassword() {

    const password = document.getElementById("password");
    const button = document.getElementById("toggleBtn");

    if (password.type === "password") {

        password.type = "text";
        button.textContent = "Hide";

    } else {

        password.type = "password";
        button.textContent = "Show";

    }

}

</script>

</body>
</html>