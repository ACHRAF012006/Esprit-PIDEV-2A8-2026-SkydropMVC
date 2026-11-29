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
    // Products and categories (S3 Islem)
    'product' => [
        'label' => 'Products',
        'routes' => [
            ['GET', '/search', [ProductController::class, 'search'], 'search'],
            ['GET', '/products/{id}', [ProductController::class, 'product'], 'product'],
            ['GET', '/owner/products', [OwnerProductController::class, 'index'], 'owner-products'],
            ['GET', '/owner/products/form', [OwnerProductController::class, 'form'], 'owner-product-form'],
            ['POST', '/owner/products/form', [OwnerProductController::class, 'save'], 'owner-product-form'],
            ['POST', '/owner/products/{id}/delete', [OwnerProductController::class, 'delete'], 'owner-product-delete'],
            ['GET', '/admin/categories', [AdminCategoryController::class, 'index'], 'admin-categories'],
            ['GET', '/admin/categories/form', [AdminCategoryController::class, 'form'], 'admin-category-form'],
            ['POST', '/admin/categories/form', [AdminCategoryController::class, 'save'], 'admin-category-form'],
            ['POST', '/admin/categories/{id}/delete', [AdminCategoryController::class, 'delete'], 'admin-category-delete'],
            ['GET', '/admin/products', [AdminProductController::class, 'index'], 'admin-products'],
            ['POST', '/admin/products/{id}/toggle', [AdminProductController::class, 'toggle'], 'admin-product-toggle'],
            ['POST', '/admin/products/{id}/delete', [AdminProductController::class, 'delete'], 'admin-product-delete'],
        ],
        'menu' => [
            'front' => [['search', 'Products']],
            'owner' => [['owner-products', 'My products', 'bi-box-seam', ['shop_owner', 'admin']]],
            'admin' => [['admin-products', 'Products', 'bi-box-seam'], ['admin-categories', 'Categories', 'bi-tags']],
        ],
        'slots' => [
            'home' => ['front/home-products'],
        ],
    ],
];
