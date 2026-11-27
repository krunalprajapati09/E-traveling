<?php
session_start();
session_unset();   // सभी session variables हटाओ
session_destroy(); // session destroy करो

// Logout के बाद वापस login page पर redirect
header("Location: login.php");
exit();
?>
