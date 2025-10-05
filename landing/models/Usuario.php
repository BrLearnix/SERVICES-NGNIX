<?php
class Usuario {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    //obtenemos todos los usuarios
    public function getAll() {
        $stmt = $this->pdo->query("SELECT * FROM usuarios");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    //obtenemos un usuario por su ID
    public function getById($id) {
        $stmt = $this->pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }


    //creamos un nuevo usuario
    public function create($nombre, $email) {
        $stmt = $this->pdo->prepare("INSERT INTO usuarios(nombre,email) VALUES (?,?)");
        if($stmt->execute([$nombre,$email])){
            return $this->getById($this->pdo->lastInsertId());
        }
        return null;
    }

    //actualizamos un usuario existente
    public function update($id, $nombre, $email) {
        $stmt = $this->pdo->prepare("UPDATE usuarios SET nombre=?, email=? WHERE id=?");
        if($stmt->execute([$nombre,$email,$id])){
            return $this->getById($id);
        }
        return null;
    }


    //eliminamos un usuario por su ID
    public function delete($id) {
        $stmt = $this->pdo->prepare("DELETE FROM usuarios WHERE id=?");
        return $stmt->execute([$id]);
    }
}
