<?php
require_once '../config/functions.php';

// Destroy session
session_destroy();

// Redirect to home page
header('Location: ../index.php');
exit();
?>