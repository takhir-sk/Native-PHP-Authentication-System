<?php
require_once 'config.php';
require_once 'User.php';

requireAuth(); // Только для авторизованных

$user = new User();
$currentUser = $user->getUserById($_SESSION['user_id']);
$error = '';
$message = '';

// Обработка формы обновления профиля
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $username = trim($_POST['username']);
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $password = $_POST['password'] ?: null;
    $confirm_password = $_POST['confirm_password'] ?: null;

    // Проверка паролей
    if ($password && $password !== $confirm_password) {
        $error = "Пароли не совпадают";
    } else {
        try {
            if ($user->updateProfile($_SESSION['user_id'], $username, $name, $email, $phone, $password)) {
                $message = "Профиль успешно обновлен";
                $currentUser = $user->getUserById($_SESSION['user_id']); // Обновляем данные
            }
        } catch (Exception $e) {
            $error = $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Профиль пользователя</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            max-width: 500px; 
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
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            border-bottom: 1px solid #eee;
            padding-bottom: 15px;
        }
        .form-group {
            margin-bottom: 20px;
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
            background: #007bff;
            color: white;
            padding: 12px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
        }
        button:hover {
            background: #0056b3;
        }
        .error {
            color: #dc3545;
            background: #f8d7da;
            padding: 12px;
            border-radius: 5px;
            margin: 15px 0;
            border: 1px solid #f5c6cb;
        }
        .success {
            color: #155724;
            background: #d4edda;
            padding: 12px;
            border-radius: 5px;
            margin: 15px 0;
            border: 1px solid #c3e6cb;
        }
        .logout-btn {
            background: #6c757d;
            color: white;
            padding: 8px 15px;
            text-decoration: none;
            border-radius: 5px;
            font-size: 14px;
        }
        .logout-btn:hover {
            background: #545b62;
        }
        .user-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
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
        <div class="header">
            <h1>Профиль пользователя</h1>
            <a href="auth.php?action=logout" class="logout-btn">Выйти</a>
        </div>

        <?php if ($error): ?>
            <div class="error"><?= escape($error) ?></div>
        <?php endif; ?>
        
        <?php if ($message): ?>
            <div class="success"><?= escape($message) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="action" value="update">
            
            <div class="form-group">
                <label>Логин:</label>
                <input type="text" name="username" value="<?= escape($currentUser['username']) ?>" placeholder="Логин" required>
                <div class="phone-format">Только латинские буквы, цифры и подчеркивание. Минимум 3 символа.</div>
            </div>
            
            <div class="form-group">
                <label>Имя:</label>
                <input type="text" name="name" value="<?= escape($currentUser['name']) ?>" placeholder="Имя" required>
                <div class="phone-format">Минимум 2 символа.</div>
            </div>
            
            <div class="form-group">
                <label>Email:</label>
                <input type="email" name="email" value="<?= escape($currentUser['email']) ?>" placeholder="Email" required>
            </div>
            
            <div class="form-group">
                <label>Телефон:</label>
                <input type="tel" name="phone" value="<?= escape($currentUser['phone']) ?>" placeholder="Телефон" required>
                <div class="phone-format">Только цифры, можно с плюсом в начале. Минимум 10 цифр.</div>
            </div>
            
            <div class="form-group">
                <label>Новый пароль (оставьте пустым чтобы не менять):</label>
                <input type="password" name="password" placeholder="Новый пароль">
            </div>
            
            <div class="form-group">
                <label>Повторите новый пароль:</label>
                <input type="password" name="confirm_password" placeholder="Повторите новый пароль">
            </div>
            
            <button type="submit">Обновить профиль</button>
        </form>

        <div class="user-info">
            <p><strong>Дата регистрации:</strong> <?= escape($currentUser['created_at']) ?></p>
            <p><strong>ID пользователя:</strong> <?= escape($currentUser['id']) ?></p>
        </div>
    </div>
</body>
</html>