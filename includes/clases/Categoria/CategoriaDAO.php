<?php
namespace es\ucm\fdi\aw\Categoria;
use es\ucm\fdi\aw\Aplicacion;

class CategoriaDAO {
    
    public function listarCategorias() {
        $conn = Aplicacion::getInstance()->getConexionBd();
        $query = "SELECT * FROM Categorias ORDER BY nombre ASC";
        $rs = $conn->query($query);
        $categorias = [];
        while ($fila = $rs->fetch_assoc()) {
            $categorias[] = new CategoriaDTO($fila['nombre'], $fila['descripcion'], $fila['imagen'], $fila['id']);
        }
        $rs->free();
        return $categorias;
    }

    public function buscaPorId($id) {
        $conn = Aplicacion::getInstance()->getConexionBd();
        $query = sprintf("SELECT * FROM Categorias WHERE id=%d", $id);
        $rs = $conn->query($query);
        if ($rs && $rs->num_rows == 1) {
            $fila = $rs->fetch_assoc();
            $cat = new CategoriaDTO($fila['nombre'], $fila['descripcion'], $fila['imagen'], $fila['id']);
            $rs->free();
            return $cat;
        }
        return null;
    }
 
    public function crear(CategoriaDTO $dto) {
        $conn = Aplicacion::getInstance()->getConexionBd();
        $stmt = $conn->prepare("INSERT INTO Categorias (nombre, descripcion, imagen) VALUES (?, ?, ?)");
        $stmt->bind_param('sss', $dto->nombre, $dto->descripcion, $dto->imagen);
        if ($stmt->execute()) {
            $dto->id = $conn->insert_id;
            $stmt->close();
            return $dto;
        }
        $stmt->close();
        return false;
    }

    public function actualizar(CategoriaDTO $dto) {
        $conn = Aplicacion::getInstance()->getConexionBd();
        $stmt = $conn->prepare("UPDATE Categorias SET nombre = ?, descripcion = ?, imagen = ? WHERE id = ?");
        $stmt->bind_param('sssi', $dto->nombre, $dto->descripcion, $dto->imagen, $dto->id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }

    public function borrar($id) {
        $conn = Aplicacion::getInstance()->getConexionBd();
        $stmt = $conn->prepare("DELETE FROM Categorias WHERE id = ?");
        $stmt->bind_param('i', $id);
        $result = $stmt->execute();
        $stmt->close();
        return $result;
    }
}
?>