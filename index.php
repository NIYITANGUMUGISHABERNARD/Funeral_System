<?php
// Funeral Support Management System
// Landing Page
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Funeral Support Management System</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        html,
        body {
            width: 100%;
            min-height: 100%;
            font-family: Arial, Helvetica, sans-serif;
        }

        body {
            background:
                linear-gradient(
                    rgba(3, 20, 15, 0.82),
                    rgba(3, 45, 32, 0.88)
                ),
                linear-gradient(135deg, #0b6b4f, #032c20);

            color: white;
            min-height: 100vh;
        }

        .page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        /* ================= HEADER ================= */

        header {
            width: 100%;
            padding: 20px 6%;
            display: flex;
            align-items: center;
            justify-content: space-between;

            background: rgba(0, 0, 0, 0.20);
            border-bottom: 1px solid rgba(255, 255, 255, 0.12);

            backdrop-filter: blur(10px);
        }

        .logo-area {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .logo {
            width: 45px;
            height: 45px;
            border-radius: 12px;

            display: flex;
            align-items: center;
            justify-content: center;

            background: #ffffff;
            color: #087552;

            font-size: 24px;
            font-weight: bold;

            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
        }

        .brand {
            font-size: 18px;
            font-weight: bold;
        }

        .brand span {
            display: block;
            color: #b8ead8;
            font-size: 11px;
            font-weight: normal;
            margin-top: 3px;
        }

        .login-link {
            text-decoration: none;
            color: white;

            padding: 10px 20px;
            border: 1px solid rgba(255, 255, 255, 0.45);
            border-radius: 25px;

            font-size: 14px;
            font-weight: bold;

            transition: 0.3s;
        }

        .login-link:hover {
            background: white;
            color: #075f46;
        }

        /* ================= MAIN ================= */

        main {
            flex: 1;
            width: 100%;
            max-width: 1250px;
            margin: auto;

            padding: 45px 6%;

            display: flex;
            align-items: center;
        }

        .main-content {
            width: 100%;

            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 55px;

            align-items: center;
        }

        /* ================= LEFT SIDE ================= */

        .tag {
            display: inline-block;

            padding: 8px 15px;
            margin-bottom: 20px;

            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.20);

            border-radius: 30px;

            font-size: 12px;
            color: #c8f3e3;

            backdrop-filter: blur(8px);
        }

        h1 {
            font-size: clamp(38px, 5vw, 65px);
            line-height: 1.05;

            margin-bottom: 22px;

            max-width: 700px;
        }

        h1 span {
            color: #7de0bb;
        }

        .description {
            max-width: 650px;

            color: #d6eee7;

            font-size: 17px;
            line-height: 1.8;

            margin-bottom: 30px;
        }

        /* ================= BUTTON ================= */

        .enter-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;

            text-decoration: none;

            background: #ffffff;
            color: #075f46;

            padding: 15px 28px;

            border-radius: 10px;

            font-size: 15px;
            font-weight: bold;

            box-shadow: 0 12px 30px rgba(0, 0, 0, 0.25);

            transition: 0.3s;
        }

        .enter-button:hover {
            transform: translateY(-3px);
            background: #dffaf1;

            box-shadow: 0 16px 35px rgba(0, 0, 0, 0.35);
        }

        .arrow {
            margin-left: 10px;
            font-size: 18px;
        }

        /* ================= FEATURES ================= */

        .features {
            margin-top: 38px;

            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;

            max-width: 700px;
        }

        .feature {
            padding: 16px 13px;

            background: rgba(255, 255, 255, 0.08);

            border: 1px solid rgba(255, 255, 255, 0.12);

            border-radius: 12px;

            backdrop-filter: blur(8px);

            transition: 0.3s;
        }

        .feature:hover {
            transform: translateY(-4px);
            background: rgba(255, 255, 255, 0.13);
        }

        .feature-icon {
            font-size: 23px;
            margin-bottom: 9px;
        }

        .feature h3 {
            font-size: 13px;
            margin-bottom: 5px;
        }

        .feature p {
            color: #b9dcd2;
            font-size: 11px;
            line-height: 1.5;
        }

        /* ================= RIGHT CARD ================= */

        .visual-card {
            position: relative;

            min-height: 430px;

            padding: 30px;

            border-radius: 25px;

            background:
                linear-gradient(
                    145deg,
                    rgba(255, 255, 255, 0.16),
                    rgba(255, 255, 255, 0.05)
                );

            border: 1px solid rgba(255, 255, 255, 0.18);

            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.28);

            backdrop-filter: blur(15px);

            overflow: hidden;
        }

        .visual-card::before {
            content: "";

            position: absolute;

            width: 200px;
            height: 200px;

            background: rgba(119, 230, 190, 0.18);

            border-radius: 50%;

            top: -80px;
            right: -70px;
        }

        .visual-card::after {
            content: "";

            position: absolute;

            width: 150px;
            height: 150px;

            background: rgba(255, 255, 255, 0.08);

            border-radius: 50%;

            bottom: -60px;
            left: -50px;
        }

        .card-title {
            position: relative;
            z-index: 2;

            font-size: 15px;
            color: #bdebdc;

            margin-bottom: 25px;
        }

        .main-icon {
            position: relative;
            z-index: 2;

            width: 110px;
            height: 110px;

            margin: 0 auto 25px;

            display: flex;
            align-items: center;
            justify-content: center;

            border-radius: 50%;

            background: rgba(255, 255, 255, 0.12);

            border: 1px solid rgba(255, 255, 255, 0.25);

            font-size: 48px;

            box-shadow:
                0 15px 35px rgba(0, 0, 0, 0.20);
        }

        .visual-card h2 {
            position: relative;
            z-index: 2;

            text-align: center;

            font-size: 25px;

            margin-bottom: 12px;
        }

        .visual-card > p {
            position: relative;
            z-index: 2;

            text-align: center;

            color: #c5e4dc;

            font-size: 14px;

            line-height: 1.7;

            margin-bottom: 25px;
        }

        /* ================= MINI STATS ================= */

        .mini-stats {
            position: relative;
            z-index: 2;

            display: grid;
            grid-template-columns: repeat(2, 1fr);

            gap: 12px;
        }

        .mini-stat {
            padding: 16px;

            background: rgba(0, 0, 0, 0.18);

            border-radius: 12px;

            text-align: center;

            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .mini-stat strong {
            display: block;

            font-size: 21px;

            color: #8be6c6;

            margin-bottom: 5px;
        }

        .mini-stat span {
            color: #bdd8d1;
            font-size: 11px;
        }

        /* ================= STATS ================= */

        .stats {
            margin-top: 35px;

            display: flex;
            gap: 25px;

            flex-wrap: wrap;
        }

        .stat {
            border-left: 2px solid #79dcb9;
            padding-left: 12px;
        }

        .stat strong {
            display: block;

            font-size: 18px;

            color: white;
        }

        .stat span {
            color: #acd3c7;

            font-size: 11px;
        }

        /* ================= FOOTER ================= */

        footer {
            width: 100%;

            padding: 15px 6%;

            text-align: center;

            color: #a9ccc3;

            font-size: 11px;

            background: rgba(0, 0, 0, 0.18);

            border-top: 1px solid rgba(255, 255, 255, 0.08);
        }

        /* ================= TABLET ================= */

        @media (max-width: 950px) {

            main {
                padding: 35px 5%;
            }

            .main-content {
                grid-template-columns: 1fr;
                gap: 35px;
            }

            .visual-card {
                min-height: auto;
            }

            .features {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* ================= MOBILE ================= */

        @media (max-width: 600px) {

            header {
                padding: 15px 5%;
            }

            .brand {
                font-size: 14px;
            }

            .brand span {
                font-size: 9px;
            }

            .logo {
                width: 38px;
                height: 38px;
                font-size: 20px;
            }

            .login-link {
                padding: 8px 14px;
                font-size: 12px;
            }

            main {
                padding: 30px 5%;
            }

            h1 {
                font-size: 39px;
            }

            .description {
                font-size: 14px;
                line-height: 1.7;
            }

            .features {
                grid-template-columns: 1fr 1fr;
            }

            .visual-card {
                padding: 23px;
            }

            .main-icon {
                width: 90px;
                height: 90px;
                font-size: 40px;
            }

            .visual-card h2 {
                font-size: 21px;
            }

            .stats {
                gap: 15px;
            }
        }

        /* ================= SHORT SCREENS ================= */

        @media (max-height: 750px) and (min-width: 700px) {

            header {
                padding-top: 12px;
                padding-bottom: 12px;
            }

            main {
                padding-top: 20px;
                padding-bottom: 20px;
            }

            .tag {
                margin-bottom: 12px;
            }

            h1 {
                font-size: 45px;
                margin-bottom: 15px;
            }

            .description {
                font-size: 14px;
                line-height: 1.5;
                margin-bottom: 20px;
            }

            .features {
                margin-top: 20px;
            }

            .visual-card {
                min-height: 350px;
                padding: 22px;
            }

            .main-icon {
                width: 80px;
                height: 80px;
                margin-bottom: 15px;
            }

            .visual-card h2 {
                font-size: 21px;
            }

            .visual-card > p {
                font-size: 12px;
                margin-bottom: 15px;
            }

            .mini-stat {
                padding: 10px;
            }

            .stats {
                margin-top: 20px;
            }

            footer {
                padding: 8px;
            }
        }
    </style>
</head>

<body>

<div class="page">

    <!-- ================= HEADER ================= -->

    <header>

        <div class="logo-area">

            <div class="logo">
                F
            </div>

            <div class="brand">
                Funeral Support
                <span>Management System</span>
            </div>

        </div>

        <a href="login.php" class="login-link">
            LOGIN
        </a>

    </header>


    <!-- ================= MAIN ================= -->

    <main>

        <div class="main-content">

            <!-- LEFT CONTENT -->

            <div>

                <div class="tag">
                    🤝 Digital Funeral & Mourning Support
                </div>

                <h1>
                    Supporting Families
                    <span>In Times of Need</span>
                </h1>

                <p class="description">
                    The Funeral Support Management System is designed to help
                    organizations manage members, contributions, funeral
                    support requests, payments, announcements and records
                    in one organized and transparent system.
                </p>

                <a href="login.php" class="enter-button">
                    ENTER THE SYSTEM
                    <span class="arrow">→</span>
                </a>


                <!-- FEATURES -->

                <div class="features">

                    <div class="feature">

                        <div class="feature-icon">
                            🤝
                        </div>

                        <h3>
                            Funeral Support
                        </h3>

                        <p>
                            Manage support requests and assistance to families.
                        </p>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            💰
                        </div>

                        <h3>
                            Contributions
                        </h3>

                        <p>
                            Record and manage member contributions.
                        </p>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            📋
                        </div>

                        <h3>
                            Organized Records
                        </h3>

                        <p>
                            Keep important information organized and accessible.
                        </p>

                    </div>


                    <div class="feature">

                        <div class="feature-icon">
                            🔒
                        </div>

                        <h3>
                            Transparency
                        </h3>

                        <p>
                            Improve accountability and proper record management.
                        </p>

                    </div>

                </div>


                <!-- STATS -->

                <div class="stats">

                    <div class="stat">

                        <strong>24/7</strong>

                        <span>
                            System Access
                        </span>

                    </div>


                    <div class="stat">

                        <strong>100%</strong>

                        <span>
                            Organized Records
                        </span>

                    </div>


                    <div class="stat">

                        <strong>4</strong>

                        <span>
                            User Roles
                        </span>

                    </div>


                    <div class="stat">

                        <strong>1</strong>

                        <span>
                            Central System
                        </span>

                    </div>

                </div>

            </div>


            <!-- RIGHT VISUAL CARD -->

            <div class="visual-card">

                <div class="card-title">
                    FUNERAL SUPPORT MANAGEMENT
                </div>


                <div class="main-icon">
                    🤍
                </div>


                <h2>
                    Together We Support
                </h2>


                <p>
                    A centralized platform that brings together members,
                    contributions, support requests and important funeral
                    information.
                </p>


                <div class="mini-stats">

                    <div class="mini-stat">

                        <strong>01</strong>

                        <span>
                            Member Management
                        </span>

                    </div>


                    <div class="mini-stat">

                        <strong>02</strong>

                        <span>
                            Contributions
                        </span>

                    </div>


                    <div class="mini-stat">

                        <strong>03</strong>

                        <span>
                            Support Requests
                        </span>

                    </div>


                    <div class="mini-stat">

                        <strong>04</strong>

                        <span>
                            Reports & Records
                        </span>

                    </div>

                </div>

            </div>

        </div>

    </main>


    <!-- ================= FOOTER ================= -->

    <footer>

        © <?php echo date("Y"); ?>
        Funeral Support Management System.
        Supporting families with organization, transparency and care.

    </footer>

</div>

</body>
</html>