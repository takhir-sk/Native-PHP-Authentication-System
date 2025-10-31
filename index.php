<?php
require_once 'config.php';

// Инициализация базы данных при первом обращении
$db = Database::getConnection();

if (isLoggedIn()) {
    redirect('profile.php');
}

$error = $_GET['error'] ?? '';
$message = $_GET['message'] ?? '';

// Получаем сохраненные данные из сессии или запроса
$saved_username = $_SESSION['saved_username'] ?? $_GET['username'] ?? '';
$saved_name = $_SESSION['saved_name'] ?? $_GET['name'] ?? '';
$saved_email = $_SESSION['saved_email'] ?? $_GET['email'] ?? '';
$saved_phone = $_SESSION['saved_phone'] ?? $_GET['phone'] ?? '';

// Очищаем сохраненные данные из сессии
unset($_SESSION['saved_username'], $_SESSION['saved_name'], $_SESSION['saved_email'], $_SESSION['saved_phone']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Система аутентификации</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            max-width: 400px; 
            margin: 50px auto; 
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            color: #333;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 15px;
        }
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #555;
        }
        input[type="text"],
        input[type="email"],
        input[type="password"],
        input[type="tel"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 16px;
        }
        input:focus {
            border-color: #007bff;
            outline: none;
            box-shadow: 0 0 5px rgba(0,123,255,0.3);
        }
        button {
            width: 100%;
            background: #007bff;
            color: white;
            padding: 12px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin-top: 10px;
        }
        button:hover {
            background: #0056b3;
        }
        .error {
            color: #dc3545;
            background: #f8d7da;
            padding: 10px;
            border-radius: 5px;
            margin: 15px 0;
            border: 1px solid #f5c6cb;
        }
        .success {
            color: #155724;
            background: #d4edda;
            padding: 10px;
            border-radius: 5px;
            margin: 15px 0;
            border: 1px solid #c3e6cb;
        }
        .tabs {
            display: flex;
            margin-bottom: 20px;
            border-bottom: 1px solid #ddd;
        }
        .tab {
            flex: 1;
            padding: 15px;
            text-align: center;
            cursor: pointer;
            background: #f8f9fa;
            border: 1px solid #ddd;
            border-bottom: none;
            margin-right: 5px;
            border-radius: 5px 5px 0 0;
        }
        .tab.active {
            background: white;
            border-bottom: 1px solid white;
            margin-bottom: -1px;
            font-weight: bold;
            color: #007bff;
        }
        .form {
            display: none;
        }
        .form.active {
            display: block;
        }
        #captcha-container {
            margin: 15px 0;
        }
        .phone-format {
            font-size: 12px;
            color: #666;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Система аутентификации</h1>
        
        <?php if ($error): ?>
            <div class="error"><?= escape($error) ?></div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="success"><?= escape($message) ?></div>
        <?php endif; ?>
        
        <div class="tabs">
            <div class="tab active" onclick="showForm('login')">Вход</div>
            <div class="tab" onclick="showForm('register')">Регистрация</div>
        </div>
        
        <!-- Форма авторизации -->
        <div id="login-form" class="form active">
            <form method="POST" action="auth.php">
                <input type="hidden" name="action" value="login">
                
                <div class="form-group">
                    <label>Логин, Email или Телефон:</label>
                    <input type="text" name="login" placeholder="Введите ваш логин, email или телефон" required>
                </div>
                
                <div class="form-group">
                    <label>Пароль:</label>
                    <input type="password" name="password" placeholder="Введите ваш пароль" required>
                </div>
                
                <div class="form-group">
                    <div id="captcha-container"></div>
                </div>
                
                <button type="submit">Войти в систему</button>
            </form>
        </div>
        
        <!-- Форма регистрации -->
        <div id="register-form" class="form">
            <form method="POST" action="auth.php">
                <input type="hidden" name="action" value="register">
                
                <div class="form-group">
                    <label>Логин:</label>
                    <input type="text" name="username" value="<?= escape($saved_username) ?>" placeholder="Придумайте уникальный логин" required>
                    <div class="phone-format">Только латинские буквы, цифры и подчеркивание. Минимум 3 символа.</div>
                </div>
                
                <div class="form-group">
                    <label>Имя:</label>
                    <input type="text" name="name" value="<?= escape($saved_name) ?>" placeholder="Ваше полное имя" required>
                    <div class="phone-format">Минимум 2 символа.</div>
                </div>
                
                <div class="form-group">
                    <label>Email:</label>
                    <input type="email" name="email" value="<?= escape($saved_email) ?>" placeholder="example@mail.com" required>
                </div>
                
                <div class="form-group">
                    <label>Телефон:</label>
                    <input type="tel" name="phone" value="<?= escape($saved_phone) ?>" placeholder="79991234567" required>
                    <div class="phone-format">Только цифры, можно с плюсом в начале. Минимум 10 цифр.</div>
                </div>
                
                <div class="form-group">
                    <label>Пароль:</label>
                    <input type="password" name="password" placeholder="Минимум 6 символов" required>
                </div>
                
                <div class="form-group">
                    <label>Повторите пароль:</label>
                    <input type="password" name="confirm_password" placeholder="Повторите ваш пароль" required>
                </div>
                
                <button type="submit">Зарегистрироваться</button>
            </form>
        </div>
    </div>

    <script src="https://smartcaptcha.yandexcloud.net/captcha.js" defer></script>
    <script>
        function showForm(formType) {
            // Переключаем табы
            document.querySelectorAll('.tab').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.form').forEach(form => form.classList.remove('active'));
            
            // Активируем выбранный таб и форму
            document.querySelector(`.tab:nth-child(${formType === 'login' ? 1 : 2})`).classList.add('active');
            document.getElementById(`${formType}-form`).classList.add('active');
        }

        // Если есть ошибка, показываем форму регистрации
        <?php if ($error && ($saved_username || $saved_name || $saved_email || $saved_phone)): ?>
        document.addEventListener('DOMContentLoaded', function() {
            showForm('register');
        });
        <?php endif; ?>
        
        // Инициализация капчи
        document.addEventListener('DOMContentLoaded', function() {
            if (document.getElementById('captcha-container')) {
                new window.smartCaptcha({
                    sitekey: '<?= Config::get('YANDEX_SMARTCAPTCHA_CLIENT_KEY') ?>',
                    container: 'captcha-container'
                });
            }
        });
    </script>
</body>
</html>