<?php
require_once 'config.php';
require_once 'User.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'register') {
        $username = trim($_POST['username']);
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $phone = trim($_POST['phone']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];

        // Сохраняем введенные данные в сессии
        $_SESSION['saved_username'] = $username;
        $_SESSION['saved_name'] = $name;
        $_SESSION['saved_email'] = $email;
        $_SESSION['saved_phone'] = $phone;

        // Проверка паролей
        if ($password !== $confirm_password) {
            redirect('index.php?error=' . urlencode('Пароли не совпадают'));
        }

        // Проверка минимальной длины пароля
        if (strlen($password) < 6) {
            redirect('index.php?error=' . urlencode('Пароль должен содержать минимум 6 символов'));
        }

        $user = new User();
        try {
            if ($user->register($username, $name, $email, $phone, $password)) {
                // Очищаем сохраненные данные при успешной регистрации
                unset($_SESSION['saved_username'], $_SESSION['saved_name'], $_SESSION['saved_email'], $_SESSION['saved_phone']);
                redirect('index.php?message=' . urlencode('Регистрация успешна. Теперь вы можете войти.'));
            }
        } catch (Exception $e) {
            redirect('index.php?error=' . urlencode($e->getMessage()));
        }

    } elseif ($_POST['action'] === 'login') {
        $login = trim($_POST['login']);
        $password = $_POST['password'];
        $captcha_token = $_POST['smart-token'] ?? '';

        $user = new User();
        
        if (!$user->validateCaptcha($captcha_token)) {
            redirect('index.php?error=' . urlencode('Проверка капчи не пройдена'));
        }

        if ($user->login($login, $password)) {
            redirect('profile.php');
        } else {
            redirect('index.php?error=' . urlencode('Неверный логин или пароль'));
        }
    }
} elseif (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $user = new User();
    $user->logout();
}

redirect('index.php');