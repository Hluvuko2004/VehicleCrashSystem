<?php
session_start();
session_unset();
session_destroy();
header("Location: emergency_login.php");
exit();
