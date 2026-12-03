<?php
// logout.php - ends the manager session
/*
filename: logout.php

author: Nguyen Tri Dung (SWH02925)

created: 27/11/2026

last modified: 03/12/2026

description: Ends the manager session (clears data, deletes the cookie, destroys the session)
and returns to login.php.
*/
session_start();

// Remove all session data
$_SESSION = [];

// Delete the session cookie in the browser
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

// Destroy the session on the server
session_destroy();

header('Location: login.php?logged_out=1');
exit;