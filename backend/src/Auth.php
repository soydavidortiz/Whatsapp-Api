<?php
require_once __DIR__ . '/../config/db.php';
class Auth {
    private $conn;
    
public function __construct() {
    try {
        $this->conn = getDBConnection();
        if ($this->conn === null) {
            throw new PDOException("getDBConnection() devolvió null");
        }
        $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        error_log("✅ [AUTH] Conexión DB establecida exitosamente");
    } catch (PDOException $e) {
        error_log("❌ [AUTH] Error conexión DB: " . $e->getMessage());
        die("Error de conexión a la base de datos en Auth. Por favor, inténtelo de nuevo más tarde.");
    } catch (Exception $e) {
        error_log("❌ [AUTH] Error general: " . $e->getMessage());
        die("Error del sistema. Por favor, inténtelo de nuevo más tarde.");
    }
    
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
}

    /**
     * Registra un nuevo usuario en la base de datos.
     * @param string $name Nombre completo del usuario.
     * @param string $email Correo electrónico del usuario (debe ser único).
     * @param string $whatsapp Número de WhatsApp del usuario (opcional, debe ser único).
     * @param string $username Nombre de usuario (debe ser único).
     * @param string $password Contraseña en texto plano.
     * @param array $permissions Permisos iniciales (chat_access, contacts_access, templates_access).
     * @return bool True si el registro fue exitoso, false en caso contrario.
     */
    public function register($name, $email, $whatsapp, $username, $password, $permissions = []) {
        // error_log("DEBUG: Intentando registrar usuario: " . $username);
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        try {
            $this->conn->beginTransaction();
            $stmt = $this->conn->prepare("INSERT INTO users (name, email, whatsapp, username, password_hash) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $email, $whatsapp, $username, $hashed_password]);
            $user_id = $this->conn->lastInsertId();
            // error_log("DEBUG: Usuario '{$username}' insertado con ID: {$user_id}");
            $chat_access =      $permissions['chat_access'] ?? false;
            $contacts_access =  $permissions['contacts_access'] ?? false;
            $templates_access = $permissions['templates_access'] ?? false;
            $robots_access =    $permissions['robots_access'] ?? false;
            $stmt = $this->conn->prepare("INSERT INTO user_permissions (user_id, chat_access, contacts_access, templates_access, robots_access) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$user_id, $chat_access, $contacts_access, $templates_access, $robots_access]);
            // error_log("DEBUG: Permisos insertados para usuario '{$username}'.");
            $this->conn->commit();
            error_log("INFO: Registro de usuario '{$username}' completado con éxito.");
            return true;
        } catch (PDOException $e) {
            $this->conn->rollBack();
            // error_log("ERROR: Falló el registro del usuario '{$username}': " . $e->getMessage());
            if ($e->getCode() == 23000) { // SQLSTATE for integrity constraint violation
                if (strpos($e->getMessage(), 'username') !== false) {
                    throw new Exception("El nombre de usuario '{$username}' ya está en uso.");
                } elseif (strpos($e->getMessage(), 'email') !== false) {
                    throw new Exception("El correo electrónico '{$email}' ya está registrado.");
                } elseif (strpos($e->getMessage(), 'whatsapp') !== false) {
                    throw new Exception("El número de WhatsApp '{$whatsapp}' ya está registrado.");
                }
            }
            throw new Exception("Error al registrar el usuario: " . $e->getMessage());
        }
    }
    
    
    /**
     * 🤖 Activar robot automáticamente
     */
    private function autoActivateRobot() {
        try {
            // Verificar si el usuario tiene permisos de robots
            if (!isset($_SESSION['permissions']['robots']) || !$_SESSION['permissions']['robots']) {
                return; // Si no tiene permisos, no activar
            }

            // Activar el robot en la base de datos
            $stmt = $this->conn->prepare("
                INSERT INTO robot_config (config_key, config_value, active, updated_at) 
                VALUES ('enabled', '1', 1, NOW())
                ON DUPLICATE KEY UPDATE 
                config_value = '1', 
                active = 1, 
                updated_at = NOW()
            ");
            $stmt->execute();

            // Actualizar heartbeat
            $stmt = $this->conn->prepare("
                INSERT INTO robot_config (config_key, config_value, active, updated_at) 
                VALUES ('last_heartbeat', ?, 1, NOW())
                ON DUPLICATE KEY UPDATE 
                config_value = ?, 
                updated_at = NOW()
            ");
            $heartbeat = date('Y-m-d H:i:s');
            $stmt->execute([$heartbeat, $heartbeat]);

            // Configurar auto-activación
            $stmt = $this->conn->prepare("
                INSERT INTO robot_config (config_key, config_value, active, updated_at) 
                VALUES ('auto_activate', '1', 1, NOW())
                ON DUPLICATE KEY UPDATE 
                config_value = '1', 
                active = 1, 
                updated_at = NOW()
            ");
            $stmt->execute();

            error_log("✅ [AUTH] Robot activado automáticamente para usuario: " . $_SESSION['username']);
            
        } catch (Exception $e) {
            error_log("❌ [AUTH] Error activando robot: " . $e->getMessage());
        }
    }    
    

    /**
     * Autentica a un usuario y establece la sesión.
     * @param string $username Nombre de usuario.
     * @param string $password Contraseña en texto plano.
     * @return bool True si la autenticación fue exitosa, false en caso contrario.
     */
/* 1     
    public function login($username, $password) {
        // error_log("DEBUG: Intentando login para usuario: " . $username);
        try {
            $stmt = $this->conn->prepare("SELECT u.id, u.name, u.username, u.password_hash, u.active,
                                            up.chat_access, up.contacts_access, up.templates_access, up.robots_access
                                        FROM users u
                                        LEFT JOIN user_permissions up ON u.id = up.user_id
                                        WHERE u.username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['permissions'] = [
                    'chat' => (bool)$user['chat_access'],
                    'contacts' => (bool)$user['contacts_access'],
                    'templates' => (bool)$user['templates_access'],
                    'robots' => (bool)$user['robots_access']
                ];
                //error_log("INFO: Usuario '{$username}' logueado con éxito. Sesión establecida.");
                return true;
            } else {
                // error_log("WARN: Intento de login fallido para usuario '{$username}'.");
                return false;  
            }
        } catch (PDOException $e) {
            // error_log("ERROR: Falló el login para usuario '{$username}': " . $e->getMessage());
            throw new Exception("Error al iniciar sesión: " . $e->getMessage());
        }
    }
*/

    public function login($username, $password) {
        try {
            $stmt = $this->conn->prepare("SELECT u.id, u.name, u.username, u.password_hash, u.active,
                                            up.chat_access, up.contacts_access, up.templates_access, up.robots_access
                                        FROM users u
                                        LEFT JOIN user_permissions up ON u.id = up.user_id
                                        WHERE u.username = ?");
            $stmt->execute([$username]);
            $user = $stmt->fetch();
            
            if ($user && (int)($user['active'] ?? 1) !== 1) {
                error_log("? [AUTH] Intento de login de usuario inactivo: " . $username);
                return false;
            }

            if ($user && password_verify($password, $user['password_hash'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['permissions'] = [
                    'chat' => (bool)$user['chat_access'],
                    'contacts' => (bool)$user['contacts_access'],
                    'templates' => (bool)$user['templates_access'],
                    'robots' => (bool)$user['robots_access']
                ];
                
                // 🤖 ACTIVAR ROBOT AUTOMÁTICAMENTE AL LOGIN
                $this->autoActivateRobot();
                
                error_log("✅ [AUTH] Usuario '{$username}' logueado con éxito. Robot activado.");
                return true;
            } else {
                return false;  
            }
        } catch (PDOException $e) {
            throw new Exception("Error al iniciar sesión: " . $e->getMessage());
        }
    }



    /**
     * Cierra la sesión del usuario.
     */
    public function logout() {
        // error_log("INFO: Cerrando sesión del usuario: " . ($_SESSION['username'] ?? 'Desconocido'));
        session_unset();
        session_destroy();

        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        // error_log("INFO: Sesión destruida.");
    }

    /**
     * Verifica si un usuario está logueado.
     * @return bool True si el usuario está logueado, false en caso contrario.
     */
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    /**
     * Verifica si el usuario logueado tiene permiso para acceder a un módulo específico.
     * @param string $module El nombre del módulo (e.g., 'chat', 'contacts', 'templates').
     * @return bool True si tiene permiso, false en caso contrario.
     */
    public function hasPermission($module) {
        if (!$this->isLoggedIn()) {
            // error_log("DEBUG: Usuario no logueado, sin permisos para '{$module}'.");
            return false;
        }
        if (!isset($_SESSION['permissions'][$module])) {
            // error_log("WARN: Permiso '{$module}' no encontrado en la sesión para usuario '{$_SESSION['username']}'.");
            return false; // Permiso no definido para el usuario
        }
        // error_log("DEBUG: Usuario '{$_SESSION['username']}' tiene permiso '{$module}': " . ($_SESSION['permissions'][$module] ? 'true' : 'false'));
        return $_SESSION['permissions'][$module];
    }

    /**
     * Obtiene el ID del usuario logueado.
     * @return int|null ID del usuario o null si no hay sesión.
     */
    public function getUserId() {
        return $_SESSION['user_id'] ?? null;
    }

    /**
     * Obtiene el nombre de usuario logueado.
     * @return string|null Nombre de usuario o null si no hay sesión.
     */
    public function getUsername() {
        return $_SESSION['username'] ?? null;
    }

    /**
     * Obtiene todos los permisos del usuario logueado.
     * @return array|null Permisos como un array asociativo o null si no hay sesión.
     */
    public function getUserPermissions() {
        return $_SESSION['permissions'] ?? null;
    }

    /**
     * Método para obtener la conexión PDO (útil para otras clases que necesiten interactuar con la DB).
     * @return PDO
     */
    public function getDbConnection() {
        return $this->conn;
    }
}
