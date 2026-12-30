<?php

require_once __DIR__ . '/../config/db.php';

class GroupController
{
    private $pdo;

    public function __construct()
    {
        $this->pdo = getDBConnection();

        if (!$this->pdo) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'No se pudo conectar con la base de datos'
            ], 500);
        }
    }

    private function jsonResponse(array $data, int $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data, JSON_UNESCAPED_UNICODE);
        exit;
    }

    private function getCurrentUserId()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        return $_SESSION['user_id'] ?? null;
    }

    private function getJsonInput()
    {
        $raw = file_get_contents('php://input');
        if (!$raw) {
            return [];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private function validateGroupOwnership(int $groupId, int $userId)
    {
        $stmt = $this->pdo->prepare("
            SELECT id, user_id, name, description, color, status
            FROM contact_groups
            WHERE id = :group_id AND user_id = :user_id
            LIMIT 1
        ");

        $stmt->execute([
            ':group_id' => $groupId,
            ':user_id' => $userId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function create()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Método no permitido'
            ], 405);
        }

        $userId = $this->getCurrentUserId();

        if (!$userId) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Sesión no válida'
            ], 401);
        }

        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $color = trim($_POST['color'] ?? '#10b981');

        if ($name === '') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'El nombre del grupo es obligatorio'
            ], 422);
        }

        if (mb_strlen($name) > 150) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'El nombre del grupo no puede superar 150 caracteres'
            ], 422);
        }

        if ($description !== '' && mb_strlen($description) > 255) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'La descripción no puede superar 255 caracteres'
            ], 422);
        }

        if ($color === '') {
            $color = '#10b981';
        }

        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO contact_groups (
                    user_id,
                    name,
                    description,
                    color,
                    status,
                    created_at,
                    updated_at
                ) VALUES (
                    :user_id,
                    :name,
                    :description,
                    :color,
                    'active',
                    NOW(),
                    NOW()
                )
            ");

            $stmt->execute([
                ':user_id' => $userId,
                ':name' => $name,
                ':description' => $description !== '' ? $description : null,
                ':color' => $color
            ]);

            $groupId = (int)$this->pdo->lastInsertId();

            $this->jsonResponse([
                'success' => true,
                'message' => 'Grupo creado correctamente',
                'group' => [
                    'id' => $groupId,
                    'user_id' => (int)$userId,
                    'name' => $name,
                    'description' => $description,
                    'color' => $color,
                    'status' => 'active',
                    'members_count' => 0
                ]
            ], 201);
        } catch (Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Error al crear el grupo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function list()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Método no permitido'
            ], 405);
        }

        $userId = $this->getCurrentUserId();

        if (!$userId) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Sesión no válida'
            ], 401);
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT 
                    g.id,
                    g.user_id,
                    g.name,
                    g.description,
                    g.color,
                    g.status,
                    g.created_at,
                    g.updated_at,
                    COUNT(gm.id) AS members_count
                FROM contact_groups g
                LEFT JOIN contact_group_members gm ON gm.group_id = g.id
                WHERE g.user_id = :user_id
                GROUP BY 
                    g.id,
                    g.user_id,
                    g.name,
                    g.description,
                    g.color,
                    g.status,
                    g.created_at,
                    g.updated_at
                ORDER BY g.name ASC
            ");

            $stmt->execute([
                ':user_id' => $userId
            ]);

            $groups = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $this->jsonResponse([
                'success' => true,
                'message' => 'Grupos obtenidos correctamente',
                'groups' => $groups
            ]);
        } catch (Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Error al listar grupos',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function getMembers()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Método no permitido'
            ], 405);
        }

        $userId = $this->getCurrentUserId();

        if (!$userId) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Sesión no válida'
            ], 401);
        }

        $groupId = (int)($_GET['group_id'] ?? 0);

        if ($groupId <= 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'ID de grupo inválido'
            ], 422);
        }

        $group = $this->validateGroupOwnership($groupId, (int)$userId);

        if (!$group) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Grupo no encontrado'
            ], 404);
        }

        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    c.id,
                    c.user_id,
                    c.wa_id,
                    c.name,
                    c.last_name,
                    c.phone,
                    c.email,
                    c.company,
                    c.position,
                    c.avatar,
                    c.status,
                    gm.created_at AS added_at
                FROM contact_group_members gm
                INNER JOIN contacts c ON c.id = gm.contact_id
                WHERE gm.group_id = :group_id
                  AND c.user_id = :user_id
                ORDER BY c.name ASC, c.last_name ASC
            ");

            $stmt->execute([
                ':group_id' => $groupId,
                ':user_id' => $userId
            ]);

            $members = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $this->jsonResponse([
                'success' => true,
                'group' => $group,
                'members' => $members
            ]);
        } catch (Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Error al obtener miembros del grupo',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ==============================
    // CORREGIDO: getAvailableContacts
    // ==============================
    public function getAvailableContacts()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Método no permitido'
            ], 405);
        }

        $userId = $this->getCurrentUserId();
        if (!$userId) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Sesión no válida'
            ], 401);
        }

        $groupId = (int)($_GET['group_id'] ?? 0);
        $search  = trim($_GET['search'] ?? '');

        if ($groupId <= 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'ID de grupo inválido'
            ], 422);
        }

        $group = $this->validateGroupOwnership($groupId, (int)$userId);
        if (!$group) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Grupo no encontrado'
            ], 404);
        }

        // Mantenemos owner para info/debug pero ya NO filtramos por contacts.user_id
        $ownerUserId = (int)($group['user_id'] ?? 0);
        if ($ownerUserId <= 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'El grupo no tiene un owner válido'
            ], 422);
        }

        try {
            $sql = "
                SELECT
                    c.id,
                    c.user_id,
                    c.wa_id,
                    c.name,
                    c.last_name,
                    c.phone,
                    c.email,
                    c.company,
                    c.position,
                    c.avatar,
                    c.status,
                    CASE 
                        WHEN gm.contact_id IS NULL THEN 0
                        ELSE 1
                    END AS is_member
                FROM contacts c
                LEFT JOIN contact_group_members gm 
                    ON gm.contact_id = c.id 
                   AND gm.group_id = :group_id
                WHERE 1=1
            ";

            $params = [
                ':group_id' => $groupId
            ];

            if ($search !== '') {
                $sql .= "
                    AND (
                        c.name LIKE :search
                        OR c.last_name LIKE :search
                        OR c.phone LIKE :search
                        OR c.wa_id LIKE :search
                        OR c.company LIKE :search
                    )
                ";
                $params[':search'] = '%' . $search . '%';
            }

            $sql .= " ORDER BY c.name ASC, c.last_name ASC";

            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);

            $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $this->jsonResponse([
                'success' => true,
                'group' => $group,
                'group_owner_user_id' => $ownerUserId,
                'contacts' => $contacts
            ]);
        } catch (Throwable $e) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Error al obtener contactos disponibles',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ==============================
    // CORREGIDO: addMembers
    // ==============================
    public function addMembers()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Método no permitido'
            ], 405);
        }

        $userId = $this->getCurrentUserId();

        if (!$userId) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Sesión no válida'
            ], 401);
        }

        $input = $this->getJsonInput();

        $groupId = (int)($input['group_id'] ?? 0);
        $contactIds = $input['contact_ids'] ?? [];

        if ($groupId <= 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'ID de grupo inválido'
            ], 422);
        }

        if (!is_array($contactIds) || count($contactIds) === 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Debes seleccionar al menos un contacto'
            ], 422);
        }

        $group = $this->validateGroupOwnership($groupId, (int)$userId);

        if (!$group) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'Grupo no encontrado'
            ], 404);
        }

        $cleanIds = array_values(array_unique(array_map('intval', $contactIds)));
        $cleanIds = array_filter($cleanIds, function ($id) {
            return $id > 0;
        });

        if (count($cleanIds) === 0) {
            $this->jsonResponse([
                'success' => false,
                'message' => 'No hay contactos válidos para agregar'
            ], 422);
        }

        try {
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));

            // CAMBIO CLAVE:
            // Antes: WHERE user_id = ? AND id IN (...)
            // Ahora: solo validamos existencia por id (sin exigir user_id del propietario)
            $sqlContacts = "
                SELECT id
                FROM contacts
                WHERE id IN ($placeholders)
            ";

            $stmtContacts = $this->pdo->prepare($sqlContacts);
            $stmtContacts->execute($cleanIds);
            $validContacts = $stmtContacts->fetchAll(PDO::FETCH_COLUMN);

            if (count($validContacts) === 0) {
                $this->jsonResponse([
                    'success' => false,
                    'message' => 'Ninguno de los contactos seleccionados existe'
                ], 422);
            }

            $this->pdo->beginTransaction();

            $inserted = 0;

            $stmtInsert = $this->pdo->prepare("
                INSERT IGNORE INTO contact_group_members (group_id, contact_id, created_at)
                VALUES (:group_id, :contact_id, NOW())
            ");

            foreach ($validContacts as $contactId) {
                $stmtInsert->execute([
                    ':group_id' => $groupId,
                    ':contact_id' => (int)$contactId
                ]);

                if ($stmtInsert->rowCount() > 0) {
                    $inserted++;
                }
            }

            $this->pdo->commit();

            $stmtCount = $this->pdo->prepare("
                SELECT COUNT(*) 
                FROM contact_group_members
                WHERE group_id = :group_id
            ");
            $stmtCount->execute([':group_id' => $groupId]);
            $membersCount = (int)$stmtCount->fetchColumn();

            $this->jsonResponse([
                'success' => true,
                'message' => $inserted > 0
                    ? 'Miembros agregados correctamente'
                    : 'Los contactos seleccionados ya estaban en el grupo',
                'inserted_count' => $inserted,
                'members_count' => $membersCount,
                'group_id' => $groupId
            ]);
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $this->jsonResponse([
                'success' => false,
                'message' => 'Error al agregar miembros al grupo',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}