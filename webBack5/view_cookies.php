<?php
// view_cookies.php - Просмотр сохранённых куки формы
// Безопасный просмотр без выполнения кода

// Проверяем, есть ли наши куки
$has_form_cookies = isset($_COOKIE['form_data_persistent']) || isset($_COOKIE['form_errors_session']);

// Функция безопасного декодирования и форматирования
function formatCookieValue($value) {
    $decoded = json_decode($value, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        return htmlspecialchars(print_r($decoded, true));
    }
    return htmlspecialchars($value);
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Просмотр куки | Лабораторная работа №4</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8f9fa;
            padding: 20px;
            line-height: 1.5;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #fff;
            border-radius: 8px;
            padding: 24px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.1);
        }
        h1 {
            margin: 0 0 20px;
            color: #333;
            font-size: 1.5rem;
        }
        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #007bff;
            text-decoration: none;
        }
        .back-link:hover { text-decoration: underline; }
        
        .cookie-card {
            border: 1px solid #e0e0e0;
            border-radius: 6px;
            margin-bottom: 16px;
            overflow: hidden;
        }
        .cookie-header {
            background: #f1f3f5;
            padding: 12px 16px;
            font-weight: 600;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .cookie-name { color: #495057; }
        .cookie-meta {
            font-size: 0.85em;
            color: #6c757d;
        }
        .cookie-body {
            padding: 16px;
            background: #fafafa;
            overflow-x: auto;
        }
        .cookie-body pre {
            margin: 0;
            white-space: pre-wrap;
            word-break: break-word;
            font-family: 'Consolas', 'Monaco', monospace;
            font-size: 0.9em;
            color: #212529;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .empty-state svg {
            width: 64px;
            height: 64px;
            margin-bottom: 16px;
            opacity: 0.5;
        }
        .actions {
            margin-top: 24px;
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }
        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 4px;
            font-size: 0.95rem;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-primary {
            background: #007bff;
            color: #fff;
        }
        .btn-primary:hover { background: #0056b3; }
        .btn-danger {
            background: #dc3545;
            color: #fff;
        }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary {
            background: #6c757d;
            color: #fff;
        }
        .btn-secondary:hover { background: #5a6268; }
        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            border-radius: 4px;
            padding: 12px 16px;
            margin-bottom: 20px;
            color: #856404;
            font-size: 0.95rem;
        }
    </style>
</head>
<body>
<div class="container">
    <a href="index.php" class="back-link">← Вернуться к форме</a>
    <h1>Сохранённые куки формы</h1>

    <?php if (!$has_form_cookies): ?>
        <div class="empty-state">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm0 18c-4.41 0-8-3.59-8-8s3.59-8 8-8 8 3.59 8 8-3.59 8-8 8z"/>
                <path d="M12 6v6l4 2"/>
            </svg>
            <p><strong>Куки не найдены</strong></p>
            <p>Заполните форму и отправьте её с ошибками, чтобы данные сохранились в куки.</p>
        </div>
    <?php else: ?>
        <div class="warning">
            ⚠️ Данные в куки хранятся в закодированном виде (JSON). 
            Здесь они показаны в читаемом формате для отладки.
        </div>

        <?php if (isset($_COOKIE['form_data_persistent'])): ?>
            <div class="cookie-card">
                <div class="cookie-header">
                    <span class="cookie-name">form_data_persistent</span>
                    <span class="cookie-meta">Постоянные данные (1 год)</span>
                </div>
                <div class="cookie-body">
                    <pre><?= formatCookieValue($_COOKIE['form_data_persistent']) ?></pre>
                </div>
            </div>
        <?php endif; ?>

        <?php if (isset($_COOKIE['form_errors_session'])): ?>
            <div class="cookie-card">
                <div class="cookie-header">
                    <span class="cookie-name">form_errors_session</span>
                    <span class="cookie-meta">Ошибки сессии (до перезагрузки)</span>
                </div>
                <div class="cookie-body">
                    <pre><?= formatCookieValue($_COOKIE['form_errors_session']) ?></pre>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="actions">
        <a href="index.php" class="btn btn-primary">Вернуться к форме</a>
        <a href="view.php" class="btn btn-secondary">Посмотреть заявки</a>
    </div>
</div>
</body>
</html>