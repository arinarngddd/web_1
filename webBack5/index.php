<?php
// index.php — Обработчик формы с сохранением данных в куки + генерация логина/пароля

require_once 'jwt.php';

// Сессия нужна только для однократной передачи учётных данных
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================================
// 1. НАСТРОЙКИ БД И КОНСТАНТЫ
// ============================================================================
$db_host = 'localhost';
$db_user = 'u82362';
$db_pass = '8237381';   
$db_name = 'u82362';

$allowed_languages = [
    'Pascal', 'C', 'C++', 'JavaScript', 'PHP', 'Python',
    'Java', 'Haskell', 'Clojure', 'Prolog', 'Scala', 'Go'
];
$allowed_genders = ['male', 'female'];

// ============================================================================
// 2. ИНИЦИАЛИЗАЦИЯ ПЕРЕМЕННЫХ
// ============================================================================
$form_data = [
    'fio'             => '',
    'phone'           => '',
    'email'           => '',
    'birthdate'       => '',
    'gender'          => '',
    'bio'             => '',
    'contract_agreed' => false,
    'languages'       => []
];
$errors  = [];
$success = false;
$new_credentials = null;

// ============================================================================
// 3. ЧТЕНИЕ КУКИ
// ============================================================================
if (isset($_COOKIE['form_data_persistent'])) {
    $saved = json_decode($_COOKIE['form_data_persistent'], true);
    if (is_array($saved)) {
        foreach ($form_data as $key => $default) {
            if (isset($saved[$key])) {
                $form_data[$key] = $saved[$key];
            }
        }
    }
}

if (isset($_COOKIE['form_errors_session'])) {
    $cookie_errors = json_decode($_COOKIE['form_errors_session'], true);
    if (is_array($cookie_errors)) {
        $errors = $cookie_errors;
    }
    setcookie('form_errors_session', '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

// ============================================================================
// 4. ПОДКЛЮЧЕНИЕ К БД
// ============================================================================
try {
    $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("DB Connection Error: " . $e->getMessage());
    die("Произошла ошибка при подключении к базе данных.");
}

// ============================================================================
// 5. HELPER: генерация случайной строки
// ============================================================================
function generate_random_string(int $length, string $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'): string {
    $result = '';
    $max    = strlen($chars) - 1;
    for ($i = 0; $i < $length; $i++) {
        $result .= $chars[random_int(0, $max)];
    }
    return $result;
}

// ============================================================================
// 6. ОБРАБОТКА ЗАПРОСОВ
// ============================================================================

// GET с ?success=1 — показ сохранённых учётных данных из сессии
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['success'])) {
    $success = true;
    // Читаем учётные данные из сессии (хранятся только до первого показа)
    if (!empty($_SESSION['new_credentials'])) {
        $new_credentials = $_SESSION['new_credentials'];
        unset($_SESSION['new_credentials']); // Показываем ОДИН раз
    }
}

// POST: обработка формы
elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // 5.1 Сбор данных из $_POST
    $form_data['fio']             = trim($_POST['fio'] ?? '');
    $form_data['phone']           = trim($_POST['phone'] ?? '');
    $form_data['email']           = trim($_POST['email'] ?? '');
    $form_data['birthdate']       = trim($_POST['birthdate'] ?? '');
    $form_data['gender']          = $_POST['gender'] ?? '';
    $form_data['bio']             = trim($_POST['bio'] ?? '');
    $form_data['contract_agreed'] = isset($_POST['contract']);
    $form_data['languages']       = $_POST['languages'] ?? [];

    // 5.2 Валидация
    if (empty($form_data['fio'])) {
        $errors['fio'] = 'ФИО обязательно для заполнения.';
    } elseif (!preg_match('/^[а-яА-ЯёЁa-zA-Z\s\-]+$/u', $form_data['fio'])) {
        $errors['fio'] = 'ФИО должно содержать только буквы, пробелы и дефис.';
    } elseif (strlen($form_data['fio']) > 450) {
        $errors['fio'] = 'ФИО не должно превышать 150 символов.';
    } elseif (strlen($form_data['fio']) < 2) {
        $errors['fio'] = 'ФИО должно содержать не менее 2 символов.';
    }

    if (empty($form_data['phone'])) {
        $errors['phone'] = 'Телефон обязателен.';
    } elseif (!preg_match('/^\+?\d{10,15}$/', $form_data['phone'])) {
        $errors['phone'] = 'Телефон должен содержать 10-15 цифр, можно + в начале.';
    }

    if (empty($form_data['email'])) {
        $errors['email'] = 'Email обязателен.';
    } elseif (!filter_var($form_data['email'], FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Некорректный формат email.';
    }

    if (empty($form_data['birthdate'])) {
        $errors['birthdate'] = 'Дата рождения обязательна.';
    } else {
        $date = DateTime::createFromFormat('Y-m-d', $form_data['birthdate']);
        if (!$date || $date->format('Y-m-d') !== $form_data['birthdate']) {
            $errors['birthdate'] = 'Некорректная дата. Формат: ГГГГ-ММ-ДД.';
        } else {
            $today = new DateTime('today');
            if ($date > $today) {
                $errors['birthdate'] = 'Дата рождения не может быть в будущем.';
            }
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
                $errors['languages'] = 'Выбран недопустимый язык.';
                break;
            }
        }
    }

    if (empty($form_data['bio'])) {
        $errors['bio'] = 'Биография обязательна.';
    } elseif (strlen($form_data['bio']) > 15000) {
        $errors['bio'] = 'Биография не должна превышать 5000 символов.';
    }

    if (!$form_data['contract_agreed']) {
        $errors['contract'] = 'Необходимо подтвердить ознакомление с контрактом.';
    }

    // 5.3 Ошибки → сохранить в куки и редирект
    if (!empty($errors)) {
        setcookie('form_errors_session', json_encode($errors), [
            'expires'  => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        setcookie('form_data_persistent', json_encode($form_data), [
            'expires'  => time() + 31536000,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }

    // 5.4 Нет ошибок → сохранение в БД
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Основная заявка
            $stmt = $pdo->prepare("
                INSERT INTO applications
                    (fio, phone, email, birthdate, gender, bio, contract_agreed)
                VALUES
                    (:fio, :phone, :email, :birthdate, :gender, :bio, :contract_agreed)
            ");
            $stmt->execute([
                ':fio'             => $form_data['fio'],
                ':phone'           => $form_data['phone'],
                ':email'           => $form_data['email'],
                ':birthdate'       => $form_data['birthdate'],
                ':gender'          => $form_data['gender'],
                ':bio'             => $form_data['bio'],
                ':contract_agreed' => $form_data['contract_agreed'] ? 1 : 0,
            ]);
            $application_id = $pdo->lastInsertId();

            // Языки
            $lang_map = [];
            $stmt = $pdo->query("SELECT id, name FROM programming_languages");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $lang_map[$row['name']] = $row['id'];
            }
            $stmt = $pdo->prepare("INSERT INTO application_languages (application_id, language_id) VALUES (?, ?)");
            foreach ($form_data['languages'] as $lang_name) {
                if (isset($lang_map[$lang_name])) {
                    $stmt->execute([$application_id, $lang_map[$lang_name]]);
                }
            }

            // ================================================================
            // Генерация логина и пароля
            // ================================================================
            $generated_login    = 'user_' . generate_random_string(6);
            $generated_password = generate_random_string(12, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%');
            $password_hash      = password_hash($generated_password, PASSWORD_BCRYPT);

            $stmt = $pdo->prepare("
                INSERT INTO application_credentials (application_id, login, password_hash)
                VALUES (:application_id, :login, :password_hash)
            ");
            $stmt->execute([
                ':application_id' => $application_id,
                ':login'          => $generated_login,
                ':password_hash'  => $password_hash,
            ]);
            // ================================================================

            $pdo->commit();

            // Сохраняем данные формы в постоянные куки
            setcookie('form_data_persistent', json_encode($form_data), [
                'expires'  => time() + 31536000,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            setcookie('form_errors_session', '', [
                'expires'  => time() - 3600,
                'path'     => '/',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            // Сохраняем учётные данные в сессии (для однократного показа)
            $_SESSION['new_credentials'] = [
                'login'    => $generated_login,
                'password' => $generated_password,
            ];

            header('Location: ' . $_SERVER['PHP_SELF'] . '?success=1');
            exit();

        } catch (Exception $e) {
            $pdo->rollBack();
            $errors['db'] = 'Ошибка БД: ' . $e->getMessage();
        }
    }
}

// ============================================================================
// 7. СПИСОК ЯЗЫКОВ ДЛЯ ФОРМЫ
// ============================================================================
$languages_from_db = [];
try {
    $stmt = $pdo->query("SELECT name FROM programming_languages ORDER BY name");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $languages_from_db[] = $row['name'];
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $languages_from_db = $allowed_languages;
}
if (empty($languages_from_db)) {
    $languages_from_db = $allowed_languages;
}

// ============================================================================
// 8. ПОКАЗ ФОРМЫ
// ============================================================================
include 'form.php';
