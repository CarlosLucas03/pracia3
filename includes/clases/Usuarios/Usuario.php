<?php
namespace es\ucm\fdi\aw\Usuarios;

use es\ucm\fdi\aw\Aplicacion;

class Usuario
{
    private $id;
    private $nombreUsuario;
    private $email;
    private $nombre;
    private $apellidos;
    private $password;
    private $avatar;
    private $tipoAvatar;
    private $fechaRegistro;
    private $activo;
    private $roles = [];
    private $rolActual;
    
    // Constructor vacío para el método buscaUsuario (creación por factory)
    private function __construct() {}
    
    // Constructor con parámetros para cuando tenemos todos los datos
    public static function construirDesdeDTO($dto, $roles)
    {
        $usuario = new self();
        $usuario->id = $dto->id;
        $usuario->nombreUsuario = $dto->nombreUsuario;
        $usuario->email = $dto->email;
        $usuario->nombre = $dto->nombre;
        $usuario->apellidos = $dto->apellidos;
        $usuario->password = $dto->password;
        $usuario->avatar = $dto->avatar;
        $usuario->tipoAvatar = $dto->tipoAvatar;
        $usuario->fechaRegistro = $dto->fechaRegistro;
        $usuario->activo = $dto->activo;
        $usuario->roles = $roles;
        
        // Asignar rol con mayor prioridad
        $maxPrio = -1;
        foreach ($roles as $rol) {
            if ($rol['prioridad'] > $maxPrio) {
                $maxPrio = $rol['prioridad'];
                $usuario->rolActual = $rol['nombre'];
            }
        }
        
        return $usuario;
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getNombreUsuario() { return $this->nombreUsuario; }
    public function getEmail() { return $this->email; }
    public function getNombre() { return $this->nombre; }
    public function getApellidos() { return $this->apellidos; }
    public function getNombreCompleto() { return $this->nombre . ' ' . $this->apellidos; }
    public function getAvatar() { return $this->avatar; }
    public function getRolActual() { return $this->rolActual; }
    
    // Comprueba si tiene un rol específico
    public function tieneRol($rolId)
    {
        foreach ($this->roles as $rol) {
            if ($rol['id'] == $rolId) return true;
        }
        return false;
    }
    
    // Comprueba si tiene permiso según prioridad mínima
    public function tienePermiso($prioridadMinima)
    {
        foreach ($this->roles as $rol) {
            if ($rol['prioridad'] >= $prioridadMinima) return true;
        }
        return false;
    }
    
    // Busca un usuario por nombre de usuario o email
    public static function buscaUsuario($identificador)
    {
        try {
            $app = Aplicacion::getInstance();
            $conn = $app->getConexionBd();
            
            $stmt = $conn->prepare(
                "SELECT * FROM Usuarios WHERE nombreUsuario = ? OR email = ?"
            );
            $stmt->bind_param('ss', $identificador, $identificador);
            $stmt->execute();
            
            $rs = $stmt->get_result();
            
            if ($rs && $rs->num_rows > 0) {
                $fila = $rs->fetch_assoc();
                $usuario = new self();
                $usuario->id = $fila['id'];
                $usuario->nombreUsuario = $fila['nombreUsuario'];
                $usuario->email = $fila['email'];
                $usuario->nombre = $fila['nombre'];
                $usuario->apellidos = $fila['apellidos'];
                $usuario->password = $fila['password'];
                $usuario->avatar = $fila['avatar'];
                $usuario->tipoAvatar = $fila['tipoAvatar'];
                $usuario->fechaRegistro = $fila['fechaRegistro'];
                $usuario->activo = $fila['activo'];
                
                $usuario->cargaRoles();
                
                $rs->free();
                $stmt->close();
                return $usuario;
            }
            $stmt->close();
            return false;
            
        } catch (\Exception $e) {
            error_log("Error en buscaUsuario: " . $e->getMessage());
            return false;
        }
    }
    
    // Carga los roles del usuario desde la BD
    private function cargaRoles()
    {
        try {
            $app = Aplicacion::getInstance();
            $conn = $app->getConexionBd();
            
            $query = sprintf(
                "SELECT r.* FROM Roles r 
                 JOIN UsuarioRoles ur ON r.id = ur.rol_id 
                 WHERE ur.usuario_id = %d",
                $this->id
            );
            
            $rs = $conn->query($query);
            
            if ($rs) {
                $this->roles = [];
                while ($fila = $rs->fetch_assoc()) {
                    $this->roles[] = $fila;
                    if ($this->rolActual === null) {
                        $this->rolActual = $fila['id'];
                    }
                }
                $rs->free();
            }
        } catch (\Exception $e) {
            error_log("Error en cargaRoles: " . $e->getMessage());
        }
    }
    
    // Comprueba si la contraseña es correcta
    public function compruebaPassword($password)
    {
        return password_verify($password, $this->password);
    }
    
    // Login de usuario
    public static function login($identificador, $password)
    {
        $usuario = self::buscaUsuario($identificador);
        
        if ($usuario && $usuario->compruebaPassword($password)) {
            return $usuario;
        }
        
        return false;
    }
    
    // Guarda el usuario en sesión
    public function guardaEnSesion()
{
    $_SESSION['login'] = true;
    $_SESSION['idUsuario'] = $this->id;  
    $_SESSION['nombre'] = $this->nombre;
    $_SESSION['nombreUsuario'] = $this->nombreUsuario;
    $_SESSION['rol'] = $this->rolActual;
    
    $rolNombres = [1 => 'Cliente', 2 => 'Camarero', 3 => 'Cocinero', 4 => 'Gerente'];
    $_SESSION['rolNombre'] = $rolNombres[$this->rolActual] ?? 'Usuario';
    
    $_SESSION['esCliente'] = $this->tieneRol(1);
    $_SESSION['esCamarero'] = $this->tieneRol(2);
    $_SESSION['esCocinero'] = $this->tieneRol(3);
    $_SESSION['esAdmin'] = $this->tieneRol(4);

    error_log("Sesión guardada. ID Usuario: " . $this->id);
}
    
    // Cierra la sesión
    public static function logout()
    {
        $_SESSION = [];
        session_destroy();
    }

    public function actualiza($datos)
{
    try {
        $app = Aplicacion::getInstance();
        $conn = $app->getConexionBd();
        
        // Build prepared statement dynamically
        $campos = [];
        $tipos = '';
        $valores = [];
        
        if (isset($datos['nombre'])) {
            $campos[] = "nombre = ?";
            $tipos .= 's';
            $valores[] = $datos['nombre'];
            $this->nombre = $datos['nombre'];
        }
        if (isset($datos['apellidos'])) {
            $campos[] = "apellidos = ?";
            $tipos .= 's';
            $valores[] = $datos['apellidos'];
            $this->apellidos = $datos['apellidos'];
        }
        if (isset($datos['email'])) {
            $campos[] = "email = ?";
            $tipos .= 's';
            $valores[] = $datos['email'];
            $this->email = $datos['email'];
        }
        if (isset($datos['avatar'])) {
            $campos[] = "avatar = ?";
            $tipos .= 's';
            $valores[] = $datos['avatar'];
            $this->avatar = $datos['avatar'];
        }
        if (isset($datos['password'])) {
            $passwordHash = password_hash($datos['password'], PASSWORD_DEFAULT);
            $campos[] = "password = ?";
            $tipos .= 's';
            $valores[] = $passwordHash;
            $this->password = $passwordHash;
        }
        if (isset($datos['nombreUsuario'])) {
            $campos[] = "nombreUsuario = ?";
            $tipos .= 's';
            $valores[] = $datos['nombreUsuario'];
            $this->nombreUsuario = $datos['nombreUsuario'];
        }
        if (isset($datos['activo'])) {
            $campos[] = "activo = ?";
            $tipos .= 'i';
            $valores[] = (int)$datos['activo'];
            $this->activo = (bool)$datos['activo'];
        }
        
        if (empty($campos)) {
            return true;
        }
        
        $tipos .= 'i'; // Add type for id parameter
        $valores[] = $this->id;
        
        $query = "UPDATE Usuarios SET " . implode(', ', $campos) . " WHERE id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param($tipos, ...$valores);
        $result = $stmt->execute();
        $stmt->close();
        
        return $result;
        
    } catch (\Exception $e) {
        error_log("Error en actualiza usuario: " . $e->getMessage());
        return false;
    }
}
public static function buscaUsuarioPorId($id)
{
    try {
        $app = Aplicacion::getInstance();
        $conn = $app->getConexionBd();
        
        error_log("buscaUsuarioPorId - ID recibido: " . $id);
        
        $stmt = $conn->prepare("SELECT nombreUsuario FROM Usuarios WHERE id = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $rs = $stmt->get_result();

        if ($rs && $rs->num_rows > 0) {
            $fila = $rs->fetch_assoc();
            error_log("Usuario encontrado en BD: " . $fila['nombreUsuario']);
            $usuario = self::buscaUsuario($fila['nombreUsuario']);
            error_log("Resultado buscaUsuario: " . ($usuario ? 'OK' : 'NULL'));
            $rs->free();
            $stmt->close();
            return $usuario;
        } else {
            error_log("No se encontró usuario con ID: " . $id);
            if ($conn->error) {
                error_log("Error BD: " . $conn->error);
            }
        }
        
        $stmt->close();
        return false;
        
    } catch (\Exception $e) {
        error_log("Error en buscaUsuarioPorId: " . $e->getMessage());
        return false;
    }
}

public function cambiaRol($nuevoRolId)
{
    try {
        $app = Aplicacion::getInstance();
        $conn = $app->getConexionBd();
        
        // Eliminar roles actuales
        $stmtDel = $conn->prepare("DELETE FROM UsuarioRoles WHERE usuario_id = ?");
        $stmtDel->bind_param('i', $this->id);
        $stmtDel->execute();
        $stmtDel->close();
        
        // Insertar nuevo rol
        $stmtInsert = $conn->prepare("INSERT INTO UsuarioRoles(usuario_id, rol_id) VALUES(?, ?)");
        $stmtInsert->bind_param('ii', $this->id, $nuevoRolId);
        
        if ($stmtInsert->execute()) {
            $stmtInsert->close();
            // Recargar roles del usuario
            $this->cargaRoles();
            return true;
        }
        $stmtInsert->close();
        
        return false;
        
    } catch (\Exception $e) {
        error_log("Error en cambiaRol: " . $e->getMessage());
        return false;
    }
}

public static function crea($datos)
{
    try {
        $app = Aplicacion::getInstance();
        $conn = $app->getConexionBd();
        
        // Validar datos obligatorios
        $camposObligatorios = ['nombreUsuario', 'email', 'nombre', 'apellidos', 'password'];
        foreach ($camposObligatorios as $campo) {
            if (empty($datos[$campo])) {
                error_log("Error en crea usuario: campo obligatorio '$campo' vacío");
                return false;
            }
        }
        
        // Hashear contraseña
        $passwordHash = password_hash($datos['password'], PASSWORD_DEFAULT);
        
        // Avatar por defecto
        $avatar = $datos['avatar'] ?? 'default.png';
        $tipoAvatar = $datos['tipoAvatar'] ?? 'defecto';
        
        // Insertar usuario using prepared statement
        $stmt = $conn->prepare(
            "INSERT INTO usuarios (nombreUsuario, email, nombre, apellidos, password, avatar, tipoAvatar, activo) 
             VALUES (?, ?, ?, ?, ?, ?, ?, 1)"
        );
        $stmt->bind_param('sssssss',
            $datos['nombreUsuario'],
            $datos['email'],
            $datos['nombre'],
            $datos['apellidos'],
            $passwordHash,
            $avatar,
            $tipoAvatar
        );
        
        if ($stmt->execute()) {
            $idUsuario = $conn->insert_id;
            $stmt->close();
            
            // Asignar rol cliente por defecto
            $stmtRol = $conn->prepare(
                "INSERT INTO UsuarioRoles (usuario_id, rol_id) VALUES (?, ?)"
            );
            $rolId = 1; // ROL_CLIENTE
            $stmtRol->bind_param('ii', $idUsuario, $rolId);
            
            if ($stmtRol->execute()) {
                $stmtRol->close();
                return self::buscaUsuario($datos['nombreUsuario']);
            } else {
                error_log("Error al asignar rol: " . $conn->error);
                $stmtRol->close();
                return false;
            }
        } else {
            error_log("Error al crear usuario: " . $conn->error);
            $stmt->close();
            return false;
        }
        
    } catch (\Exception $e) {
        error_log("Error en crea usuario: " . $e->getMessage());
        return false;
    }
}

}
?>