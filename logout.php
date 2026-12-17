
<?php

require_once __DIR__ . '/../includes/functions.php';

unset($_SESSION['admin']);

session_regenerate_id(true);

flash('success', 'Administrator logged out successfully.');

redirect('login.php');
