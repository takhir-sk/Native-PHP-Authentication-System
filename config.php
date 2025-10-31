<?php
session_start();

class Config {
    const DB_HOST = 'localhost';
    const DB_NAME = 'test_auth';
    const DB_USER = 'root';
    const DB_PASS = '';
    const YANDEX_SMARTCAPTCHA_CLIENT_KEY = 'ysc1_vT7...7fhebvqN4bBqldh...';
    const YANDEX_SMARTCAPTCHA_SERVER_KEY = 'ysc2_vT7...7fhebvqN4byXXIM2...';
}

class Database {
    private static $connection = null;
    
    public static function getConnection() {
        if (self::$connection === null) {
            try {
                // Сначала подключаемся без выбора базы данных
                self::$connection = new PDO(
                    "mysql:host=" . Config::DB_HOST . ";charset=utf8",
                    Config::DB_USER,
                    Config::DB_PASS
                );
                self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                
                // Создаем базу данных если она не существует
                self::createDatabase();
                
                // Теперь подключаемся к конкретной базе данных
                self::$connection->exec("USE " . Config::DB_NAME);
                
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
            self::$connection->exec("CREATE DATABASE IF NOT EXISTS " . Config::DB_NAME);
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

// Функция для санитизации вывода
function escape($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}
?>