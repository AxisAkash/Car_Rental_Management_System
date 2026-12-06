<?php
/** @var Router $router */

// Public pages
$router->get('/', [HomeController::class, 'index']);
$router->get('/cars', [CarController::class, 'index']);
$router->get('/cars/{id}', [CarController::class, 'show']);
$router->get('/blog', [BlogController::class, 'index']);

// Authentication
$router->get('/register', [AuthController::class, 'registerForm']);
$router->post('/register', [AuthController::class, 'register']);
$router->get('/login', [AuthController::class, 'loginForm']);
$router->post('/login', [AuthController::class, 'login']);
$router->post('/demo-login', [AuthController::class, 'demoLogin']);
$router->post('/logout', [AuthController::class, 'logout']);

// Account
$router->get('/profile', [ProfileController::class, 'index']);
$router->post('/profile/update', [ProfileController::class, 'update']);
$router->post('/profile/password', [ProfileController::class, 'updatePassword']);

// Booking flow (members)
$router->get('/cars/{id}/order', [OrderController::class, 'create']);
$router->post('/cars/{id}/order', [OrderController::class, 'store']);
$router->get('/orders/{id}/invoice', [OrderController::class, 'invoice']);
$router->post('/orders/{id}/cancel', [OrderController::class, 'cancel']);
$router->get('/orders/{id}/payment', [OrderController::class, 'payment']);
$router->post('/orders/{id}/payment', [OrderController::class, 'pay']);
$router->get('/orders/{id}/success', [OrderController::class, 'success']);

// JSON API used by the front-end
$router->get('/api/cars/{id}/booked-dates', [CarController::class, 'bookedDates']);
$router->post('/api/orders/calculate', [OrderController::class, 'calculate']);
$router->post('/api/blogs', [BlogController::class, 'store']);
$router->post('/api/blogs/{id}/delete', [BlogController::class, 'delete']);

// Admin
$router->get('/admin', [AdminController::class, 'dashboard']);
$router->get('/admin/dashboard', [AdminController::class, 'dashboard']);
$router->get('/admin/cars', [AdminController::class, 'cars']);
$router->get('/admin/cars/create', [AdminController::class, 'createCar']);
$router->post('/admin/cars/store', [AdminController::class, 'storeCar']);
$router->get('/admin/cars/{id}/edit', [AdminController::class, 'editCar']);
$router->post('/admin/cars/{id}/update', [AdminController::class, 'updateCar']);
$router->post('/admin/cars/{id}/delete', [AdminController::class, 'deleteCar']);
$router->get('/admin/members', [AdminController::class, 'members']);
$router->get('/admin/members/create-admin', [AdminController::class, 'createAdmin']);
$router->post('/admin/members/create-admin', [AdminController::class, 'storeAdmin']);
$router->post('/admin/members/{id}/deactivate', [AdminController::class, 'deactivateMember']);
$router->post('/admin/members/{id}/activate', [AdminController::class, 'activateMember']);
$router->get('/admin/orders', [AdminController::class, 'orders']);
$router->get('/admin/orders/{id}', [AdminController::class, 'showOrder']);
$router->post('/admin/orders/{id}/status', [AdminController::class, 'updateOrderStatus']);
