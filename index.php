<?php
/**
 * Root index.php - Routes requests to appropriate pages
 * This file handles routing from http://localhost/tms/
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Get the request URI and remove query string
$request_uri = strtok($_SERVER['REQUEST_URI'], '?');
$request_uri = str_replace('/tms', '', $request_uri);
$request_uri = trim($request_uri, '/');

// If no path specified, redirect to landing page
if (empty($request_uri) || $request_uri === 'index.php') {
    require_once __DIR__ . '/public/index.php';
    exit;
}

// Route to public pages
$public_pages = ['login', 'register', 'dashboard', 'admin', 'forgot-password', 'profile'];
if (in_array($request_uri, $public_pages)) {
    $file = __DIR__ . '/public/' . $request_uri . '.php';
    if (file_exists($file)) {
        require_once $file;
        exit;
    }
}

// Handle index.html
if ($request_uri === 'index.html') {
    $file = __DIR__ . '/public/index.html';
    if (file_exists($file)) {
        require_once $file;
        exit;
    }
}

// Route to API endpoints
if (strpos($request_uri, 'api/') === 0) {
    $api_file = str_replace('api/', '', $request_uri);
    // Remove .php if present
    $api_file = str_replace('.php', '', $api_file);
    $file = __DIR__ . '/api/' . $api_file . '.php';
    if (file_exists($file)) {
        require_once $file;
        exit;
    }
}

// Handle direct API file requests (e.g., /tms/api/session.php)
if (strpos($request_uri, 'api/') !== false && strpos($request_uri, 'api/') === 0) {
    $api_file = str_replace('api/', '', $request_uri);
    $api_file = str_replace('.php', '', $api_file);
    $file = __DIR__ . '/api/' . $api_file . '.php';
    if (file_exists($file)) {
        require_once $file;
        exit;
    }
}

// Route to auth endpoints
if (strpos($request_uri, 'auth/') === 0) {
    $auth_file = str_replace('auth/', '', $request_uri);
    $file = __DIR__ . '/auth/' . $auth_file . '.php';
    if (file_exists($file)) {
        require_once $file;
        exit;
    }
}

// Handle direct auth file requests (e.g., /tms/auth/logout.php)
if (strpos($request_uri, 'auth/') !== false) {
    $auth_file = str_replace('auth/', '', $request_uri);
    $file = __DIR__ . '/auth/' . $auth_file;
    if (file_exists($file)) {
        require_once $file;
        exit;
    }
}

// If file not found, show 404 or redirect to landing
header('Location: /tms/');
exit;
