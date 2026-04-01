<?php
namespace es\ucm\fdi\aw\Formularios;

use es\ucm\fdi\aw\Categoria\CategoriaAppService;

class FormularioCategoria extends Formulario {
    private $idCategoria;

    public function __construct($idCategoria = null) {
        $this->idCategoria = $idCategoria;
        parent::__construct('formCat', [
            'urlRedireccion' => 'listarCategorias.php',
            'enctype' => 'multipart/form-data'
        ]);
    }

    protected function generaCamposFormulario(&$datos) {
        $service = new CategoriaAppService();
        
        $nombre = $datos['nombre'] ?? '';
        $desc = $datos['descripcion'] ?? '';

        if ($this->idCategoria && empty($datos)) {
            $cat = $service->getCategoria($this->idCategoria);
            if ($cat) {
                $nombre = $cat->nombre;
                $desc = $cat->descripcion;
            }
        }

        $nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');

        return <<<EOS
        <fieldset>
            <legend>Datos de la Categoría</legend>
            <input type="hidden" name="idCategoria" value="{$this->idCategoria}">
            
            <div class="grupo-control">
                <label>Nombre de la Categoría:</label>
                <input type="text" name="nombre" value="$nombre" required>
            </div>

            <div class="grupo-control">
                <label>Descripción:</label>
                <textarea name="descripcion" rows="4">$desc</textarea>
            </div>

            <div class="grupo-control">
                <label>Imagen representativa:</label>
                <input type="file" name="imagen" accept="image/*">
            </div>

            <button type="submit" class="btn-primario">Guardar Categoría</button>
        </fieldset>
EOS;
    }

    protected function procesaFormulario(&$datos) {
        $service = new CategoriaAppService();
        $id = $datos['idCategoria'] ?? null;
        $nombre = trim($datos['nombre'] ?? '');
        $desc = trim($datos['descripcion'] ?? '');
        $nombre = htmlspecialchars($nombre, ENT_QUOTES, 'UTF-8');
        $desc = htmlspecialchars($desc, ENT_QUOTES, 'UTF-8');
        
        // Handle image upload
        $nombreImagen = "default_cat.png";
        if (isset($_FILES['imagen']) && $_FILES['imagen']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['imagen'];
            
            // Check MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
                $this->errores[] = 'La imagen debe ser JPEG, PNG, GIF o WebP';
                return;
            }
            
            // Check file size (max 2MB)
            if ($file['size'] > 2 * 1024 * 1024) {
                $this->errores[] = 'La imagen no puede exceder 2MB';
                return;
            }
            
            // Save file
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $nombreImagen = "cat_" . uniqid() . "." . $extension;
            $rutaDestino = RAIZ_APP . '/IMG/categorias/' . $nombreImagen;
            if (!file_exists(dirname($rutaDestino))) {
                mkdir(dirname($rutaDestino), 0777, true);
            }
            move_uploaded_file($file['tmp_name'], $rutaDestino);
        }

        if (empty($nombre)) {
            $this->errores['nombre'] = "El nombre es obligatorio.";
        }

        if (count($this->errores) === 0) {
            if ($id) {
                $res = $service->actualizarCategoria($id, $nombre, $desc, $nombreImagen);
            } else {
                $res = $service->crearCategoria($nombre, $desc, $nombreImagen);
            }

            if (!$res) {
                $this->errores[] = "Error al guardar la categoría en la base de datos.";
            }
        }
    }
}