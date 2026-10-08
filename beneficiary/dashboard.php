<?php

session_start();

require_once "../db.php";

/*
|--------------------------------------------------------------------------
| Security: Login check
|--------------------------------------------------------------------------
*/
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

/*
|--------------------------------------------------------------------------
| Security: Beneficiary role check
|--------------------------------------------------------------------------
*/
if (
    !isset($_SESSION["role"]) ||
    strtolower(trim($_SESSION["role"])) !== "beneficiary family representative"
) {
    header("Location: ../login.php");
    exit();
}

$user_id = (int) $_SESSION["user_id"];

/*
|--------------------------------------------------------------------------
| Get beneficiary/member information
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT
        u.user_id,
        u.full_name,
        u.email,
        u.phone,
        u.created_at,
        m.member_id,
        m.address,
        m.gender,
        m.join_date
    FROM users u
    LEFT JOIN members m ON m.user_id = u.user_id
    WHERE u.user_id = ?
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();

if (!$user) {
    session_unset();
    session_destroy();

    header("Location: ../login.php?error=User%20account%20not%20found");
    exit();
}

$member_id = (int) ($user["member_id"] ?? 0);

/*
|--------------------------------------------------------------------------
| Default statistics
|--------------------------------------------------------------------------
*/
$total_requests = 0;
$pending_requests = 0;
$approved_requests = 0;
$rejected_requests = 0;
$total_support = 0;
$unread_notifications = 0;

/*
|--------------------------------------------------------------------------
| Funeral request statistics
|--------------------------------------------------------------------------
*/
if ($member_id > 0) {

    $stmt = $conn->prepare("
        SELECT
            COUNT(*) AS total_requests,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) AS pending_requests,
            SUM(CASE WHEN status = 'Approved' THEN 1 ELSE 0 END) AS approved_requests,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) AS rejected_requests
        FROM funeral_requests
        WHERE member_id = ?
    ");

    $stmt->bind_param("i", $member_id);
    $stmt->execute();

    $stats = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($stats) {
        $total_requests = (int) $stats["total_requests"];
        $pending_requests = (int) $stats["pending_requests"];
        $approved_requests = (int) $stats["approved_requests"];
        $rejected_requests = (int) $stats["rejected_requests"];
    }

    /*
    |--------------------------------------------------------------------------
    | Total support received
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT COALESCE(SUM(sp.amount), 0) AS total_support
        FROM support_payments sp
        INNER JOIN funeral_requests fr
            ON fr.request_id = sp.request_id
        WHERE fr.member_id = ?
    ");

    $stmt->bind_param("i", $member_id);
    $stmt->execute();

    $support = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($support) {
        $total_support = (float) $support["total_support"];
    }
}

/*
|--------------------------------------------------------------------------
| Unread notifications
|--------------------------------------------------------------------------
*/
$stmt = $conn->prepare("
    SELECT COUNT(*) AS unread_notifications
    FROM notifications
    WHERE user_id = ?
      AND status = 'Unread'
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$notification_data = $stmt->get_result()->fetch_assoc();

$stmt->close();

if ($notification_data) {
    $unread_notifications = (int) $notification_data["unread_notifications"];
}

/*
|--------------------------------------------------------------------------
| Recent funeral requests
|--------------------------------------------------------------------------
*/
$recent_requests = [];

if ($member_id > 0) {

    $stmt = $conn->prepare("
        SELECT
            request_id,
            deceased_name,
            relationship,
            death_date,
            funeral_location,
            status,
            request_date
        FROM funeral_requests
        WHERE member_id = ?
        ORDER BY request_date DESC
        LIMIT 5
    ");

    $stmt->bind_param("i", $member_id);
    $stmt->execute();

    $request_result = $stmt->get_result();

    while ($row = $request_result->fetch_assoc()) {
        $recent_requests[] = $row;
    }

    $stmt->close();
}

/*
|--------------------------------------------------------------------------
| Recent notifications
|--------------------------------------------------------------------------
*/
$recent_notifications = [];

$stmt = $conn->prepare("
    SELECT
        notification_id,
        message,
        status,
        created_at
    FROM notifications
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 5
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$notification_result = $stmt->get_result();

while ($row = $notification_result->fetch_assoc()) {
    $recent_notifications[] = $row;
}

$stmt->close();

/*
|--------------------------------------------------------------------------
| Safe output helper
|--------------------------------------------------------------------------
*/
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Beneficiary Dashboard</title>

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f6f9;
            color: #333;
        }

        /* Sidebar */

        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            height: 100vh;
            background: #4b2e83;
            color: white;
            padding-top: 20px;
            overflow-y: auto;
        }

        .sidebar h2 {
            text-align: center;
            font-size: 20px;
            margin: 10px 15px 30px;
        }

        .sidebar a {
            display: block;
            padding: 14px 22px;
            color: white;
            text-decoration: none;
            transition: 0.2s;
        }

        .sidebar a:hover {
            background: #633da8;
        }

        .sidebar .logout {
            background: #c0392b;
            margin: 20px 15px;
            border-radius: 6px;
            text-align: center;
        }

        .sidebar .logout:hover {
            background: #a93226;
        }

        /* Main */

        .main {
            margin-left: 250px;
            padding: 25px;
        }

        .topbar {
            background: white;
            padding: 20px 25px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .topbar h1 {
            margin: 0 0 5px;
            font-size: 26px;
        }

        .topbar p {
            margin: 0;
            color: #666;
        }

        /* Statistics */

        .cards {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .card h3 {
            margin: 0 0 12px;
            font-size: 15px;
            color: #666;
        }

        .card .number {
            font-size: 28px;
            font-weight: bold;
            color: #4b2e83;
        }

        .support-card .number {
            color: #198754;
        }

        /* Grid */

        .grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 25px;
        }

        .panel {
            background: white;
            border-radius: 10px;
            padding: 22px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            margin-bottom: 25px;
        }

        .panel h2 {
            margin-top: 0;
            font-size: 20px;
        }

        /* Table */

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th,
        td {
            padding: 12px 10px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        th {
            background: #f8f9fa;
            font-size: 14px;
        }

        td {
            font-size: 14px;
        }

        /* Status */

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .pending {
            background: #fff3cd;
            color: #856404;
        }

        .approved {
            background: #d1e7dd;
            color: #0f5132;
        }

        .rejected {
            background: #f8d7da;
            color: #842029;
        }

        /* Notifications */

        .notification {
            padding: 12px 0;
            border-bottom: 1px solid #eee;
        }

        .notification:last-child {
            border-bottom: none;
        }

        .notification p {
            margin: 0 0 5px;
        }

        .notification small {
            color: #888;
        }

        /* Quick actions */

        .quick-actions {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
        }

        .action {
            display: block;
            text-decoration: none;
            background: #4b2e83;
            color: white;
            padding: 13px;
            border-radius: 7px;
            text-align: center;
            font-size: 14px;
        }

        .action:hover {
            background: #633da8;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        /* Responsive */

        @media (max-width: 1100px) {

            .cards {
                grid-template-columns: repeat(2, 1fr);
            }

            .grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 700px) {

            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
            }

            .main {
                margin-left: 0;
            }

            .cards {
                grid-template-columns: 1fr;
            }

            .quick-actions {
                grid-template-columns: 1fr;
            }

            table {
                display: block;
                overflow-x: auto;
            }
        }

    </style>

</head>

<body>

<!-- =========================================================
     SIDEBAR
========================================================= -->

<div class="sidebar">

    <h2>Beneficiary Panel</h2>

    <a href="dashboard.php">🏠 Dashboard</a>

    <a href="submit_request.php">📝 Submit Funeral Request</a>

    <a href="my_requests.php">📋 My Funeral Requests</a>

    <a href="support_received.php">💰 Support Received</a>

    <a href="family_information.php">👨‍👩‍👧 Family Information</a>

    <a href="notifications.php">
        🔔 Notifications
        <?php if ($unread_notifications > 0): ?>
            (<?php echo $unread_notifications; ?>)
        <?php endif; ?>
    </a>

    <a href="profile.php">👤 My Profile</a>

    <a class="logout" href="../logout.php">🚪 Logout</a>

</div>


<!-- =========================================================
     MAIN CONTENT
========================================================= -->

<div class="main">

    <div class="topbar">

        <h1>
            Welcome, <?php echo e($user["full_name"]); ?>
        </h1>

        <p>
            Beneficiary Family Representative Dashboard
        </p>

    </div>


    <!-- =====================================================
         STATISTICS
    ====================================================== -->

    <div class="cards">

        <div class="card">

            <h3>Total Requests</h3>

            <div class="number">
                <?php echo $total_requests; ?>
            </div>

        </div>


        <div class="card">

            <h3>Pending Requests</h3>

            <div class="number">
                <?php echo $pending_requests; ?>
            </div>

        </div>


        <div class="card">

            <h3>Approved Requests</h3>

            <div class="number">
                <?php echo $approved_requests; ?>
            </div>

        </div>


        <div class="card">

            <h3>Rejected Requests</h3>

            <div class="number">
                <?php echo $rejected_requests; ?>
            </div>

        </div>


        <div class="card support-card">

            <h3>Support Received</h3>

            <div class="number">
                <?php echo number_format($total_support, 2); ?> RWF
            </div>

        </div>

    </div>


    <div class="grid">

        <!-- =================================================
             RECENT REQUESTS
        ================================================== -->

        <div class="panel">

            <h2>Recent Funeral Requests</h2>

            <?php if (count($recent_requests) > 0): ?>

                <table>

                    <thead>

                        <tr>
                            <th>Deceased</th>
                            <th>Relationship</th>
                            <th>Death Date</th>
                            <th>Status</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($recent_requests as $request): ?>

                            <tr>

                                <td>
                                    <?php echo e($request["deceased_name"]); ?>
                                </td>

                                <td>
                                    <?php echo e($request["relationship"] ?? "-"); ?>
                                </td>

                                <td>
                                    <?php echo e($request["death_date"] ?? "-"); ?>
                                </td>

                                <td>

                                    <?php
                                    $status = strtolower($request["status"]);
                                    ?>

                                    <span class="status <?php echo e($status); ?>">

                                        <?php echo e($request["status"]); ?>

                                    </span>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            <?php else: ?>

                <div class="empty">
                    No funeral requests have been submitted yet.
                </div>

            <?php endif; ?>

        </div>


        <!-- =================================================
             QUICK ACTIONS
        ================================================== -->

        <div class="panel">

            <h2>Quick Actions</h2>

            <div class="quick-actions">

                <a class="action" href="submit_request.php">
                    Submit Request
                </a>

                <a class="action" href="my_requests.php">
                    My Requests
                </a>

                <a class="action" href="support_received.php">
                    Support Received
                </a>

                <a class="action" href="family_information.php">
                    Family Information
                </a>

                <a class="action" href="notifications.php">
                    Notifications
                </a>

                <a class="action" href="profile.php">
                    My Profile
                </a>

            </div>

        </div>

    </div>


    <!-- =====================================================
         NOTIFICATIONS
    ====================================================== -->

    <div class="panel">

        <h2>
            Recent Notifications
        </h2>

        <?php if (count($recent_notifications) > 0): ?>

            <?php foreach ($recent_notifications as $notification): ?>

                <div class="notification">

                    <p>
                        <?php echo e($notification["message"]); ?>
                    </p>

                    <small>
                        <?php echo e($notification["created_at"]); ?>

                        &nbsp; | &nbsp;

                        <?php echo e($notification["status"]); ?>
                    </small>

                </div>

            <?php endforeach; ?>

        <?php else: ?>

            <div class="empty">
                No notifications available.
            </div>

        <?php endif; ?>

    </div>


    <!-- =====================================================
         FAMILY INFORMATION
    ====================================================== -->

    <div class="panel">

        <h2>My Family / Member Information</h2>

        <table>

            <tr>
                <th>Full Name</th>
                <td><?php echo e($user["full_name"]); ?></td>
            </tr>

            <tr>
                <th>Email</th>
                <td><?php echo e($user["email"]); ?></td>
            </tr>

            <tr>
                <th>Phone</th>
                <td><?php echo e($user["phone"] ?? "-"); ?></td>
            </tr>

            <tr>
                <th>Address</th>
                <td><?php echo e($user["address"] ?? "-"); ?></td>
            </tr>

            <tr>
                <th>Gender</th>
                <td><?php echo e($user["gender"] ?? "-"); ?></td>
            </tr>

            <tr>
                <th>Join Date</th>
                <td><?php echo e($user["join_date"] ?? "-"); ?></td>
            </tr>

        </table>

    </div>

</div>

</body>

</html>