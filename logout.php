<?php
require_once 'config/database.php';

// Destroy all session data
session_unset();
session_destroy();

// Redirect to homepage with logout message
header('Location: index.php?logged_out=1');
exit();
?>