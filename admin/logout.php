<?php
// admin/logout.php
// This script logs the admin out.

require_once '../config/session_helper.php';

mgu_require_session();

// Unset all of the session variables.
$_SESSION = array();

// Destroy the session.
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
}
session_destroy();

// Redirect to login page.
echo "<script>try{localStorage.setItem('mgu_admin_session_changed', Date.now().toString());}catch(e){}</script>";
header("location: login.php");
exit;
?>
