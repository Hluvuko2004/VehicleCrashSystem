<?php
session_start();

// Destroy session to log out the ambulance
session_destroy();

// Redirect to the ambulance login page
header("Location: ambulance_login.php");
exit;
?>
<?php
session_start();

// Destroy session to log out the ambulance
session_destroy();

// Redirect to the ambulance login page
header("Location: ambulance_login.php");
exit;
?>
