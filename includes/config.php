<?php
// Database Configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'airlines');

// Create database connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset
$conn->set_charset("utf8");

// Session start
session_start();

// Application settings
define('SITE_URL', 'http://localhost/Airlines/');
define('SITE_NAME', 'Airline Reservation System');
define('ADMIN_EMAIL', 'admin@airlines.com');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Functions
function clean_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

function generate_booking_reference() {
    return 'AIR' . strtoupper(uniqid()) . rand(100, 999);
}

function format_currency($amount) {
    return '₹' . number_format($amount, 2);
}

function get_flight_class_badge($class) {
    $badges = [
        'Economy' => '<span class="badge badge-primary">Economy</span>',
        'Business' => '<span class="badge badge-warning">Business</span>',
        'First Class' => '<span class="badge badge-danger">First Class</span>'
    ];
    return $badges[$class] ?? '';
}

function get_flight_status_badge($status) {
    $badges = [
        'Active' => '<span class="badge badge-success">Active</span>',
        'Cancelled' => '<span class="badge badge-danger">Cancelled</span>',
        'Delayed' => '<span class="badge badge-warning">Delayed</span>'
    ];
    return $badges[$status] ?? '';
}

function redirect($url) {
    header("Location: $url");
    exit();
}

function set_flash_message($type, $message) {
    $_SESSION['flash'][$type] = $message;
}

function get_flash_message($type) {
    if (isset($_SESSION['flash'][$type])) {
        $message = $_SESSION['flash'][$type];
        unset($_SESSION['flash'][$type]);
        return $message;
    }
    return '';
}

function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

function require_admin_login() {
    if (!is_admin_logged_in()) {
        redirect('admin/login.php');
    }
}
?>
