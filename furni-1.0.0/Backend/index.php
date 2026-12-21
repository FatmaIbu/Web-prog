<?php

require_once __DIR__ . '/middleware/LoggingMiddleware.php';

LoggingMiddleware::start();

ini_set('display_errors', '0');
ini_set('log_errors', '1');

$allowedOrigins = [
    'http://127.0.0.1:5500',
    'http://localhost:5500'
];

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

if (in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: $origin");
    header('Vary: Origin');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');
    header('Access-Control-Max-Age: 3600');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/middleware/ErrorMiddleware.php';

Flight::map('error', function (Throwable $e) {
    ErrorMiddleware::handle($e);
});

Flight::map('notFound', function () {
    Flight::json([
        'error' => 'Endpoint not found'
    ], 404);
});
require_once __DIR__ . '/services/UserService.php';
require_once __DIR__ . '/services/ProductService.php';
require_once __DIR__ . '/services/CategoryService.php';
require_once __DIR__ . '/services/OrderService.php';
require_once __DIR__ . '/services/ReviewService.php';
require_once __DIR__ . '/services/AuthService.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/services/CurrencyService.php';
require_once __DIR__ . '/dao/OrderItemDao.php';
require_once __DIR__ . '/services/OrderItemService.php';


$userService = new UserService(new UserDao());
$productService = new ProductService(new ProductDao());
$categoryService = new CategoryService(new CategoryDao());
$orderService = new OrderService(new OrderDao());
$reviewService = new ReviewService(new ReviewDao());
$authService = new AuthService(new UserDao());
$currencyService = new CurrencyService();
$orderItemService = new OrderItemService(
    new OrderItemDao(),
    $orderService
);



Flight::route('GET /', function () {
    Flight::json([
        'success' => true,
        'message' => 'Welcome to FurniEra API',
        'milestone' => 4
    ]);
});

Flight::route('GET /products', function () use ($productService) {
    try {
        Flight::json($productService->getAll());
    } catch (Throwable $e) {
        error_log($e);
        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});

Flight::route('GET /products/@id:[0-9]+', function ($id) use ($productService) {
    try {
        Flight::json($productService->getById((int)$id));
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('POST /products', function () use ($productService) {
    try {
        AuthMiddleware::requireAdmin();

        $data = Flight::request()->data->getData();
        $product = $productService->create($data);

        Flight::json($product, 201);
    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('PUT /products/@id:[0-9]+', function ($id) use ($productService) {
    try {
        AuthMiddleware::requireAdmin();

        $data = Flight::request()->data->getData();
        $product = $productService->update((int)$id, $data);

        Flight::json($product, 200);
    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('DELETE /products/@id:[0-9]+', function ($id) use ($productService) {
    try {
        AuthMiddleware::requireAdmin();

        $productService->delete((int)$id);

        Flight::json([
            'success' => true,
            'message' => 'Product deleted successfully'
        ], 200);
    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('GET /categories', function () use ($categoryService) {
    try {
        Flight::json($categoryService->getAll());
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('GET /categories/@id:[0-9]+', function ($id) use ($categoryService) {
    try {
        Flight::json($categoryService->getById((int)$id));
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('POST /categories', function () use ($categoryService) {
    try {
        AuthMiddleware::requireAdmin();

        $data = Flight::request()->data->getData();
        Flight::json($categoryService->create($data), 201);
    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('PUT /categories/@id:[0-9]+', function ($id) use ($categoryService) {
    try {
        AuthMiddleware::requireAdmin();

        $data = Flight::request()->data->getData();
        Flight::json($categoryService->update((int)$id, $data));
    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('DELETE /categories/@id:[0-9]+', function ($id) use ($categoryService) {
    try {
        AuthMiddleware::requireAdmin();

        $categoryService->delete((int)$id);
        Flight::json([
            'success' => true,
            'message' => 'Category deleted successfully'
        ]);
    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});
// GET orders belonging to the authenticated user
Flight::route('GET /orders/me', function () use ($orderService) {

    try {

        $user = AuthMiddleware::requireUser();

        $orders = $orderService->getByUserId(
            (int)$user['id']
        );

        Flight::json($orders, 200);

    } catch (UnexpectedValueException $e) {

        Flight::json([
            'error' => 'Unauthorized'
        ], 401);

    } catch (Throwable $e) {

        error_log($e->getMessage());

        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});
Flight::route('GET /orders', function () use ($orderService) {
    try {
        $user = AuthMiddleware::requireUser();

        if ($user['role'] !== 'admin') {
            Flight::json(['error' => 'Forbidden: Admin access required'], 403);
            return;
        }

        Flight::json($orderService->getAll());

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => 'Unauthorized: Invalid or missing token'], 401);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});


/**
 * GET /orders/@id
 * Only the order owner or an administrator can view an order.
 */
Flight::route('GET /orders/@id:[0-9]+', function ($id) use ($orderService) {
    try {
        $user = AuthMiddleware::requireUser();

        $order = $orderService->getById((int)$id);

        if ($user['role'] !== 'admin' &&
            (int)$order['user_id'] !== (int)$user['id']) {

            Flight::json(['error' => 'Forbidden: This is not your order'], 403);
            return;
        }

        Flight::json($order);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => 'Unauthorized: Invalid or missing token'], 401);

    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => 'Order not found'], 404);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('POST /orders', function () use ($orderService) {
    try {
        // Get authenticated customer
        $user = AuthMiddleware::requireUser();

        // Read request data
        $data = Flight::request()->data->getData();

        // Only accept product IDs and quantities
        $items = $data['items'] ?? [];

        if (!is_array($items) || empty($items)) {
            throw new InvalidArgumentException(
                'At least one order item is required'
            );
        }

        // User ID comes from JWT, not the request
        $order = $orderService->createWithItems(
            (int)$user['id'],
            $items
        );

        Flight::json($order, 201);

    } catch (UnexpectedValueException $e) {
        Flight::json([
            'error' => 'Unauthorized: Invalid or missing token'
        ], 401);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'error' => $e->getMessage()
        ], 400);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});




Flight::route('GET /reviews', function () use ($reviewService) {
    try {
        Flight::json($reviewService->getAll());
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('GET /reviews/@id:[0-9]+', function ($id) use ($reviewService) {
    try {
        Flight::json($reviewService->getById((int)$id));
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('POST /reviews', function () use ($reviewService) {
    try {
        $user = AuthMiddleware::requireUser();

        $data = Flight::request()->data->getData();

        // Always use the authenticated user's ID.
        $data['user_id'] = (int)$user['id'];

        $review = $reviewService->create($data);

        Flight::json($review, 201);

    } catch (UnexpectedValueException $e) {
        Flight::json([
            'error' => 'Unauthorized: Invalid or missing token'
        ], 401);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'error' => $e->getMessage()
        ], 400);

    } catch (PDOException $e) {
        error_log($e);
        Flight::json([
            'error' => 'Unable to create review'
        ], 500);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});


Flight::route('PUT /reviews/@id:[0-9]+', function ($id) use ($reviewService) {
    try {
        $user = AuthMiddleware::requireUser();

        $review = $reviewService->getById((int)$id);

        // Only the review owner or admin can update.
        if (
            $user['role'] !== 'admin' &&
            (int)$review['user_id'] !== (int)$user['id']
        ) {
            Flight::json([
                'error' => 'Forbidden: This is not your review'
            ], 403);
            return;
        }

        $data = Flight::request()->data->getData();

        $updatedReview = $reviewService->update((int)$id, $data);

        Flight::json($updatedReview, 200);

    } catch (UnexpectedValueException $e) {
        Flight::json([
            'error' => 'Unauthorized: Invalid or missing token'
        ], 401);

    } catch (OutOfBoundsException $e) {
        Flight::json([
            'error' => 'Review not found'
        ], 404);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'error' => $e->getMessage()
        ], 400);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});

Flight::route('DELETE /reviews/@id:[0-9]+', function ($id) use ($reviewService) {
    try {
        $user = AuthMiddleware::requireUser();

        $review = $reviewService->getById((int)$id);

        // Only the owner or an admin can delete.
        if (
            $user['role'] !== 'admin' &&
            (int)$review['user_id'] !== (int)$user['id']
        ) {
            Flight::json([
                'error' => 'Forbidden: This is not your review'
            ], 403);
            return;
        }

        $reviewService->delete((int)$id);

        Flight::json([
            'message' => 'Review deleted successfully'
        ], 200);

    } catch (UnexpectedValueException $e) {
        Flight::json([
            'error' => 'Unauthorized: Invalid or missing token'
        ], 401);

    } catch (OutOfBoundsException $e) {
        Flight::json([
            'error' => 'Review not found'
        ], 404);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});






Flight::route('POST /auth/login', function () use ($authService) {
    try {
        $data = Flight::request()->data->getData();

        $result = $authService->login($data);

        Flight::json($result, 200);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'error' => 'Invalid email or password'
        ], 401);

    } catch (Throwable $e) {
        error_log($e);

        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});


Flight::route('POST /auth/register', function () use ($userService) {
    try {
        $data = Flight::request()->data->getData();

        $user = $userService->create($data);

        Flight::json([
            'message' => 'Registration successful',
            'user' => $user
        ], 201);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'error' => $e->getMessage()
        ], 400);

    } catch (PDOException $e) {
        if ($e->getCode() == '23000') {
            Flight::json([
                'error' => 'Email is already registered'
            ], 409);
            return;
        }

        error_log($e);

        Flight::json([
            'error' => 'Internal server error'
        ], 500);

    } catch (Throwable $e) {
        error_log($e);

        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});


Flight::route('GET /auth/me', function () {
    try {
        $user = AuthMiddleware::requireUser();

        Flight::json([
            'user' => $user
        ], 200);

    } catch (UnexpectedValueException $e) {
        Flight::json([
            'error' => 'Unauthorized: Invalid or missing token'
        ], 401);

    } catch (Throwable $e) {
        error_log($e);

        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});


Flight::route('PUT /orders/@id:[0-9]+', function ($id) use ($orderService) {
    try {
        $user = AuthMiddleware::requireUser();

        if ($user['role'] !== 'admin') {
            Flight::json(['error' => 'Forbidden: Admin access required'], 403);
            return;
        }

        $data = Flight::request()->data->getData();

        $order = $orderService->update((int)$id, $data);

        Flight::json($order, 200);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => 'Unauthorized: Invalid or missing token'], 401);

    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => 'Order not found'], 404);

    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

Flight::route('DELETE /orders/@id:[0-9]+', function ($id) use ($orderService) {
    try {
        $user = AuthMiddleware::requireUser();

        if ($user['role'] !== 'admin') {
            Flight::json([
                'error' => 'Forbidden: Admin access required'
            ], 403);
            return;
        }

        $orderService->delete((int)$id);

        Flight::json([
            'message' => 'Order deleted successfully'
        ], 200);

    } catch (UnexpectedValueException $e) {
        Flight::json([
            'error' => 'Unauthorized: Invalid or missing token'
        ], 401);

    } catch (OutOfBoundsException $e) {
        Flight::json([
            'error' => 'Order not found'
        ], 404);

    } catch (Throwable $e) {
        error_log($e);
        Flight::json([
            'error' => 'Internal server error'
        ], 500);
    }
});

Flight::route('GET /currency', function () use ($currencyService) {
    try {
        $from = Flight::request()->query['from'] ?? 'USD';
        $to = Flight::request()->query['to'] ?? 'BAM';

        $result = $currencyService->getExchangeRate($from, $to);

        Flight::json($result, 200);

    } catch (InvalidArgumentException $e) {
        Flight::json([
            'error' => $e->getMessage()
        ], 400);

    } catch (RuntimeException $e) {
        Flight::json([
            'error' => 'Currency service is temporarily unavailable.'
        ], 503);

    } catch (Throwable $e) {
        error_log('Unexpected currency service error.');

        Flight::json([
            'error' => 'Internal server error.'
        ], 500);
    }
});


// Swagger UI
Flight::route('GET /swagger', function () {
    Flight::response()->header(
        'Content-Type',
        'text/html; charset=UTF-8'
    );

    Flight::response()->write(
        file_get_contents(__DIR__ . '/docs/index.html')
    );
});

// OpenAPI JSON
Flight::route('GET /openapi.json', function () {
    Flight::response()->header(
        'Content-Type',
        'application/json'
    );

    Flight::response()->write(
        file_get_contents(__DIR__ . '/openapi.json')
    );
});


// ==================== USERS ====================

// GET ALL USERS - Admin only
Flight::route('GET /users', function () use ($userService) {
    try {
        $user = AuthMiddleware::requireUser();

        if ($user['role'] !== 'admin') {
            Flight::json(['error' => 'Access denied'], 403);
            return;
        }

        Flight::json($userService->getAll(), 200);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// GET USER BY ID - Admin or account owner
Flight::route('GET /users/@id:[0-9]+', function ($id) use ($userService) {
    try {
        $user = AuthMiddleware::requireUser();

        if (
            $user['role'] !== 'admin' &&
            (int)$user['id'] !== (int)$id
        ) {
            Flight::json(['error' => 'Access denied'], 403);
            return;
        }

        Flight::json($userService->getById((int)$id), 200);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// CREATE USER - Admin only
Flight::route('POST /users', function () use ($userService) {
    try {
        $user = AuthMiddleware::requireUser();

        if ($user['role'] !== 'admin') {
            Flight::json(['error' => 'Access denied'], 403);
            return;
        }

        $data = Flight::request()->data->getData();

        Flight::json($userService->create($data), 201);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// UPDATE USER - Admin or account owner
Flight::route('PUT /users/@id:[0-9]+', function ($id) use ($userService) {
    try {
        $user = AuthMiddleware::requireUser();

        if (
            $user['role'] !== 'admin' &&
            (int)$user['id'] !== (int)$id
        ) {
            Flight::json(['error' => 'Access denied'], 403);
            return;
        }

        $data = Flight::request()->data->getData();

        Flight::json(
            $userService->update((int)$id, $data),
            200
        );

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// DELETE USER - Admin only
Flight::route('DELETE /users/@id:[0-9]+', function ($id) use ($userService) {
    try {
        $user = AuthMiddleware::requireUser();

        if ($user['role'] !== 'admin') {
            Flight::json(['error' => 'Access denied'], 403);
            return;
        }

        if ((int)$user['id'] === (int)$id) {
            Flight::json([
                'error' => 'You cannot delete your own admin account'
            ], 400);
            return;
        }

        $userService->delete((int)$id);

        Flight::json([
            'success' => true,
            'message' => 'User deleted successfully'
        ], 200);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e);
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// ==========================================
// ORDER ITEMS ROUTES
// ==========================================

// GET all order items (Admin only)
Flight::route('GET /order-items', function () use ($orderItemService) {
    try {
        $user = AuthMiddleware::requireAdmin();

        Flight::json($orderItemService->getAll($user), 200);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// GET items belonging to an order
Flight::route('GET /orders/@id:[0-9]+/items', function ($id) use ($orderItemService) {
    try {
        $user = AuthMiddleware::requireUser();

        Flight::json(
            $orderItemService->getByOrderId((int)$id, $user),
            200
        );

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// GET a single order item
Flight::route('GET /order-items/@id:[0-9]+', function ($id) use ($orderItemService) {
    try {
        $user = AuthMiddleware::requireUser();

        Flight::json(
            $orderItemService->getById((int)$id, $user),
            200
        );

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// POST add an item to an existing order
Flight::route('POST /orders/@id:[0-9]+/items', function ($id) use ($orderItemService) {
    try {
        $user = AuthMiddleware::requireUser();
        $data = Flight::request()->data->getData();

        Flight::json(
            $orderItemService->create((int)$id, $data, $user),
            201
        );

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// PUT update order item quantity
Flight::route('PUT /order-items/@id:[0-9]+', function ($id) use ($orderItemService) {
    try {
        $user = AuthMiddleware::requireUser();
        $data = Flight::request()->data->getData();

        Flight::json(
            $orderItemService->update((int)$id, $data, $user),
            200
        );

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        Flight::json(['error' => 'Internal server error'], 500);
    }
});

// DELETE an order item
Flight::route('DELETE /order-items/@id:[0-9]+', function ($id) use ($orderItemService) {
    try {
        $user = AuthMiddleware::requireUser();

        $orderItemService->delete((int)$id, $user);

        Flight::json([
            'success' => true,
            'message' => 'Order item deleted successfully'
        ], 200);

    } catch (UnexpectedValueException $e) {
        Flight::json(['error' => $e->getMessage()], 401);
    } catch (DomainException $e) {
        Flight::json(['error' => $e->getMessage()], 403);
    } catch (InvalidArgumentException $e) {
        Flight::json(['error' => $e->getMessage()], 400);
    } catch (OutOfBoundsException $e) {
        Flight::json(['error' => $e->getMessage()], 404);
    } catch (Throwable $e) {
        error_log($e->getMessage());
        Flight::json(['error' => 'Internal server error'], 500);
    }
});









Flight::start();
