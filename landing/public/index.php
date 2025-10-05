<?php
header('Content-Type: application/json');

// Incluimos la configuración y el controlador
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../controllers/UsuarioController.php';

// $pdo ya existe gracias a database.php
$controller = new UsuarioController($pdo);

// Obtener la ruta y método HTTP
$uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri = rtrim($uri, '/');
$method = $_SERVER['REQUEST_METHOD'];

// Rutas API
if ($uri === '/api/usuarios') {
    switch ($method) {
        case 'GET':
            echo json_encode($controller->listar());
            break;

        case 'POST':
            $data = json_decode(file_get_contents('php://input'), true);
            echo json_encode($controller->crear($data));
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
            break;
    }

} elseif (preg_match('#^/api/usuarios/(\d+)$#', $uri, $matches)) {
    $id = (int)$matches[1];

    switch ($method) {
        case 'GET':
            echo json_encode($controller->ver($id));
            break;

        case 'PUT':
            $data = json_decode(file_get_contents('php://input'), true);
            echo json_encode($controller->actualizar($id, $data));
            break;

        case 'DELETE':
            echo json_encode($controller->eliminar($id));
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Método no permitido']);
            break;
    }

} else {
    http_response_code(404);
    echo json_encode(['error' => 'Ruta no encontrada']);
}
