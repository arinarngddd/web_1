<?php
// login.php — Авторизация пользователя через логин/пароль, выдача JWT

require_once 'jwt.php';

// ============================================================================
// БД
// ============================================================================
$db_host = 'localhost';
$db_user = 'u82362';
$db_pass = '8237381';   
$db_name = 'u82362';

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД.");
}

// ============================================================================
// Если уже авторизован — редирект
// ============================================================================
$existing = jwt_from_cookie();
if ($existing) {
    header('Location: edit.php');
    exit();
}

$error   = '';
$login   = '';

// ============================================================================
// POST: Проверка логина и пароля
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($login) || empty($password)) {
        $error = 'Введите логин и пароль.';
    } else {
        $stmt = $pdo->prepare("
            SELECT ac.application_id, ac.password_hash
            FROM application_credentials ac
            WHERE ac.login = :login
            LIMIT 1
        ");
        $stmt->execute([':login' => $login]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row && password_verify($password, $row['password_hash'])) {
            $token = jwt_create(['application_id' => (int)$row['application_id'], 'login' => $login]);
            jwt_set_cookie($token);
            header('Location: edit.php');
            exit();
        } else {
            $error = 'Неверный логин или пароль.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход | Лабораторная работа №4</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .login-box {
            max-width: 420px;
            margin: 60px auto;
            background: #fff;
            padding: 32px 36px;
            border-radius: 6px;
            border: 1px solid #ddd;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }
        .login-box h1 {
            margin-bottom: 24px;
        }
        .jwt-note {
            font-size: 0.82em;
            color: #888;
            text-align: center;
            margin-top: 14px;
        }
    </style>
</head>
<body>
<div class="container">
    <div class="login-box">
        <h1>🔐 Вход</h1>

        <?php if ($error): ?>
            <div class="errors"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php">
            <div class="form-group">
                <label for="login">Логин</label>
                <input type="text" id="login" name="login"
                       value="<?= htmlspecialchars($login) ?>"
                       autocomplete="username" required>
            </div>
            <div class="form-group">
                <label for="password">Пароль</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>
            <button type="submit" style="width:100%;padding:10px;">Войти</button>
        </form>

        <p class="jwt-note">Сессия действует 5 минут (JWT)</p>

        <div class="footer-links" style="margin-top:18px;">
            <a href="index.php">← На главную</a>
        </div>
    </div>
</div>
</body>
</html>
