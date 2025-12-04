<?php
require_once __DIR__ . '/../utils/Response.php';

// Mostrar errores (solo en dev)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

/* ==========================
   CORS
========================== */
$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';

header("Access-Control-Allow-Origin: $origin");
header("Access-Control-Allow-Credentials: true");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: *");

// Fuerza respuesta JSON SIEMPRE
header("Content-Type: application/json; charset=UTF-8");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

/* ==========================
   HELPERS
========================== */

function readBody() {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?: [];
}

function getBearerToken() {
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        if (!empty($headers['Authorization']) &&
            preg_match('/Bearer\s+(\S+)/', $headers['Authorization'], $m)) {
            return $m[1];
        }
    }

    if (!empty($_SERVER['HTTP_AUTHORIZATION']) &&
        preg_match('/Bearer\s+(\S+)/', $_SERVER['HTTP_AUTHORIZATION'], $m)) {
        return $m[1];
    }

    if (!empty($_SERVER['REDIRECT_HTTP_AUTHORIZATION']) &&
        preg_match('/Bearer\s+(\S+)/', $_SERVER['REDIRECT_HTTP_AUTHORIZATION'], $m)) {
        return $m[1];
    }

    return null;
}

/* ==========================
   CONTROLADORES
========================== */
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/ProductController.php';
require_once __DIR__ . '/../controllers/CarritoController.php';
require_once __DIR__ . '/../controllers/CompraController.php';
require_once __DIR__ . '/../controllers/TicketController.php';

$userController = new UserController();
$productController = new ProductController();
$carritoController = new CarritoController();
$compraController = new CompraController();
$ticketController = new TicketController();

/* ==========================
   URI NORMALIZACIÓN
========================== */

$uri = $_SERVER['REQUEST_URI'];

// Eliminar /api_proyecto/public y también /index.php
$uri = str_replace(['/api_proyecto/public', '/index.php'], '', $uri);

// Quitar query strings
$uri = strtok($uri, '?');

// Quitar barra final
$uri = rtrim($uri, '/');

// Método
$method = $_SERVER['REQUEST_METHOD'];

/* ==========================
   RUTAS
========================== */

switch (true) {

    /* USERS */
    case $uri === '/users/login' && $method === 'POST':
        $userController->login(readBody());
        break;

    case $uri === '/users/register' && $method === 'POST':
        $userController->register(readBody());
        break;

    /* PRODUCTS */
    case $uri === '/products' && $method === 'GET':
        $productController->getAll();
        break;

    /* ADMIN CRUD */
    case $uri === '/products' && $method === 'POST':
        $productController->create();
        break;

    case preg_match('/^\/products\/(\d+)$/', $uri, $m) &&
         $method === 'POST' &&
         isset($_POST['_method']) &&
         $_POST['_method'] === 'PUT':
        
        $productController->update((int)$m[1]);
        break;

    case preg_match('/^\/products\/(\d+)$/', $uri, $m) &&
         $method === 'DELETE':
        
        $productController->delete((int)$m[1]);
        break;

    /* CARRITO */
    case $uri === '/carrito' && $method === 'GET':
        $carritoController->obtener(getBearerToken());
        break;

    case $uri === '/carrito/agregar' && $method === 'POST':
        $carritoController->agregar(getBearerToken(), readBody());
        break;

    case preg_match('/^\/carrito\/actualizar\/(\d+)$/', $uri, $m) &&
         $method === 'PUT':
        
        $carritoController->actualizar(getBearerToken(), (int)$m[1], readBody());
        break;

    case preg_match('/^\/carrito\/eliminar\/(\d+)$/', $uri, $m) &&
         $method === 'DELETE':
        
        $carritoController->eliminar(getBearerToken(), (int)$m[1]);
        break;

    case $uri === '/carrito/vaciar' && $method === 'DELETE':
        $carritoController->vaciar(getBearerToken());
        break;

    /* COMPRAS */
    case $uri === '/compras/finalizar' && $method === 'POST':
        $compraController->finalizarCompra(getBearerToken());
        break;

    case $uri === '/compras' && $method === 'GET':
        $compraController->listarCompras(getBearerToken());
        break;

    /* TICKETS */
    case preg_match('/^\/ticket\/compra\/(\d+)$/', $uri, $m) &&
         $method === 'GET':
        
        $ticketController->obtenerPorCompra((int)$m[1]);
        break;

    case preg_match('/^\/ticket\/([A-Za-z0-9\-]+)$/', $uri, $m) &&
         $method === 'GET':
        
        $ticketController->descargar($m[1]);
        break;

    /* 404 */
    default:
        Response::json([
            "error" => "Ruta no encontrada",
            "uri"   => $uri,
            "method" => $method
        ], 404);
        break;
}
