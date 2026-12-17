
<?php
require_once __DIR__ . '/includes/functions.php';

unset($_SESSION['customer']);

session_regenerate_id(true);

flash('success', 'You have been logged out.');

redirect('index.php');
?>
