<?php
namespace es\ucm\fdi\aw\Formularios;
use es\ucm\fdi\aw\Usuarios\Usuario;
use es\ucm\fdi\aw\Usuarios\UsuarioAppService;
use es\ucm\fdi\aw\Usuarios\UsuarioDAO;

class FormularioRegistro extends Formulario {
    public function __construct() {
        parent::__construct('registro', [
            'urlRedireccion' => RUTA_RAIZ . 'inicio.php',
            'enctype' => 'multipart/form-data'
        ]);
    }

    protected function generaCamposFormulario(&$datos) {
        return <<<EOS
        <div class="contenedor-formulario-fdi">
            <fieldset class="form-ajustado">
                <legend>Nuevo Usuario</legend>
                <div class="bloque-entrada"><label>Nombre de usuario</label><input type="text" name="nombreUsuario" required /></div>
                <div class="bloque-entrada"><label>Email</label><input type="email" name="email" required /></div>
                <div class="bloque-entrada"><label>Nombre</label><input type="text" name="nombre" required /></div>
                <div class="bloque-entrada"><label>Apellidos</label><input type="text" name="apellidos" required /></div>
                <div class="bloque-entrada"><label>Avatar</label><input type="file" name="avatar" accept="image/*" required /></div>
                <div class="bloque-entrada"><label>Contraseña</label><input type="password" name="password" required pattern="^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).{8,}$" title="Mín 8 caracteres, 1 mayúscula, 1 minúscula, 1 número" /></div>
                <div class="bloque-entrada"><label>Repite contraseña</label><input type="password" name="password2" required /></div>
                <button type="submit" class="boton-rojo">Registrarse</button>
            </fieldset>
        </div>
EOS;
    }

    protected function procesaFormulario(&$datos) {
        $this->errores = [];
        $email = $datos['email'] ?? '';
        $password = $datos['password'] ?? '';
        
        // Email validation
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->errores[] = 'Email inválido';
            return false;
        }
        
        // Password strength validation: min 8 chars, 1 uppercase, 1 lowercase, 1 number
        if (!preg_match('/^(?=.*[A-Z])(?=.*[a-z])(?=.*\d).{8,}$/', $password)) {
            $this->errores[] = 'Contraseña debe tener mín 8 caracteres, 1 mayúscula, 1 minúscula, 1 número';
            return false;
        }
        
        if ($password !== ($datos['password2'] ?? '')) {
            $this->errores[] = 'Las contraseñas no coinciden';
            return false;
        }
        
        // Handle avatar file upload
        $avatarData = null;
        if (isset($_FILES['avatar'])) {
            $file = $_FILES['avatar'];
            
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $this->errores[] = 'Error al subir el archivo de avatar';
                return false;
            }
            
            // Check MIME type
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mimeType = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            
            if (!in_array($mimeType, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'])) {
                $this->errores[] = 'El archivo debe ser una imagen (JPEG, PNG, GIF o WebP)';
                return false;
            }
            
            // Check file size (max 2MB)
            if ($file['size'] > 2 * 1024 * 1024) {
                $this->errores[] = 'El archivo no puede exceder 2MB';
                return false;
            }
            
            $avatarData = $file;
        }
        
        if (count($this->errores) > 0) return false;
        
        $service = new UsuarioAppService();
        $dao = new UsuarioDAO();
        $dto = $service->registro(trim($datos['nombreUsuario']), trim($email), $datos['nombre'], $datos['apellidos'], $password, $avatarData);
        if ($dto) {
            $roles = $dao->obtenerRoles($dto->id);
            $usuarioSesion = Usuario::construirDesdeDTO($dto, $roles);
            $usuarioSesion->guardaEnSesion();
            return true;
        }
        return false;
    }
}