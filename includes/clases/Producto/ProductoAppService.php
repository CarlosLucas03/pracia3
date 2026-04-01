<?php
namespace es\ucm\fdi\aw\Producto;

class ProductoAppService {
    private $dao;

    public function __construct() {
        $this->dao = new ProductoDAO();
    }

    /** Devuelve los productos visibles para los clientes */
    public function getCarta() {
        return $this->dao->listarTodos();
    }

    public function getProducto($id) {
        return $this->dao->buscarPorId($id);
    }

    /** Crea un producto desde los datos del formulario */
    public function registrarProducto($datos) {
        $precioBase = (float)$datos['precio_base'];
        $iva = (float)($datos['iva'] ?? 21);
        
        // Validate price > 0
        if ($precioBase <= 0) {
            throw new \Exception('El precio debe ser mayor a 0');
        }
        
        // Validate IVA range
        if ($iva < 0 || $iva > 100) {
            throw new \Exception('El IVA debe estar entre 0 y 100');
        }
        
        $p = new ProductoDTO();
        $p->nombre = $datos['nombre'];
        $p->descripcion = $datos['descripcion'];
        $p->categoria_id = $datos['categoria_id'];
        $p->imagen_principal = $datos['imagen_principal'] ?? 'default.jpg';
        $p->imagenes = $datos['imagenes_adicionales'] ?? [];
        $p->precio_base = $precioBase;
        $p->iva = $iva;
        $p->disponible = isset($datos['disponible']) && $datos['disponible'];
        $p->ofertado = true;

        return $this->dao->crear($p);
    }

    /** Cambia si un producto tiene stock o no sin borrarlo */
    public function alternarDisponibilidad($id) {
        $p = $this->dao->buscarPorId($id);
        if ($p) {
            $p->disponible = !$p->disponible;
            return $this->dao->actualizar($p);
        }
        return false;
    }

    public function actualizarProducto($id, $datos) {
        $p = $this->dao->buscarPorId($id);
        if ($p) {
            $precioBase = (float)$datos['precio_base'];
            $iva = (float)$datos['iva'];
            
            // Validate price > 0
            if ($precioBase <= 0) {
                throw new \Exception('El precio debe ser mayor a 0');
            }
            
            // Validate IVA range
            if ($iva < 0 || $iva > 100) {
                throw new \Exception('El IVA debe estar entre 0 y 100');
            }
            
            $p->nombre = $datos['nombre'];
            $p->descripcion = $datos['descripcion'];
            $p->categoria_id = $datos['categoria_id'];
            
            // Solo actualizamos imagen principal si se ha subido una nueva
            if (!empty($datos['imagen_principal'])) {
                $p->imagen_principal = $datos['imagen_principal'];
            }
            
            // Imágenes adicionales
            if (!empty($datos['imagenes_adicionales'])) {
                $this->dao->guardarImagenes($p->id, $datos['imagenes_adicionales']);
            }
            
            $p->precio_base = $precioBase;
            $p->iva = $iva;
            $p->disponible = $datos['disponible'];
            
            return $this->dao->actualizar($p);
        }
        return false;
    }

    /** Retira un producto de la carta (ofertado = false) */
    public function retirarDeLaCarta($id) {
        $p = $this->dao->buscarPorId($id);
        if ($p) {
            $p->ofertado = false;
            return $this->dao->actualizar($p);
        }
        return false;
    }
}