<?php
session_start();

include 'db_connect.php';

unset($_SESSION['user_id']);
unset($_SESSION['isLoggedIn']);
unset($_SESSION['session_id']); 

header('Location: index.php?logout=1');
exit;
?>