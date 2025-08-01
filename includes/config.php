<?php
//time zone
date_default_timezone_set('Asia/Kolkata');
//database connection
$con=mysqli_connect("pdb1052.awardspace.net","4360887_cbp","CALVIN4@l2002","4360887_cbp");
if(mysqli_connect_errno()){
echo "Connection Fail".mysqli_connect_error();
}

  ?>