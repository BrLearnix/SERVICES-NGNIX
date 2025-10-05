<?php
require_once __DIR__ . '/../controllers/UsuarioController.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=utf-8');

$controller = new UsuarioController($pdo);
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);
$id = $_GET['id'] ?? null;

switch($method){
    case 'GET':
        if($id){
            $usuario = $controller->ver($id);
            if($usuario){
                echo json_encode(['status'=>'success','data'=>$usuario], JSON_PRETTY_PRINT);
            } else {
                http_response_code(404);
                echo json_encode(['status'=>'error','message'=>'Usuario no encontrado']);
            }
        } else {
            echo json_encode(['status'=>'success','data'=>$controller->listar()], JSON_PRETTY_PRINT);
        }
        break;

    case 'POST':
        $nuevo = $controller->crear($input);
        if($nuevo){
            http_response_code(201);
            echo json_encode(['status'=>'success','data'=>$nuevo], JSON_PRETTY_PRINT);
        } else {
            http_response_code(400);
            echo json_encode(['status'=>'error','message'=>'No se pudo crear el usuario']);
        }
        break;

    case 'PUT':
        if(!$id){
            http_response_code(400);
            echo json_encode(['status'=>'error','message'=>'Falta el ID']);
            break;
        }
        $actualizado = $controller->actualizar($id, $input);
        if($actualizado){
            echo json_encode(['status'=>'success','data'=>$actualizado], JSON_PRETTY_PRINT);
        } else {
            http_response_code(400);
            echo json_encode(['status'=>'error','message'=>'No se pudo actualizar']);
        }
        break;

    case 'DELETE':
        if(!$id){
            http_response_code(400);
            echo json_encode(['status'=>'error','message'=>'Falta el ID']);
            break;
        }
        if($controller->eliminar($id)){
            echo json_encode(['status'=>'success','message'=>'Usuario eliminado'], JSON_PRETTY_PRINT);
        } else {
            http_response_code(400);
            echo json_encode(['status'=>'error','message'=>'No se pudo eliminar']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['status'=>'error','message'=>'Método no permitido']);
        break;
}
