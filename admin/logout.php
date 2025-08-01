<?php
// Start session to manage session data
session_start();

// Destroy all session data to log out the user
session_unset();
session_destroy();

// Redirect the user to the login page
header("Location: admin_login.php"); // Change this URL if necessary for other types of users
exit;
?>
