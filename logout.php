
<?php
require_once __DIR__ . '/config/auth.php';

hapusSessionLogin();

header('Location: /tokoku/login.php');
exit;
