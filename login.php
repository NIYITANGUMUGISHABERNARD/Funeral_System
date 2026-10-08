<?php

session_start();
require_once "db.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Please enter your email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, full_name, email, password, role
             FROM users
             WHERE email = ?
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $user = $result->fetch_assoc();

            if (password_verify($password, $user["password"])) {

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                $role = strtolower(trim($user["role"]));

                if ($role === "administrator") {
                    header("Location: admin/dashboard.php");
                    exit;
                }

                if ($role === "treasurer") {
                    header("Location: treasurer/dashboard.php");
                    exit;
                }

                if ($role === "member") {
                    header("Location: member/dashboard.php");
                    exit;
                }

               if ($role === "beneficiary family representative") {
    header("Location: beneficiary/dashboard.php");
    exit;
}

                $error = "Your account role is not recognized.";

            } else {

                $error = "Invalid email or password.";
            }

        } else {

            $error = "Invalid email or password.";
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Login | Funeral Support Management System
    </title>

    <style>

        /* =====================================================
           RESET
        ===================================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }


        /* =====================================================
           HTML & BODY
        ===================================================== */

        html,
        body {
            width: 100%;
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }

        body {

            font-family:
                "Segoe UI",
                Arial,
                sans-serif;

            background:
                radial-gradient(
                    circle at 15% 20%,
                    rgba(34, 197, 94, 0.25),
                    transparent 30%
                ),
                radial-gradient(
                    circle at 85% 30%,
                    rgba(22, 163, 74, 0.25),
                    transparent 30%
                ),
                linear-gradient(
                    135deg,
                    #052e16,
                    #166534,
                    #22c55e
                );

            color: white;

            overflow: hidden;

            position: relative;
        }


        /* =====================================================
           DECORATIVE BACKGROUND
        ===================================================== */

        body::before {

            content: "";

            position: fixed;

            width: 420px;
            height: 420px;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.04);

            top: -180px;
            left: -150px;

            pointer-events: none;
        }


        body::after {

            content: "";

            position: fixed;

            width: 500px;
            height: 500px;

            border-radius: 50%;

            background: rgba(0, 0, 0, 0.08);

            bottom: -250px;
            right: -150px;

            pointer-events: none;
        }


        /* =====================================================
           PAGE
        ===================================================== */

        .page {

            width: 100%;
            height: 100vh;

            min-height: 0;

            padding: 10px 20px;

            display: flex;

            align-items: center;
            justify-content: center;

            position: relative;

            z-index: 2;

            overflow: hidden;
        }


        /* =====================================================
           MAIN WRAPPER
        ===================================================== */

        .main-wrapper {

            width: 100%;

            max-width: 1450px;

            height: calc(100vh - 20px);

            display: grid;

            grid-template-columns:
                minmax(0, 1fr)
                480px
                minmax(0, 1fr);

            gap: 28px;

            align-items: center;

            overflow: hidden;
        }


        /* =====================================================
           LEFT CONTENT
        ===================================================== */

        .left-content {

            padding: 10px;

            min-width: 0;
        }


        .system-name {

            display: flex;

            align-items: center;

            gap: 12px;

            margin-bottom: 35px;
        }


        .logo-small {

            width: 62px;
            height: 62px;

            flex-shrink: 0;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.12);

            border: 2px solid rgba(255, 255, 255, 0.5);

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 30px;

            font-weight: 800;

            color: #4ade80;
        }


        .system-name h3 {

            font-size: 21px;

            line-height: 1.2;
        }


        .line {

            width: 75px;
            height: 4px;

            background: #4ade80;

            border-radius: 10px;

            margin-bottom: 18px;
        }


        .left-content h1 {

            font-size: 48px;

            line-height: 1.03;

            margin-bottom: 18px;

            font-weight: 800;
        }


        .green-text {

            color: #4ade80;
        }


        .description {

            max-width: 430px;

            color: rgba(255, 255, 255, 0.88);

            font-size: 16px;

            line-height: 1.55;

            margin-bottom: 24px;
        }


        /* =====================================================
           VALUES
        ===================================================== */

        .values {

            display: grid;

            grid-template-columns:
                repeat(4, 1fr);

            gap: 10px;

            max-width: 450px;
        }


        .value {

            text-align: center;
        }


        .value-icon {

            width: 48px;
            height: 48px;

            margin: auto;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.12);

            border: 1px solid rgba(255, 255, 255, 0.18);

            display: flex;

            align-items: center;
            justify-content: center;

            font-size: 20px;
        }


        .value span {

            display: block;

            margin-top: 6px;

            font-size: 11px;

            line-height: 1.3;

            color: rgba(255, 255, 255, 0.9);
        }


        .quote-left {

            margin-top: 25px;

            font-size: 18px;

            font-style: italic;

            color: rgba(255, 255, 255, 0.9);

            line-height: 1.4;
        }


        /* =====================================================
           LOGIN CARD
        ===================================================== */

        .login-card {

            width: 100%;

            max-height: calc(100vh - 30px);

            background: rgba(0, 0, 0, 0.94);

            border-radius: 20px;

            padding: 22px 30px;

            box-shadow:
                0 25px 60px rgba(0, 0, 0, 0.35),
                0 0 0 1px rgba(255, 255, 255, 0.08);

            position: relative;

            overflow: hidden;
        }


        /* =====================================================
           CARD TOP
        ===================================================== */

        .card-top {

            text-align: center;

            margin-bottom: 20px;
        }


        .main-logo {

            width: 62px;
            height: 62px;

            margin: 0 auto 10px;

            border-radius: 50%;

            background:
                linear-gradient(
                    135deg,
                    #16a34a,
                    #4ade80
                );

            display: flex;

            align-items: center;
            justify-content: center;

            color: white;

            font-size: 34px;

            font-weight: 800;

            box-shadow:
                0 0 25px rgba(34, 197, 94, 0.35);
        }


        .card-top h2 {

            font-size: 24px;

            margin-bottom: 5px;
        }


        .card-top p {

            color: #9ca3af;

            font-size: 13px;
        }


        /* =====================================================
           ERROR
        ===================================================== */

        .error-message {

            background:
                rgba(220, 38, 38, 0.12);

            border:
                1px solid
                rgba(248, 113, 113, 0.4);

            color: #fca5a5;

            padding: 9px 12px;

            border-radius: 8px;

            margin-bottom: 12px;

            font-size: 13px;

            text-align: center;
        }


        /* =====================================================
           FORM
        ===================================================== */

        .form-group {

            margin-bottom: 13px;
        }


        .form-group label {

            display: block;

            margin-bottom: 6px;

            color: #f3f4f6;

            font-size: 13px;

            font-weight: 600;
        }


        .input-wrapper {

            position: relative;
        }


        .input-icon {

            position: absolute;

            left: 15px;

            top: 50%;

            transform:
                translateY(-50%);

            color: #9ca3af;

            font-size: 16px;

            z-index: 2;
        }


        .form-control {

            width: 100%;

            height: 52px;

            background: #080808;

            border:
                1px solid
                #4b5563;

            border-radius: 10px;

            color: white;

            padding:
                0 45px;

            outline: none;

            font-size: 14px;

            transition: 0.3s;
        }


        .form-control:focus {

            border-color: #22c55e;

            box-shadow:
                0 0 0 3px
                rgba(34, 197, 94, 0.12);
        }


        .form-control::placeholder {

            color: #6b7280;
        }


        /* =====================================================
           SHOW PASSWORD
        ===================================================== */

        .show-password {

            position: absolute;

            right: 14px;

            top: 50%;

            transform:
                translateY(-50%);

            border: none;

            background: transparent;

            color: #4ade80;

            cursor: pointer;

            font-weight: 600;

            font-size: 12px;
        }


        /* =====================================================
           FORGOT PASSWORD
        ===================================================== */

        .forgot {

            text-align: right;

            margin-top: -2px;

            margin-bottom: 14px;
        }


        .forgot a {

            color: #4ade80;

            text-decoration: none;

            font-size: 12px;
        }


        .forgot a:hover {

            text-decoration: underline;
        }


        /* =====================================================
           LOGIN BUTTON
        ===================================================== */

        .login-btn {

            width: 100%;

            height: 50px;

            border: none;

            border-radius: 10px;

            background:
                linear-gradient(
                    135deg,
                    #16a34a,
                    #22c55e
                );

            color: white;

            font-size: 16px;

            font-weight: 700;

            cursor: pointer;

            transition: 0.3s;

            box-shadow:
                0 8px 20px
                rgba(34, 197, 94, 0.18);
        }


        .login-btn:hover {

            transform: translateY(-2px);

            box-shadow:
                0 12px 25px
                rgba(34, 197, 94, 0.28);
        }


        .login-btn:active {

            transform: translateY(0);
        }


        /* =====================================================
           SECURE LOGIN
        ===================================================== */

        .secure {

            display: flex;

            align-items: center;

            gap: 8px;

            margin: 17px 0 13px;

            color: #9ca3af;

            font-size: 11px;
        }


        .secure::before,
        .secure::after {

            content: "";

            height: 1px;

            flex: 1;

            background: #374151;
        }


        /* =====================================================
           FOOTER
        ===================================================== */

        .footer {

            text-align: center;

            color: #6b7280;

            font-size: 10px;

            line-height: 1.5;
        }


        /* =====================================================
           RIGHT CONTENT
        ===================================================== */

        .right-content {

            text-align: center;

            padding: 10px;

            min-width: 0;
        }


        .quote-mark {

            color: #4ade80;

            font-size: 65px;

            line-height: 0.5;

            margin-bottom: 22px;
        }


        .right-content h2 {

            font-size: 34px;

            line-height: 1.3;

            font-weight: 400;

            font-style: italic;
        }


        .right-content h2 strong {

            color: #4ade80;
        }


        .heart {

            margin: 30px auto 15px;

            width: 72px;
            height: 72px;

            border:
                2px solid
                #4ade80;

            border-radius: 50%;

            display: flex;

            align-items: center;
            justify-content: center;

            color: #4ade80;

            font-size: 34px;
        }


        .right-label {

            letter-spacing: 3px;

            font-size: 10px;

            color: rgba(255, 255, 255, 0.8);
        }


        .bottom-text {

            margin-top: 25px;

            color: rgba(255, 255, 255, 0.65);

            font-size: 11px;
        }


        /* =====================================================
           SCREEN HEIGHT 700px OR LESS
        ===================================================== */

        @media (max-height: 700px) {

            .page {

                padding: 6px 15px;
            }


            .main-wrapper {

                height: calc(100vh - 12px);

                gap: 20px;

                grid-template-columns:
                    minmax(0, 1fr)
                    450px
                    minmax(0, 1fr);
            }


            .login-card {

                padding: 16px 25px;

                border-radius: 17px;
            }


            .card-top {

                margin-bottom: 14px;
            }


            .main-logo {

                width: 52px;
                height: 52px;

                font-size: 29px;

                margin-bottom: 7px;
            }


            .card-top h2 {

                font-size: 21px;
            }


            .card-top p {

                font-size: 12px;
            }


            .form-group {

                margin-bottom: 10px;
            }


            .form-control {

                height: 46px;

                font-size: 13px;
            }


            .login-btn {

                height: 46px;

                font-size: 14px;
            }


            .secure {

                margin: 11px 0 8px;
            }


            .footer {

                font-size: 9px;
            }


            .system-name {

                margin-bottom: 25px;
            }


            .left-content h1 {

                font-size: 40px;

                margin-bottom: 14px;
            }


            .description {

                font-size: 14px;

                line-height: 1.45;

                margin-bottom: 18px;
            }


            .quote-left {

                margin-top: 18px;

                font-size: 16px;
            }


            .right-content h2 {

                font-size: 29px;
            }


            .heart {

                margin-top: 22px;

                width: 60px;
                height: 60px;

                font-size: 28px;
            }
        }


        /* =====================================================
           WIDTH 1200px OR LESS
        ===================================================== */

        @media (max-width: 1200px) {

            .main-wrapper {

                grid-template-columns:
                    minmax(0, 1fr)
                    450px;
            }


            .right-content {

                display: none;
            }
        }


        /* =====================================================
           WIDTH 850px OR LESS
        ===================================================== */

        @media (max-width: 850px) {

            html,
            body {

                overflow: auto;
            }


            .page {

                min-height: 100vh;

                height: auto;

                padding: 15px;
            }


            .main-wrapper {

                height: auto;

                min-height: 100vh;

                display: flex;

                align-items: center;

                justify-content: center;
            }


            .left-content {

                display: none;
            }


            .login-card {

                width: 100%;

                max-width: 480px;

                max-height: none;
            }
        }


        /* =====================================================
           WIDTH 500px OR LESS
        ===================================================== */

        @media (max-width: 500px) {

            .page {

                padding: 10px;
            }


            .main-wrapper {

                min-height: 100vh;
            }


            .login-card {

                padding: 20px 18px;

                border-radius: 15px;
            }


            .card-top h2 {

                font-size: 21px;
            }


            .main-logo {

                width: 58px;
                height: 58px;

                font-size: 32px;
            }


            .form-control {

                height: 48px;
            }


            .login-btn {

                height: 48px;
            }
        }

    </style>

</head>


<body>

    <div class="page">

        <div class="main-wrapper">


            <!-- =================================================
                 LEFT CONTENT
            ================================================== -->

            <div class="left-content">

                <div class="system-name">

                    <div class="logo-small">
                        F
                    </div>

                    <h3>
                        Funeral Support<br>
                        Management System
                    </h3>

                </div>


                <div class="line"></div>


                <h1>

                    Supporting Families

                    <br>

                    <span class="green-text">
                        in Times of Need
                    </span>

                </h1>


                <p class="description">

                    We are committed to providing
                    reliable funeral support,
                    community assistance and
                    transparent management of
                    contributions.

                </p>


                <div class="values">


                    <div class="value">

                        <div class="value-icon">
                            👥
                        </div>

                        <span>
                            Community<br>
                            Support
                        </span>

                    </div>


                    <div class="value">

                        <div class="value-icon">
                            🛡
                        </div>

                        <span>
                            Transparency
                        </span>

                    </div>


                    <div class="value">

                        <div class="value-icon">
                            ♥
                        </div>

                        <span>
                            Compassion
                        </span>

                    </div>


                    <div class="value">

                        <div class="value-icon">
                            🤝
                        </div>

                        <span>
                            Solidarity
                        </span>

                    </div>

                </div>


                <div class="quote-left">

                    Together We Support,<br>
                    Together We Care.

                </div>

            </div>



            <!-- =================================================
                 LOGIN CARD
            ================================================== -->

            <div class="login-card">


                <div class="card-top">

                    <div class="main-logo">
                        F
                    </div>

                    <h2>
                        Funeral Support System
                    </h2>

                    <p>
                        Login to your account
                    </p>

                </div>



                <!-- ERROR MESSAGE -->

                <?php if ($error !== ""): ?>

                    <div class="error-message">

                        <?php
                        echo htmlspecialchars($error);
                        ?>

                    </div>

                <?php endif; ?>



                <!-- LOGIN FORM -->

                <form method="POST" action="">


                    <!-- EMAIL -->

                    <div class="form-group">

                        <label>
                            Email Address
                        </label>

                        <div class="input-wrapper">

                            <span class="input-icon">
                                ✉
                            </span>

                            <input
                                type="email"
                                name="email"
                                class="form-control"
                                placeholder="Enter your email"
                                required
                                autocomplete="email"
                            >

                        </div>

                    </div>



                    <!-- PASSWORD -->

                    <div class="form-group">

                        <label>
                            Password
                        </label>

                        <div class="input-wrapper">

                            <span class="input-icon">
                                🔒
                            </span>

                            <input
                                type="password"
                                name="password"
                                id="password"
                                class="form-control"
                                placeholder="Enter your password"
                                required
                                autocomplete="current-password"
                            >

                            <button
                                type="button"
                                class="show-password"
                                onclick="togglePassword()"
                                id="showBtn"
                            >
                                Show
                            </button>

                        </div>

                    </div>



                    <!-- FORGOT PASSWORD -->

                    <div class="forgot">

                        <a href="#">
                            Forgot Password?
                        </a>

                    </div>



                    <!-- LOGIN BUTTON -->

                    <button
                        type="submit"
                        class="login-btn"
                    >
                        Login&nbsp;&nbsp; →
                    </button>

                </form>



                <!-- SECURE LOGIN -->

                <div class="secure">
                    Secure Login
                </div>



                <!-- FOOTER -->

                <div class="footer">

                    Funeral Support Management System
                    <br>

                    © 2026 All Rights Reserved.

                </div>


            </div>



            <!-- =================================================
                 RIGHT CONTENT
            ================================================== -->

            <div class="right-content">


                <div class="quote-mark">
                    “
                </div>


                <h2>

                    A stronger<br>

                    community<br>

                    is built through<br>

                    <strong>

                        support, care<br>
                        and unity.

                    </strong>

                </h2>


                <div class="heart">
                    ♥
                </div>


                <div class="right-label">
                    FUNERAL SUPPORT
                </div>


                <div class="bottom-text">

                    COMMUNITY
                    &nbsp; • &nbsp;

                    COMPASSION
                    &nbsp; • &nbsp;

                    SOLIDARITY

                </div>

            </div>


        </div>

    </div>



    <!-- =====================================================
         JAVASCRIPT
    ====================================================== -->

    <script>

        function togglePassword() {

            const password =
                document.getElementById("password");

            const button =
                document.getElementById("showBtn");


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