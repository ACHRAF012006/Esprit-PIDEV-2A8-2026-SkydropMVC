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
            ['GET', '/password/forgot', [PasswordResetController::class, 'requestForm'], 'password-forgot'],
            ['POST', '/password/forgot', [PasswordResetController::class, 'request'], 'password-forgot'],
            ['GET', '/password/reset', [PasswordResetController::class, 'resetForm'], 'password-reset'],
            ['POST', '/password/reset', [PasswordResetController::class, 'reset'], 'password-reset'],
            ['POST', '/admin/users/bulk', [AdminUserController::class, 'bulk'], 'admin-users-bulk'],
            ['GET', '/admin/activity', [UserActivityController::class, 'index'], 'admin-activity'],
        ],
        'menu' => [
            'front' => [],
            'owner' => [['owner-dashboard', 'Overview', 'bi-grid']],
            'admin' => [['admin-dashboard', 'Overview', 'bi-grid'], ['admin-users', 'Users', 'bi-people'], ['admin-activity', 'Activity', 'bi-clock-history']],
        ],
        'slots' => [],
    ],
    // Shops and plan tiers (S2 Mili)
    'shop' => [
        'label' => 'Shops',
        'routes' => [
            ['GET', '/shops', [ShopController::class, 'index'], 'shops'],
            ['GET', '/shops/{id}', [ShopController::class, 'show'], 'shop'],
            ['GET', '/owner/shop', [OwnerShopController::class, 'form'], 'owner-shop'],
            ['POST', '/owner/shop', [OwnerShopController::class, 'save'], 'owner-shop'],
<<<<<<< HEAD
=======
            ['POST', '/owner/shop/renewal', [ShopSubscriptionController::class, 'update'], 'shop-renewal'],
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
            ['GET', '/owner/sales', [OwnerSalesController::class, 'index'], 'owner-sales'],
            ['GET', '/admin/shops', [AdminShopController::class, 'index'], 'admin-shops'],
            ['GET', '/admin/shops/{id}', [AdminShopController::class, 'show'], 'admin-shop'],
            ['POST', '/admin/shops/{id}/approve', [AdminShopController::class, 'approve'], 'admin-shop-approve'],
            ['POST', '/admin/shops/{id}/reject', [AdminShopController::class, 'reject'], 'admin-shop-reject'],
            ['POST', '/admin/shops/{id}/delete', [AdminShopController::class, 'delete'], 'admin-shop-delete'],
            ['GET', '/admin/plans', [AdminPlanController::class, 'index'], 'admin-plans'],
            ['GET', '/admin/plans/form', [AdminPlanController::class, 'form'], 'admin-plan-form'],
            ['POST', '/admin/plans/form', [AdminPlanController::class, 'save'], 'admin-plan-form'],
            ['POST', '/admin/plans/{id}/delete', [AdminPlanController::class, 'delete'], 'admin-plan-delete'],
        ],
        'menu' => [
            'front' => [['shops', 'Shops']],
            'owner' => [['owner-shop', 'My shop', 'bi-shop', ['shop_owner', 'admin']], ['owner-sales', 'My sales', 'bi-graph-up', ['shop_owner']]],
            'admin' => [['admin-shops', 'Shops', 'bi-shop'], ['admin-plans', 'Plan tiers', 'bi-layers']],
        ],
        'slots' => [
            'owner-dashboard' => ['owner/shop-tile', 'owner/sales-tile'],
            'admin-dashboard' => ['admin/shop-approvals'],
        ],
    ],

<<<<<<< HEAD
    // Wallet of every account (S2 Mili): balance, history, simulated top-up, pay orders and ads, receive the sales.
=======
    // Wallet (S2 Mili): balance, history, simulated top-ups, order and ad payments, refunds.
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
    'wallet' => [
        'label' => 'Wallet',
        'routes' => [
            ['GET', '/wallet', [WalletController::class, 'index'], 'my-wallet'],
            ['POST', '/wallet/top-up', [WalletController::class, 'topUp'], 'wallet-top-up'],
            ['POST', '/wallet/orders/{id}/pay', [WalletController::class, 'payOrder'], 'wallet-pay-order'],
            ['POST', '/wallet/refunds', [WalletController::class, 'refund'], 'wallet-refund'],
<<<<<<< HEAD
            ['POST', '/wallet/income', [WalletController::class, 'collect'], 'wallet-collect'],
=======
>>>>>>> e797c09d800c0fc6fafd7bd61366ece948e1d3ed
            ['POST', '/wallet/ads/{id}/pay', [WalletController::class, 'payAd'], 'wallet-pay-ad'],
        ],
        'menu' => [
            'front' => [['my-wallet', 'My wallet', ['customer']]],
            'owner' => [['my-wallet', 'My wallet', 'bi-wallet2', ['shop_owner', 'advertiser']]],
            'admin' => [['my-wallet', 'My wallet', 'bi-wallet2']],
        ],
        'slots' => [],
    ],

    'product' => [
        'label' => 'Products',
        'routes' => [
            ['GET', '/search', [ProductController::class, 'search'], 'search'],
            ['GET', '/products/{id}', [ProductController::class, 'product'], 'product'],
            ['POST', '/products/{id}/reviews', [ProductReviewController::class, 'save'], 'product-review'],
            ['POST', '/products/reviews/{id}/delete', [ProductReviewController::class, 'delete'], 'product-review-delete'],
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

    // Messages between customers and shops (S3 Islem)
    'message' => [
        'label' => 'Messages',
        'routes' => [
            ['GET', '/messages', [MessageController::class, 'inbox'], 'messages'],
            ['GET', '/messages/new', [MessageController::class, 'newForm'], 'message-new'],
            ['POST', '/messages/new', [MessageController::class, 'start'], 'message-new'],
            ['GET', '/messages/{id}', [MessageController::class, 'show'], 'conversation'],
            ['POST', '/messages/{id}', [MessageController::class, 'reply'], 'conversation'],
            ['GET', '/owner/messages', [MessageController::class, 'ownerInbox'], 'owner-messages'],
            ['GET', '/owner/messages/{id}', [MessageController::class, 'ownerShow'], 'owner-conversation'],
            ['POST', '/owner/messages/{id}', [MessageController::class, 'ownerReply'], 'owner-conversation'],
        ],
        'menu' => [
            'front' => [['messages', 'Messages', ['customer']]],
            'owner' => [['owner-messages', 'Messages', 'bi-chat-dots', ['shop_owner']]],
        ],
        'slots' => [
            'owner-dashboard' => ['owner/messages-tile'],
        ],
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
            'front' => [], // My addresses is a panel of My profile (agreed with Hedi and Achref)
            'owner' => [],
            'admin' => [['admin-vehicles', 'Vehicles', 'bi-truck'], ['admin-delivery-types', 'Delivery types', 'bi-tags']],
        ],
        'slots' => [
            'profile' => [], // replaced by the My addresses panel of the profile page
            'admin-dashboard' => ['admin/fleet-tile'],
        ],
    ],

    // Coupons and coupon types (S1 Achref)
    'coupon' => [
        'label' => 'Coupons',
        'routes' => [
            ['GET', '/offers', [CouponController::class, 'offers'], 'offers'],
            ['GET', '/admin/coupon-types', [AdminCouponTypeController::class, 'index'], 'admin-coupon-types'],
            ['GET', '/admin/coupon-types/form', [AdminCouponTypeController::class, 'form'], 'admin-coupon-type-form'],
            ['POST', '/admin/coupon-types/form', [AdminCouponTypeController::class, 'save'], 'admin-coupon-type-form'],
            ['POST', '/admin/coupon-types/{id}/delete', [AdminCouponTypeController::class, 'delete'], 'admin-coupon-type-delete'],
            ['GET', '/admin/coupons', [AdminCouponController::class, 'index'], 'admin-coupons'],
            ['GET', '/admin/coupons/form', [AdminCouponController::class, 'form'], 'admin-coupon-form'],
            ['POST', '/admin/coupons/draft', [AdminCouponController::class, 'draft'], 'admin-coupon-draft'],
            ['POST', '/admin/coupons/form', [AdminCouponController::class, 'save'], 'admin-coupon-form'],
            ['POST', '/admin/coupons/{id}/toggle', [AdminCouponController::class, 'toggle'], 'admin-coupon-toggle'],
            ['POST', '/admin/coupons/{id}/delete', [AdminCouponController::class, 'delete'], 'admin-coupon-delete'],
            ['GET', '/admin/coupon-reminders', [AdminCouponReminderController::class, 'index'], 'admin-coupon-reminders'],
            ['POST', '/admin/coupon-reminders/send', [AdminCouponReminderController::class, 'send'], 'admin-coupon-reminders-send'],
        ],
        'menu' => [
            'front' => [['offers', 'Offers']],
            'admin' => [['admin-coupons', 'Coupons', 'bi-ticket-perforated'], ['admin-coupon-types', 'Coupon types', 'bi-tags'], ['admin-coupon-reminders', 'Email reminders', 'bi-envelope']],
        ],
        'slots' => [
            'profile' => ['front/profile-coupons'],
        ],
    ],

    // Cart and orders (S4 Zamel)
    'order' => [
        'label' => 'Orders',
        'routes' => [
            ['GET', '/cart', [CartController::class, 'index'], 'cart'],
            ['POST', '/cart/add', [CartController::class, 'add'], 'cart-add'],
            ['POST', '/cart/update', [CartController::class, 'update'], 'cart-update'],
            ['POST', '/cart/remove', [CartController::class, 'remove'], 'cart-remove'],
            ['POST', '/cart/empty', [CartController::class, 'clear'], 'cart-empty'],
            ['GET', '/checkout', [OrderController::class, 'checkoutForm'], 'checkout'],
            ['POST', '/checkout', [OrderController::class, 'checkout'], 'checkout'],
            ['GET', '/orders', [OrderController::class, 'index'], 'my-orders'],
            ['GET', '/orders/{id}', [OrderController::class, 'show'], 'order'],
            ['POST', '/orders/{id}/cancel', [OrderController::class, 'cancel'], 'order-cancel'],
            ['GET', '/owner/orders', [OwnerOrderController::class, 'index'], 'owner-orders'],
            ['GET', '/owner/orders/{id}', [OwnerOrderController::class, 'show'], 'owner-order'],
            ['POST', '/owner/orders/{id}/status', [OwnerOrderController::class, 'advance'], 'owner-order-status'],
            ['GET', '/admin/orders', [AdminOrderController::class, 'index'], 'admin-orders'],
            ['GET', '/admin/orders/{id}', [AdminOrderController::class, 'show'], 'admin-order'],
            ['POST', '/admin/orders/{id}/delete', [AdminOrderController::class, 'delete'], 'admin-order-delete'],
        ],
        'menu' => [
            'front' => [['cart', 'Cart', ['customer']], ['my-orders', 'My orders', ['customer']]],
            'owner' => [['owner-orders', 'Orders', 'bi-receipt', ['shop_owner']]],
            'admin' => [['admin-orders', 'Orders', 'bi-receipt']],
        ],
        'slots' => [
            'profile' => ['front/profile-orders'],
        ],
    ],
    // Ads and placements (S5 Karim)
    'ad' => [
        'label' => 'Ads',
        'routes' => [
            // Front office: the link of an ad (counts a click, then opens the advertiser's page).
            ['GET', '/ads/{id}/click', [AdController::class, 'click'], 'ad-click'],
            // Front office: "Where do you live?" (the governorate decides which ads are shown).
            ['POST', '/ads/area', [AdController::class, 'saveArea'], 'ad-area'],
            // The advertiser's space (fixed paths before /owner/ads/{id}).
            ['GET', '/owner/ads', [OwnerAdController::class, 'index'], 'owner-ads'],
            ['GET', '/owner/ads/stats', [OwnerAdController::class, 'stats'], 'owner-ad-stats'],
            ['GET', '/owner/ads/form', [OwnerAdController::class, 'form'], 'owner-ad-form'],
            ['POST', '/owner/ads/form', [OwnerAdController::class, 'save'], 'owner-ad-form'],
            ['GET', '/owner/ads/{id}', [OwnerAdController::class, 'show'], 'owner-ad'],
            ['GET', '/owner/ads/{id}/pay', [OwnerAdController::class, 'payForm'], 'owner-ad-pay'],
            ['POST', '/owner/ads/{id}/pay', [OwnerAdController::class, 'pay'], 'owner-ad-pay'],
            ['POST', '/owner/ads/{id}/delete', [OwnerAdController::class, 'delete'], 'owner-ad-delete'],
            // Administrator.
            ['GET', '/admin/ads', [AdminAdController::class, 'index'], 'admin-ads'],
            ['GET', '/admin/ads/stats', [AdminAdController::class, 'stats'], 'admin-ad-stats'],
            ['GET', '/admin/ads/{id}', [AdminAdController::class, 'show'], 'admin-ad'],
            ['POST', '/admin/ads/{id}/approve', [AdminAdController::class, 'approve'], 'admin-ad-approve'],
            ['POST', '/admin/ads/{id}/reject', [AdminAdController::class, 'reject'], 'admin-ad-reject'],
            ['POST', '/admin/ads/{id}/suspend', [AdminAdController::class, 'suspend'], 'admin-ad-suspend'],
            ['POST', '/admin/ads/{id}/activate', [AdminAdController::class, 'activate'], 'admin-ad-activate'],
            ['POST', '/admin/ads/{id}/delete', [AdminAdController::class, 'delete'], 'admin-ad-delete'],
            ['GET', '/admin/placements', [AdminPlacementController::class, 'index'], 'admin-placements'],
            ['GET', '/admin/placements/form', [AdminPlacementController::class, 'form'], 'admin-placement-form'],
            ['POST', '/admin/placements/form', [AdminPlacementController::class, 'save'], 'admin-placement-form'],
            ['POST', '/admin/placements/{id}/delete', [AdminPlacementController::class, 'delete'], 'admin-placement-delete'],
        ],
        'menu' => [
            'front' => [],
            'owner' => [
                ['owner-ads', 'My ads', 'bi-megaphone', ['advertiser', 'shop_owner']],
                ['owner-ad-stats', 'Ad statistics', 'bi-bar-chart', ['advertiser', 'shop_owner']],
            ],
            'admin' => [
                ['admin-ads', 'Ads', 'bi-megaphone'],
                ['admin-ad-stats', 'Ad statistics', 'bi-bar-chart'],
                ['admin-placements', 'Placements', 'bi-layout-text-window'],
            ],
        ],
        'slots' => [
            'home-top' => ['front/ads-home'],
            'admin-dashboard' => ['admin/ad-approvals'],
            'owner-dashboard' => ['owner/ad-tile'],
            'profile' => ['front/ad-area'],
            'home' => ['front/ads-discover'],
        ],
    ],
];
