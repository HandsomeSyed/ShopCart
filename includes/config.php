<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'ecommerce_db');

define('SITE_NAME', 'ShopCart');
define('SITE_URL', 'http://localhost/ecommerce');
define('SITE_DESCRIPTION', 'Your Premium Online Shopping Destination');

define('UPLOAD_PATH', $_SERVER['DOCUMENT_ROOT'] . '/ecommerce/uploads/products/');
define('UPLOAD_URL', SITE_URL . '/uploads/products/');
define('ASSETS_URL', SITE_URL . '/assets');
define('IMAGES_URL', ASSETS_URL . '/images');

define('ITEMS_PER_PAGE', 9);
define('TAX_RATE', 0.08);
define('SHIPPING_FEE', 9.99);
define('FREE_SHIPPING_MIN', 100);

function getDB() {
    static $conn = null;
    if ($conn === null) {
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
            if ($conn->connect_error) {
                throw new Exception("Connection failed: " . $conn->connect_error);
            }
            $conn->set_charset("utf8mb4");
        } catch (Exception $e) {
            die("Database connection error. Please check your configuration.");
        }
    }
    return $conn;
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['admin_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function getCartCount() {
    if (!isLoggedIn()) return 0;
    $db = getDB();
    $stmt = $db->prepare("SELECT SUM(quantity) FROM cart WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $count = $result->fetch_row()[0];
    return $count ? (int)$count : 0;
}
