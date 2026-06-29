<?php
// logout.php — Выход: удаляем JWT-куки и редиректим на главную

require_once 'jwt.php';
jwt_clear_cookie();
header('Location: index.php');
exit();
