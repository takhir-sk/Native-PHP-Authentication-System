<?php
require_once 'config.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getConnection();
    }
    
    public function register($username, $name, $email, $phone, $password) {
        // Валидация логина
        if (strlen($username) < 3) {
            throw new Exception("Логин должен содержать минимум 3 символа");
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            throw new Exception("Логин может содержать только латинские буквы, цифры и подчеркивание");
        }
        
        // Валидация имени
        if (strlen($name) < 2) {
            throw new Exception("Имя должно содержать минимум 2 символа");
        }
        
        // Валидация email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Некорректный формат email");
        }
        
        // Проверка что email содержит точку после @
        $email_parts = explode('@', $email);
        if (count($email_parts) !== 2 || strpos($email_parts[1], '.') === false) {
            throw new Exception("Некорректный формат email");
        }
        
        // Валидация телефона
        $clean_phone = preg_replace('/[^0-9+]/', '', $phone);
        if (strlen($clean_phone) < 10) {
            throw new Exception("Некорректный формат телефона");
        }
        
        // Проверка уникальности
        if ($this->usernameExists($username)) {
            throw new Exception("Пользователь с таким логином уже существует");
        }
        
        if ($this->emailExists($email)) {
            throw new Exception("Пользователь с таким email уже существует");
        }
        
        if ($this->phoneExists($clean_phone)) {
            throw new Exception("Пользователь с таким телефоном уже существует");
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $this->db->prepare(
            "INSERT INTO users (username, name, email, phone, password) VALUES (?, ?, ?, ?, ?)"
        );
        
        if ($stmt->execute([$username, $name, $email, $clean_phone, $hashedPassword])) {
            return true;
        }
        
        throw new Exception("Ошибка при регистрации пользователя");
    }
    
    public function login($login, $password) {
        // Поиск по username, email или phone
        $stmt = $this->db->prepare(
            "SELECT * FROM users WHERE username = ? OR email = ? OR phone = ?"
        );
        $stmt->execute([$login, $login, $login]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_phone'] = $user['phone'];
            return true;
        }
        
        return false;
    }
    
    public function updateProfile($id, $username, $name, $email, $phone, $password = null) {
        // Валидация логина
        if (strlen($username) < 3) {
            throw new Exception("Логин должен содержать минимум 3 символа");
        }
        
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            throw new Exception("Логин может содержать только латинские буквы, цифры и подчеркивание");
        }
        
        // Валидация имени
        if (strlen($name) < 2) {
            throw new Exception("Имя должно содержать минимум 2 символа");
        }
        
        // Валидация email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception("Некорректный формат email");
        }
        
        $email_parts = explode('@', $email);
        if (count($email_parts) !== 2 || strpos($email_parts[1], '.') === false) {
            throw new Exception("Некорректный формат email");
        }
        
        // Валидация телефона
        $clean_phone = preg_replace('/[^0-9+]/', '', $phone);
        if (strlen($clean_phone) < 10) {
            throw new Exception("Некорректный формат телефона");
        }
        
        // Проверка уникальности (исключая текущего пользователя)
        if ($this->usernameExists($username, $id)) {
            throw new Exception("Пользователь с таким логином уже существует");
        }
        
        if ($this->emailExists($email, $id)) {
            throw new Exception("Пользователь с таким email уже существует");
        }
        
        if ($this->phoneExists($clean_phone, $id)) {
            throw new Exception("Пользователь с таким телефоном уже существует");
        }
        
        if ($password) {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $this->db->prepare(
                "UPDATE users SET username = ?, name = ?, email = ?, phone = ?, password = ? WHERE id = ?"
            );
            $result = $stmt->execute([$username, $name, $email, $clean_phone, $hashedPassword, $id]);
        } else {
            $stmt = $this->db->prepare(
                "UPDATE users SET username = ?, name = ?, email = ?, phone = ? WHERE id = ?"
            );
            $result = $stmt->execute([$username, $name, $email, $clean_phone, $id]);
        }
        
        if ($result) {
            // Обновляем сессию
            $_SESSION['username'] = $username;
            $_SESSION['user_name'] = $name;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_phone'] = $clean_phone;
            return true;
        }
        
        throw new Exception("Ошибка при обновлении профиля");
    }
    
    public function getUserById($id) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
    
    private function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE username = ?";
        $params = [$username];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
    
    private function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE email = ?";
        $params = [$email];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
    
    private function phoneExists($phone, $excludeId = null) {
        $sql = "SELECT COUNT(*) FROM users WHERE phone = ?";
        $params = [$phone];
        
        if ($excludeId) {
            $sql .= " AND id != ?";
            $params[] = $excludeId;
        }
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn() > 0;
    }
    
    public function validateCaptcha($token) {
        if (empty($token)) return false;
        
        $url = 'https://smartcaptcha.yandexcloud.net/validate';
        $data = [
            'secret' => Config::get('YANDEX_SMARTCAPTCHA_SERVER_KEY'),
            'token' => $token,
            'ip' => $_SERVER['REMOTE_ADDR']
        ];
        
        $options = [
            'http' => [
                'header' => "Content-type: application/x-www-form-urlencoded\r\n",
                'method' => 'POST',
                'content' => http_build_query($data)
            ]
        ];
        
        $context = stream_context_create($options);
        $result = @file_get_contents($url, false, $context);
        
        if ($result === FALSE) return false;
        
        $response = json_decode($result, true);
        return isset($response['status']) && $response['status'] === 'ok';
    }
    
    public function logout() {
        session_destroy();
        redirect('index.php');
    }
}
?>