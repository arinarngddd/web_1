<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Анкета | Лабораторная работа №4</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .form-group.error input,
        .form-group.error textarea,
        .form-group.error select,
        .form-group.error .radio-group {
            border: 2px solid #dc3545 !important;
            background-color: #fff5f5;
        }
        .field-error {
            color: #dc3545;
            font-size: 0.85em;
            font-weight: 500;
            display: block;
            margin-top: 4px;
            margin-bottom: 8px;
        }
        .errors {
            background: #fff5f5;
            border: 1px solid #dc3545;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 20px;
        }
        .errors ul {
            margin: 0;
            padding-left: 20px;
            color: #dc3545;
        }
        .success {
            background: #d4edda;
            border: 1px solid #c3e6cb;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #155724;
        }

        /* Блок с учётными данными */
        .credentials-box {
            background: #fff8e1;
            border: 2px solid #ffc107;
            border-radius: 6px;
            padding: 18px 22px;
            margin-bottom: 22px;
        }
        .credentials-box h3 {
            margin: 0 0 12px 0;
            font-size: 1.05em;
            color: #856404;
        }
        .credentials-box .cred-row {
            display: flex;
            align-items: center;
            margin-bottom: 8px;
            gap: 10px;
        }
        .credentials-box .cred-label {
            font-weight: bold;
            min-width: 80px;
            color: #555;
        }
        .credentials-box .cred-value {
            font-family: monospace;
            font-size: 1.1em;
            background: #fff;
            border: 1px solid #ddd;
            padding: 4px 10px;
            border-radius: 4px;
            letter-spacing: 0.03em;
            user-select: all;
        }
        .credentials-box .cred-note {
            font-size: 0.82em;
            color: #856404;
            margin-top: 10px;
            border-top: 1px dashed #ffc107;
            padding-top: 8px;
        }
        .credentials-box .login-link {
            display: inline-block;
            margin-top: 10px;
            background: #0066cc;
            color: #fff;
            padding: 6px 16px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 0.95em;
        }
        .credentials-box .login-link:hover { background: #0055aa; }
    </style>
</head>
<body>
<div class="container">
    <h1>Анкета</h1>

    <?php if ($success): ?>
        <div class="success">✅ Анкета успешно отправлена!</div>
    <?php endif; ?>

    <?php if ($success && !empty($new_credentials)): ?>
        <div class="credentials-box">
            <h3>🔑 Ваши учётные данные для входа</h3>
            <div class="cred-row">
                <span class="cred-label">Логин:</span>
                <span class="cred-value" id="cred-login"><?= htmlspecialchars($new_credentials['login']) ?></span>
            </div>
            <div class="cred-row">
                <span class="cred-label">Пароль:</span>
                <span class="cred-value" id="cred-password"><?= htmlspecialchars($new_credentials['password']) ?></span>
            </div>
            <div class="cred-note">
                ⚠️ Сохраните эти данные — пароль отображается <strong>только один раз</strong>.<br>
                Используйте их для входа и редактирования своей заявки.
            </div>
            <a href="login.php" class="login-link">→ Перейти к входу</a>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="errors">
            <strong>Исправьте ошибки:</strong>
            <ul>
                <?php foreach ($errors as $field => $error): ?>
                    <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php">
        <!-- ФИО -->
        <div class="form-group <?= isset($errors['fio']) ? 'error' : '' ?>">
            <label for="fio">ФИО *</label>
            <input type="text" id="fio" name="fio"
                   value="<?= htmlspecialchars($form_data['fio']) ?>"
                   required
                   pattern="[а-яА-ЯёЁa-zA-Z\s\-]+"
                   title="Только буквы, пробелы и дефис">
            <?php if (isset($errors['fio'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['fio']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Телефон -->
        <div class="form-group <?= isset($errors['phone']) ? 'error' : '' ?>">
            <label for="phone">Телефон *</label>
            <input type="tel" id="phone" name="phone"
                   value="<?= htmlspecialchars($form_data['phone']) ?>"
                   required
                   pattern="\+?\d{10,15}"
                   title="10-15 цифр, можно + в начале">
            <?php if (isset($errors['phone'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['phone']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Email -->
        <div class="form-group <?= isset($errors['email']) ? 'error' : '' ?>">
            <label for="email">E-mail *</label>
            <input type="email" id="email" name="email"
                   value="<?= htmlspecialchars($form_data['email']) ?>"
                   required>
            <?php if (isset($errors['email'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Дата рождения -->
        <div class="form-group <?= isset($errors['birthdate']) ? 'error' : '' ?>">
            <label for="birthdate">Дата рождения *</label>
            <input type="date" id="birthdate" name="birthdate"
                   value="<?= htmlspecialchars($form_data['birthdate']) ?>"
                   required>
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
                           <?= $form_data['gender'] === 'male' ? 'checked' : '' ?> required>
                    Мужской
                </label>
                <label>
                    <input type="radio" name="gender" value="female"
                           <?= $form_data['gender'] === 'female' ? 'checked' : '' ?>>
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
                            <?= in_array($lang, $form_data['languages']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($lang) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['languages'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['languages']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Биография -->
        <div class="form-group <?= isset($errors['bio']) ? 'error' : '' ?>">
            <label for="bio">Биография</label>
            <textarea id="bio" name="bio" rows="6"
                      maxlength="5000"><?= htmlspecialchars($form_data['bio']) ?></textarea>
            <?php if (isset($errors['bio'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['bio']) ?></span>
            <?php endif; ?>
        </div>

        <!-- Чекбокс контракта -->
        <div class="form-group checkbox <?= isset($errors['contract']) ? 'error' : '' ?>">
            <label>
                <input type="checkbox" name="contract" value="1"
                       <?= $form_data['contract_agreed'] ? 'checked' : '' ?>>
                Я ознакомлен(а) с контрактом *
            </label>
            <?php if (isset($errors['contract'])): ?>
                <span class="field-error"><?= htmlspecialchars($errors['contract']) ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">Сохранить</button>
    </form>

    <div class="footer-links">
        <a href="view.php">Посмотреть заявки</a>
        <a href="view_cookies.php" class="cookie-view-btn" title="Посмотреть сохранённые данные в куки">Просмотреть куки</a>
        <a href="login.php">Войти / Редактировать заявку</a>
    </div>
</div>
</body>
</html>