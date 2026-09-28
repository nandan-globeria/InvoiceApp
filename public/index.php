<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/autoload.php';

use App\Config;
use App\Router;
use App\Middleware\Session;
use App\Middleware\Auth;
use App\Middleware\Csrf;
use App\Middleware\Permission;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;

$config = Config::get();
date_default_timezone_set($config['app']['timezone']);
ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
error_reporting(E_ALL);

Session::start();

$router = new Router();

// CSRF verification runs globally for every state-changing request.
$router->addGlobalMiddleware(fn() => Csrf::verify());

// ---------------------------------------------------------------- Auth
$auth = new AuthController();
$router->get('/login', fn() => $auth->showLogin());
$router->post('/login', fn() => $auth->login());
$router->post('/logout', fn() => $auth->logout());

// ---------------------------------------------------------------- Dashboard
$router->get('/dashboard', function () {
    Auth::require();
    (new DashboardController())->index();
});
$router->get('/', function () {
    header('Location: ' . (Auth::check() ? '/dashboard' : '/login'));
    exit;
});

// ---------------------------------------------------------------- Items
$router->get('/items', function () {
    Auth::require(); Permission::require('items');
    (new \App\Controllers\ItemController())->index();
});
$router->post('/items', function () {
    Auth::require(); Permission::require('items');
    (new \App\Controllers\ItemController())->store();
});
$router->put('/items/{id}', function ($p) {
    Auth::require(); Permission::require('items');
    (new \App\Controllers\ItemController())->update((int) $p['id']);
});
$router->delete('/items/{id}', function ($p) {
    Auth::require(); Permission::require('items');
    (new \App\Controllers\ItemController())->destroy((int) $p['id']);
});
$router->get('/api/items/search', function () {
    Auth::require(); Permission::require('items');
    (new \App\Controllers\ItemController())->search();
});

// ---------------------------------------------------------------- Customers
$router->get('/customers', function () {
    Auth::require(); Permission::require('customers');
    (new \App\Controllers\CustomerController())->index();
});
$router->post('/customers', function () {
    Auth::require(); Permission::require('customers');
    (new \App\Controllers\CustomerController())->store();
});
$router->put('/customers/{id}', function ($p) {
    Auth::require(); Permission::require('customers');
    (new \App\Controllers\CustomerController())->update((int) $p['id']);
});
$router->get('/api/customers/search', function () {
    Auth::require(); Permission::require('customers');
    (new \App\Controllers\CustomerController())->search();
});

// ---------------------------------------------------------------- GST rates
$router->get('/gst-rates', function () {
    Auth::require(); Permission::require('gst');
    (new \App\Controllers\GstRateController())->index();
});
$router->post('/gst-rates', function () {
    Auth::require(); Permission::require('gst');
    (new \App\Controllers\GstRateController())->store();
});
$router->put('/gst-rates/{id}', function ($p) {
    Auth::require(); Permission::require('gst');
    (new \App\Controllers\GstRateController())->update((int) $p['id']);
});

// ---------------------------------------------------------------- Invoices
$router->get('/invoices', function () {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->index();
});
$router->get('/invoices/create', function () {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->create();
});
$router->post('/invoices', function () {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->store();
});
$router->get('/invoices/{id}', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->show((int) $p['id']);
});
$router->get('/invoices/{id}/edit', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->edit((int) $p['id']);
});
$router->put('/invoices/{id}', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->update((int) $p['id']);
});
$router->post('/invoices/{id}/issue', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->issue((int) $p['id']);
});
$router->post('/invoices/{id}/cancel', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->cancel((int) $p['id']);
});
$router->post('/invoices/{id}/duplicate', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->duplicate((int) $p['id']);
});
$router->get('/invoices/{id}/pdf', function ($p) {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->pdf((int) $p['id']);
});
$router->post('/api/invoices/calculate', function () {
    Auth::require(); Permission::require('invoices');
    (new \App\Controllers\InvoiceController())->calculatePreview();
});
$router->post('/invoices/{id}/payments', function ($p) {
    Auth::require(); Permission::require('payments');
    (new \App\Controllers\PaymentController())->store((int) $p['id']);
});

// ---------------------------------------------------------------- Settings
$router->get('/settings', function () {
    Auth::require(); Permission::require('settings');
    (new \App\Controllers\SettingsController())->index();
});
$router->post('/settings', function () {
    Auth::require(); Permission::require('settings');
    (new \App\Controllers\SettingsController())->update();
});

// ---------------------------------------------------------------- Users (Super Admin only)
$router->get('/users', function () {
    Auth::require(); Permission::require('users');
    (new \App\Controllers\UserController())->index();
});
$router->post('/users', function () {
    Auth::require(); Permission::require('users');
    (new \App\Controllers\UserController())->store();
});
$router->put('/users/{id}', function ($p) {
    Auth::require(); Permission::require('users');
    (new \App\Controllers\UserController())->update((int) $p['id']);
});

$router->dispatch($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
