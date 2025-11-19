<?php
// Doğrudan erişimi engelle
if (!defined('APP_RUNNING')) {
    die('Access Forbidden');
}

// Hata Raporlama (Canlıda display_errors = 0 olmalı)
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', BASE_PATH . '/error.log');
error_reporting(E_ALL);

// Veritabanı Ayarları
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'veritabani_');
define('DB_CHARSET', 'utf8mb4');

// Uygulama Ayarları
define('APP_URL', 'http://localhost'); // Sonunda / olmadan
define('APP_NAME', 'Güvenli PHP Uygulaması');
define('LOG_FILE_PATH', BASE_PATH . '/logs/app.log');

// Session Güvenlik Ayarları
define('SESSION_SECURE', false); // Canlıda (HTTPS varken) true yapın
define('SESSION_HTTPONLY', true);

// Brute Force Koruma
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOGIN_LOCKOUT_TIME', 300); // 5 dakika (saniye)



// Sipay API Ayarları (Test için)

// Sipay API Ayarları (Smart 3D Test Ortamı)
// Sipay API Ayarları (Smart 3D Test Ortamı)
define('SIPAY_MERCHANT_KEY', '$2y$10$HmRgYosneqcwHj.UH7upGuyCZqpQ1ITgSMj9Vvxn.t6f.Vdf2SQFO');
define('SIPAY_APP_ID', '6d4a7e9374a76c15260fcc75e315b0b9');
define('SIPAY_APP_SECRET', 'b46a67571aa1e7ef5641dc3fa6f1712a');
define('SIPAY_API_URL', 'https://provisioning.sipay.com.tr/ccpayment'); // Test Sunucusu URL'si