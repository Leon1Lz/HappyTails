<?php
session_start();

// Clear all session variables
session_unset();

// Destroy the session
session_destroy();

// Redirect to login with a success flag
header("Location: login.php?logout=success");
exit();
?>
