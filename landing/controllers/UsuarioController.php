<?php
require_once __DIR__ . '/../models/Usuario.php';

class UsuarioController {
    private $usuarioModel;

    public function __construct($pdo) {
        $this->usuarioModel = new Usuario($pdo);
    }

    public function listar() {
        return $this->usuarioModel->getAll();
    }

    public function ver($id) {
        return $this->usuarioModel->getById($id);
    }

    public function crear($data) {
        return $this->usuarioModel->create($data['nombre'] ?? '', $data['email'] ?? '');
    }

    public function actualizar($id, $data) {
        return $this->usuarioModel->update($id, $data['nombre'] ?? '', $data['email'] ?? '');
    }

    public function eliminar($id) {
        return $this->usuarioModel->delete($id);
    }
}
