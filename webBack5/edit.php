<?php
// edit.php — Редактирование заявки (доступно только после авторизации через JWT)

require_once 'jwt.php';

// ============================================================================
// Проверка JWT
// ============================================================================
$jwt_payload = jwt_from_cookie();
if (!$jwt_payload) {
    header('Location: login.php');
    exit();
}

$application_id = (int)$jwt_payload['application_id'];
$jwt_login      = $jwt_payload['login'];

// ============================================================================
// БД
// ============================================================================
$db_host = 'localhost';
$db_user = 'u82362';
$db_pass = '8237381';   
$db_name = 'u82362';

$allowed_languages = [
    'Pascal','C','C++','JavaScript','PHP','Python',
    'Java','Haskell','Clojure','Prolog','Scala','Go'
];
$allowed_genders = ['male', 'female'];

try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Ошибка подключения к БД.");
}

// ============================================================================
// Загрузка текущих данных заявки
// ============================================================================
function load_application(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare("SELECT * FROM applications WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $id]);
    $app = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$app) return null;

    // Загружаем языки
    $stmt2 = $pdo->prepare("
        SELECT pl.name
        FROM application_languages al
        JOIN programming_languages pl ON pl.id = al.language_id
        WHERE al.application_id = :id
    ");
    $stmt2->execute([':id' => $id]);
    $app['languages'] = $stmt2->fetchAll(PDO::FETCH_COLUMN);
    $app['contract_agreed'] = (bool)$app['contract_agreed'];
    return $app;
}

$errors  = [];
$success = false;

// ============================================================================
// POST: Обновление данных
// ============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Повторная проверка JWT (может истечь за время заполнения формы)
    $jwt_payload = jwt_from_cookie();
    if (!$jwt_payload) {
        header('Location: login.php?expired=1');
        exit();
    }

    $form_data = [
        'fio'              => trim($_POST['fio'] ?? ''),
        'phone'            => trim($_POST['phone'] ?? ''),
        'email'            => trim($_POST['email'] ?? ''),
        'birthdate'        => trim($_POST['birthdate'] ?? ''),
        'gender'           => $_POST['gender'] ?? '',
        'bio'              => trim($_POST['bio'] ?? ''),
        'contract_agreed'  => isset($_POST['contract']),
        'languages'        => $_POST['languages'] ?? [],
    ];

    // --- Валидация ---
    if (empty($form_data['fio'])) {
        $errors['fio'] = 'ФИО обязательно.';
    } elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s\-]+$/u', $form_data['fio'])) {
        $errors['fio'] = 'ФИО: только буквы, пробелы, дефис.';
    } elseif (strlen($form_data['fio']) > 450) {
        $errors['fio'] = 'ФИО не более 150 символов.';
    }

    if (empty($form_data['phone'])) {
        $errors['phone'] = 'Телефон обязателен.';
    } elseif (!preg_match('/^\+?\d{10,15}$/', $form_data['phone'])) {
        $errors['phone'] = 'Телефон: 10–15 цифр, можно + в начале.';
    }

    if (empty($form_data['email'])) {
        $errors['email'] = 'Email обязателен.';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный email.';
    }

    if (empty($form_data['birthdate'])) {
        $errors['birthdate'] = 'Дата рождения обязательна.';
    } else {
        $date = DateTime::createFromFormat('Y-m-d', $form_data['birthdate']);
        if (!$date || $date->format('Y-m-d') !== $form_data['birthdate']) {
            $errors['birthdate'] = 'Некорректная дата.';
        } elseif ($date > new DateTime('today')) {
            $errors['birthdate'] = 'Дата не может быть в будущем.';
        }
    }

    if (empty($form_data['gender'])) {
        $errors['gender'] = 'Выберите пол.';
    } elseif (!in_array($form_data['gender'], $allowed_genders)) {
        $errors['gender'] = 'Недопустимое значение пола.';
    }

    if (empty($form_data['languages'])) {
        $errors['languages'] = 'Выберите хотя бы один язык.';
    } else {
        foreach ($form_data['languages'] as $lang) {
            if (!in_array($lang, $allowed_languages)) {
                $errors['languages'] = 'Недопустимый язык: ' . htmlspecialchars($lang);
                break;
            }
        }
    }

    if (empty($form_data['bio'])) {
        $errors['bio'] = 'Биография обязательна.';
    } elseif (strlen($form_data['bio']) > 15000) {
        $errors['bio'] = 'Биография не более 5000 символов.';
    }

    if (!$form_data['contract_agreed']) {
        $errors['contract'] = 'Необходимо подтвердить ознакомление с контрактом.';
    }

    // --- Сохранение ---
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            $stmt = $pdo->prepare("
                UPDATE applications
                SET fio=:fio, phone=:phone, email=:email,
                    birthdate=:birthdate, gender=:gender,
                    bio=:bio, contract_agreed=:contract_agreed
                WHERE id=:id
            ");
            $stmt->execute([
                ':fio'             => $form_data['fio'],
                ':phone'           => $form_data['phone'],
                ':email'           => $form_data['email'],
                ':birthdate'       => $form_data['birthdate'],
                ':gender'          => $form_data['gender'],
                ':bio'             => $form_data['bio'],
                ':contract_agreed' => $form_data['contract_agreed'] ? 1 : 0,
                ':id'              => $application_id,
            ]);

            // Обновляем языки
            $pdo->prepare("DELETE FROM application_languages WHERE application_id = ?")->execute([$application_id]);

            $lang_map = [];
            $stmt2 = $pdo->query("SELECT id, name FROM programming_languages");
            while ($row = $stmt2->fetch(PDO::FETCH_ASSOC)) {
                $lang_map[$row['name']] = $row['id'];
            }
            $ins = $pdo->prepare("INSERT INTO application_languages (application_id, language_id) VALUES (?, ?)");
            foreach ($form_data['languages'] as $lang_name) {
                if (isset($lang_map[$lang_name])) {
                    $ins->execute([$application_id, $lang_map[$lang_name]]);
                }
            }

            $pdo->commit();

            // Обновляем JWT (продлеваем на 5 минут)
            $new_token = jwt_create(['application_id' => $application_id, 'login' => $jwt_login]);
            jwt_set_cookie($new_token);

            $success = true;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['db'] = 'Ошибка БД: ' . $e->getMessage();
        }
    }
}

// ============================================================================
// Загрузка данных для отображения
// ============================================================================
$app = load_application($pdo, $application_id);
if (!$app) {
    die("Заявка не найдена.");
}

// После успешного обновления перечитываем данные
if ($success) {
    $app = load_application($pdo, $application_id);
}

// Для формы берём данные из заявки (или из POST при ошибках)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($errors)) {
    $form_data_display = $form_data ?? [];
} else {
    $form_data_display = $app;
}

// Получаем языки для селекта
$languages_from_db = [];
try {
    $stmt = $pdo->query("SELECT name FROM programming_languages ORDER BY name");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $languages_from_db[] = $row['name'];
    }
} catch (PDOException $e) {
    $languages_from_db = $allowed_languages;
}
if (empty($languages_from_db)) $languages_from_db = $allowed_languages;

$gender_labels = ['male' => 'Мужской', 'female' => 'Женский'];
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Редактирование заявки | Лабораторная работа №4</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-group.error input,
        .form-group.error textarea,
        .form-group.error select {
            border: 2px solid #dc3545 !important;
            background-color: #fff5f5;
        }
        .field-error {
            color: #dc3545;
            font-size: 0.85em;
            font-weight: 500;
            display: block;
            margin-top: 4px;
        }
        .user-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #f0f4ff;
            border: 1px solid #c5d0f0;
            border-radius: 4px;
            padding: 10px 16px;
            margin-bottom: 22px;
            font-size: 0.95em;
        }
        .user-bar .logout-btn {
            background: #dc3545;
            color: #fff;
            border: none;
            padding: 5px 14px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9em;
        }
        .user-bar .logout-btn:hover { background: #b52a37; }
        .jwt-timer {
            font-size: 0.8em;
            color: #888;
            margin-left: 10px;
        }
        .info-card {
            background: #f9f9f9;
            border: 1px solid #eee;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 22px;
        }
        .info-card table { width: 100%; border-collapse: collapse; }
        .info-card td { padding: 5px 8px; font-size: 0.95em; }
        .info-card td:first-child { font-weight: bold; width: 160px; color: #555; }
    </style>
</head>
<body>
<div class="container">

    <!-- Панель пользователя -->
    <div class="user-bar">
        <span>👤 Вы вошли как: <strong><?= htmlspecialchars($jwt_login) ?></strong>
            <span class="jwt-timer" id="jwt-timer"></span>
        </span>
        <a href="logout.php" class="logout-btn">Выйти</a>
    </div>

    <h1>✏️ Редактирование заявки #<?= $application_id ?></h1>

    <?php if ($success): ?>
        <div class="success">✅ Данные успешно обновлены!</div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <strong>Исправьте ошибки:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Текущие данные заявки (для наглядности) -->
    <div class="info-card">
        <strong>Текущие данные в базе:</strong>
        <table>
            <tr><td>ФИО:</td><td><?= htmlspecialchars($app['fio']) ?></td></tr>
            <tr><td>Телефон:</td><td><?= htmlspecialchars($app['phone']) ?></td></tr>
            <tr><td>Email:</td><td><?= htmlspecialchars($app['email']) ?></td></tr>
            <tr><td>Дата рождения:</td><td><?= htmlspecialchars($app['birthdate']) ?></td></tr>
            <tr><td>Пол:</td><td><?= htmlspecialchars($gender_labels[$app['gender']] ?? $app['gender']) ?></td></tr>
            <tr><td>Языки:</td><td><?= htmlspecialchars(implode(', ', $app['languages'])) ?></td></tr>
            <tr><td>Биография:</td><td><?= nl2br(htmlspecialchars(substr($app['bio'], 0, 200))) ?><?= strlen($app['bio']) > 200 ? '…' : '' ?></td></tr>
            <tr><td>Отправлено:</td><td><?= htmlspecialchars($app['created_at']) ?></td></tr>
        </table>
    </div>

    <h2>Изменить данные</h2>

    <form method="post" action="edit.php">

        <!-- ФИО -->
        <div class="form-group <?= isset($errors['fio']) ? 'error' : '' ?>">
            <label for="fio">ФИО *</label>
            <input type="text" id="fio" name="fio"
                   value="<?= htmlspecialchars($form_data_display['fio'] ?? '') ?>" required>
            <?php if (isset($errors['fio'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['fio']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Телефон -->
        <div class="form-group <?= isset($errors['phone']) ? 'error' : '' ?>">
            <label for="phone">Телефон *</label>
            <input type="tel" id="phone" name="phone"
                   value="<?= htmlspecialchars($form_data_display['phone'] ?? '') ?>" required>
            <?php if (isset($errors['phone'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['phone']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Email -->
        <div class="form-group <?= isset($errors['email']) ? 'error' : '' ?>">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($form_data_display['email'] ?? '') ?>" required>
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Дата рождения -->
        <div class="form-group <?= isset($errors['birthdate']) ? 'error' : '' ?>">
            <label for="birthdate">Дата рождения *</label>
            <input type="date" id="birthdate" name="birthdate"
                   value="<?= htmlspecialchars($form_data_display['birthdate'] ?? '') ?>" required>
            <?php if (isset($errors['birthdate'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['birthdate']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Пол -->
        <div class="form-group <?= isset($errors['gender']) ? 'error' : '' ?>">
            <label>Пол *</label>
            <div class="radio-group">
                <label>
                    <input type="radio" name="gender" value="male"
                           <?= ($form_data_display['gender'] ?? '') === 'male' ? 'checked' : '' ?> required>
                    Мужской
                </label>
                <label>
                    <input type="radio" name="gender" value="female"
                           <?= ($form_data_display['gender'] ?? '') === 'female' ? 'checked' : '' ?>>
                    Женский
                </label>
            </div>
            <?php if (isset($errors['gender'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['gender']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Языки -->
        <div class="form-group <?= isset($errors['languages']) ? 'error' : '' ?>">
            <label for="languages">Любимые языки программирования *</label>
            <select id="languages" name="languages[]" multiple size="6" required>
                <?php foreach ($languages_from_db as $lang): ?>
                    <option value="<?= htmlspecialchars($lang) ?>"
                        <?= in_array($lang, $form_data_display['languages'] ?? []) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small style="color:#888;">Удерживайте Ctrl/Cmd для выбора нескольких</small>
            <?php if (isset($errors['languages'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['languages']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Биография -->
        <div class="form-group <?= isset($errors['bio']) ? 'error' : '' ?>">
            <label for="bio">Биография *</label>
            <textarea id="bio" name="bio" rows="6"
                      maxlength="5000"><?= htmlspecialchars($form_data_display['bio'] ?? '') ?></textarea>
            <?php if (isset($errors['bio'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['bio']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Контракт -->
        <div class="form-group checkbox <?= isset($errors['contract']) ? 'error' : '' ?>">
            <label>
                <input type="checkbox" name="contract" value="1"
                       <?= !empty($form_data_display['contract_agreed']) ? 'checked' : '' ?>>
                Я ознакомлен(а) с контрактом *
            </label>
            <?php if (isset($errors['contract'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['contract']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">💾 Сохранить изменения</button>
    </form>

    <div class="footer-links">
        <a href="index.php">← На главную</a>
        <a href="view.php">Просмотр заявок</a>
    </div>
</div>

<script>
// Таймер обратного отсчёта JWT (5 минут от последнего действия)
(function() {
    var exp = <?= time() + JWT_TTL ?>;
    var el = document.getElementById('jwt-timer');
    function update() {
        var left = exp - Math.floor(Date.now() / 1000);
        if (left <= 0) {
            el.textContent = ' — сессия истекла, войдите снова';
            el.style.color = '#dc3545';
            return;
        }
        var m = Math.floor(left / 60), s = left % 60;
        el.textContent = ' (сессия: ' + m + ':' + (s < 10 ? '0' : '') + s + ')';
        setTimeout(update, 1000);
    }
    update();
})();
</script>
</body>
</html>
