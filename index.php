<?php
require __DIR__ . '/bootstrap.php';
header('Location: ' . (current_customer() ? 'home.php' : 'login.php'));
exit;