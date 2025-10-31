<?php
session_start();

// Загрузка .env файла
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0 || strpos($line, '=') === false) continue;
        list($key, $value) = explode('=', $line, 2);
        $_ENV[trim($key)] = trim($value);
    }
}

// Функция для получения значений из .env
function env($key, $default = null) {
    return $_ENV[$key] ?? $default;
}

class Config {
    // Берем значения из .env или используем значения по умолчанию
    const DB_HOST = null;
    const DB_NAME = null;
    const DB_USER = null;
    const DB_PASS = null;
    const YANDEX_SMARTCAPTCHA_CLIENT_KEY = null;
    const YANDEX_SMARTCAPTCHA_SERVER_KEY = null;
    
    public static function get($constant) {
        // Преобразуем DB_HOST в DB_HOST для поиска в .env
        $envKey = $constant;
        
        // Если константа равна null, ищем значение в .env
        if (constant("self::$constant") === null) {
            return env($envKey);
        }
        
        return constant("self::$constant");
    }
}

class Database {
    private static $connection = null;
    
    public static function getConnection() {
        if (self::$connection === null) {
            try {
                // Используем значения из .env через Config::get()
                self::$connection = new PDO(
                    "mysql:host=" . Config::get('DB_HOST') . ";charset=utf8",
                    Config::get('DB_USER'),
                    Config::get('DB_PASS')
                );
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Создаем базу данных если она не существует
                self::createDatabase();
                
                // Теперь подключаемся к конкретной базе данных
                self::$connection->exec("USE " . Config::get('DB_NAME'));
                
                // Создаем таблицу если она не существует
                self::createTables();
                
            } catch (PDOException $e) {
                die("Connection failed: " . $e->getMessage());
            }
        }
        return self::$connection;
    }
    
    private static function createDatabase() {
        try {
            self::$connection->exec("CREATE DATABASE IF NOT EXISTS " . Config::get('DB_NAME'));
        } catch (PDOException $e) {
            die("Database creation failed: " . $e->getMessage());
        }
    }
    
    private static function createTables() {
        $createTableSQL = "
        CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(100) UNIQUE NOT NULL,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(255) UNIQUE NOT NULL,
            phone VARCHAR(20) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ";
        
        try {
            self::$connection->exec($createTableSQL);
        } catch (PDOException $e) {
            die("Table creation failed: " . $e->getMessage());
        }
    }
}


function redirect($url) {
    header("Location: $url");
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireAuth() {
    if (!isLoggedIn()) {
        redirect('index.php');
    }
}

function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>