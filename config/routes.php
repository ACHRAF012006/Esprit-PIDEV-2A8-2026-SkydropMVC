<?php
/**
 * config/routes.php - every page of SKYDROP in one place.
 *
 * Each section of the site lists:
 *   'label'  => title of its group in the back-office sidebar
 *   'routes' => [[METHOD, '/path/{id}', [Controller::class, 'action'], 'page-key'], ...]
 *               a page opens at index.php?page=<page-key> (path parameters come from the query string)
 *   'menu'   => links of the front navbar and of the two back-office sidebars
 *   'slots'  => views shown inside another page (see slot() in config/helpers.php)
 * Registry (controllers/Registry.php) reads this file; Router (controllers/Router.php) dispatches the request.
 */
return [
    'user' => [
        'label' => 'Accounts',
        'routes' => [
            ['GET', '/', [HomeController::class, 'index'], 'home'],
            ['GET', '/login', [AuthController::class, 'loginForm'], 'login'],
            ['POST', '/login', [AuthController::class, 'login'], 'login'],
            ['GET', '/register', [AuthController::class, 'registerForm'], 'register'],
            ['POST', '/register', [AuthController::class, 'register'], 'register'],
            ['POST', '/logout', [AuthController::class, 'logout'], 'logout'],
            ['GET', '/profile', [AuthController::class, 'profile'], 'profile'],
            ['POST', '/profile', [AuthController::class, 'updateProfile'], 'profile'],
            ['POST', '/profile/password', [AuthController::class, 'changePassword'], 'profile-password'],
            ['GET', '/owner', [OwnerDashboardController::class, 'index'], 'owner-dashboard'],
            ['GET', '/admin', [AdminDashboardController::class, 'index'], 'admin-dashboard'],
            ['POST', '/profile/delete', [AuthController::class, 'deleteAccount'], 'profile-delete'],
            ['GET', '/admin/users', [AdminUserController::class, 'index'], 'admin-users'],
            ['GET', '/admin/users/export', [AdminUserController::class, 'export'], 'admin-users-export'],
            ['GET', '/admin/users/form', [AdminUserController::class, 'form'], 'admin-user-form'],
            ['POST', '/admin/users/form', [AdminUserController::class, 'save'], 'admin-user-form'],
            ['GET', '/admin/users/{id}', [AdminUserController::class, 'show'], 'admin-user'],
            ['POST', '/admin/users/{id}/delete', [AdminUserController::class, 'delete'], 'admin-user-delete'],
            ['POST', '/admin/users/{id}/password', [AdminUserController::class, 'setPassword'], 'admin-user-password'],
            ['POST', '/admin/users/{id}/toggle', [AdminUserController::class, 'toggle'], 'admin-user-toggle'],
            ['POST', '/admin/users/{id}/role', [AdminUserController::class, 'changeRole'], 'admin-user-role'],
        ],
        'menu' => [
            'front' => [],
            'owner' => [['owner-dashboard', 'Overview', 'bi-grid']],
            'admin' => [['admin-dashboard', 'Overview', 'bi-grid'], ['admin-users', 'Users', 'bi-people']],
        ],
        'slots' => [],
    ],
    // Delivery types, vehicles and addresses (S6 Hedi)
    'delivery' => [
        'label' => 'Delivery',
        'routes' => [
            // Admin: delivery types
            ['GET', '/admin/delivery-types', [AdminDeliveryTypeController::class, 'index'], 'admin-delivery-types'],
            ['GET', '/admin/delivery-types/form', [AdminDeliveryTypeController::class, 'form'], 'admin-delivery-type-form'],
            ['POST', '/admin/delivery-types/form', [AdminDeliveryTypeController::class, 'save'], 'admin-delivery-type-form'],
            ['POST', '/admin/delivery-types/{id}/delete', [AdminDeliveryTypeController::class, 'delete'], 'admin-delivery-type-delete'],
            // Admin: vehicles
            ['GET', '/admin/vehicles', [AdminVehicleController::class, 'index'], 'admin-vehicles'],
            ['GET', '/admin/vehicles/form', [AdminVehicleController::class, 'form'], 'admin-vehicle-form'],
            ['POST', '/admin/vehicles/form', [AdminVehicleController::class, 'save'], 'admin-vehicle-form'],
            ['POST', '/admin/vehicles/{id}/status', [AdminVehicleController::class, 'changeStatus'], 'admin-vehicle-status'],
            ['POST', '/admin/vehicles/{id}/delete', [AdminVehicleController::class, 'delete'], 'admin-vehicle-delete'],
            // Customer: my addresses
            ['GET', '/my-addresses', [AddressController::class, 'index'], 'my-addresses'],
            ['GET', '/my-addresses/form', [AddressController::class, 'form'], 'my-address-form'],
            ['POST', '/my-addresses/form', [AddressController::class, 'save'], 'my-address-form'],
            ['POST', '/my-addresses/{id}/default', [AddressController::class, 'makeDefault'], 'my-address-default'],
            ['POST', '/my-addresses/{id}/delete', [AddressController::class, 'delete'], 'my-address-delete'],
            // Customer: which delivery types can serve one of my addresses
            ['GET', '/delivery/options', [DeliveryController::class, 'options'], 'delivery-options'],
        ],
        'menu' => [
            'front' => [['my-addresses', 'My addresses', ['customer']]],
            'owner' => [],
            'admin' => [['admin-vehicles', 'Vehicles', 'bi-truck'], ['admin-delivery-types', 'Delivery types', 'bi-tags']],
        ],
        'slots' => [
            'profile' => ['front/profile-addresses'],
            'admin-dashboard' => ['admin/fleet-tile'],
        ],
    ],
];
