<?php

function createNotification($conn, $user_id, $message)
{
    $user_id = (int) $user_id;

    $stmt = $conn->prepare(
        "INSERT INTO notifications
        (user_id, message, status)
        VALUES (?, ?, 'Unread')"
    );

    if (!$stmt) {
        return false;
    }

    $stmt->bind_param(
        "is",
        $user_id,
        $message
    );

    $success = $stmt->execute();

    $stmt->close();

    return $success;
}


/*
|--------------------------------------------------------------------------
| Create Global Notification
|--------------------------------------------------------------------------
| Iyi function ishyira notification kuri users bose bafite account active.
| Buri muntu agira notification ye bwite kugira ngo ashobore kuyisoma
| atagize icyo ahindura ku bandi.
*/

function createGlobalNotification($conn, $message)
{
    $message = trim($message);

    if ($message === '') {
        return false;
    }

    $users = $conn->query(
        "SELECT user_id
         FROM users
         WHERE status = 'Active'"
    );

    if (!$users) {
        return false;
    }

    $stmt = $conn->prepare(
        "INSERT INTO notifications
        (user_id, message, status)
        VALUES (?, ?, 'Unread')"
    );

    if (!$stmt) {
        return false;
    }

    $success = true;

    while ($user = $users->fetch_assoc()) {

        $user_id = (int) $user['user_id'];

        $stmt->bind_param(
            "is",
            $user_id,
            $message
        );

        if (!$stmt->execute()) {
            $success = false;
        }
    }

    $stmt->close();

    return $success;
}