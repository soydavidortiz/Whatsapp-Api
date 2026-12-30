<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/env.php';
require_once __DIR__ . '/../models/Contact.php';

class ContactController {
    private $pdo;

    public function __construct() {
        $this->pdo = getDBConnection();
    }

    private function jsonResponse($data, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
        exit;
    }

    private function success($data = null, $message = 'Operación exitosa') {
        $res = ['status' => 'success', 'message' => $message];
        if ($data !== null) $res['data'] = $data;
        return $res;
    }

    private function error($message = 'Error desconocido', $code = 400) {
        http_response_code($code);
        return ['status' => 'error', 'message' => $message];
    }

    private function getTableColumns($tableName) {
        try {
            if (!$this->pdo) return [];
            $stmt = $this->pdo->query("SHOW COLUMNS FROM `$tableName`");
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $cols = [];
            foreach ($rows as $row) {
                if (isset($row['Field'])) $cols[] = $row['Field'];
            }
            return $cols;
        } catch (Exception $e) {
            return [];
        }
    }

    private function hasColumn($cols, $name) {
        return in_array($name, $cols, true);
    }

    private function normalizePhone($value) {
        return preg_replace('/[^\d]/', '', (string)$value);
    }

    public function list($data = []) {
        try {
            if (!$this->pdo) {
                $this->jsonResponse($this->error('Error de conexión a BD', 500), 500);
            }
            $page = max(1, intval($data['page'] ?? ($_GET['page'] ?? 1)));
            $limit = max(1, min(100, intval($data['limit'] ?? ($_GET['limit'] ?? 25))));
            $search = trim((string)($data['search'] ?? ($_GET['search'] ?? '')));
            $label = trim((string)($data['label'] ?? ($_GET['label'] ?? '')));
            $status = trim((string)($data['status'] ?? ($_GET['status'] ?? '')));
            $offset = ($page - 1) * $limit;

            $columns = $this->getTableColumns('contacts');
            if (empty($columns)) {
                $this->jsonResponse($this->error('No se pudo leer la tabla contacts', 500), 500);
            }

            $whereConditions = [];
            $params = [];
            if ($search !== '') {
                $searchParts = [];
                foreach (['name', 'last_name', 'email', 'phone', 'wa_id'] as $field) {
                    if ($this->hasColumn($columns, $field)) {
                        $searchParts[] = "$field LIKE :search";
                    }
                }
                if (!empty($searchParts)) {
                    $whereConditions[] = '(' . implode(' OR ', $searchParts) . ')';
                    $params[':search'] = '%' . $search . '%';
                }
            }
            if ($label !== '' && $this->hasColumn($columns, 'labels')) {
                $whereConditions[] = "labels LIKE :label";
                $params[':label'] = '%' . $label . '%';
            }
            if ($status !== '' && $this->hasColumn($columns, 'status')) {
                $whereConditions[] = "status = :status";
                $params[':status'] = $status;
            }
            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
            $orderBy = $this->hasColumn($columns, 'created_at') ? 'created_at DESC' : 'id DESC';

            $countQuery = "SELECT COUNT(*) as total FROM contacts $whereClause";
            $countStmt = $this->pdo->prepare($countQuery);
            $countStmt->execute($params);
            $countResult = $countStmt->fetch(PDO::FETCH_ASSOC);
            $total = intval($countResult['total'] ?? 0);

            $query = "SELECT * FROM contacts $whereClause ORDER BY $orderBy LIMIT :limit OFFSET :offset";
            $stmt = $this->pdo->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $this->jsonResponse($this->success([
                'contacts' => $contacts,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'pages' => max(1, ceil($total / $limit))
            ], 'Contactos obtenidos exitosamente'));
        } catch (Exception $e) {
            $this->jsonResponse($this->error('Error obteniendo contactos: ' . $e->getMessage(), 500), 500);
        }
    }

    public function getAll() {
        try {
            if (!$this->pdo) {
                $this->jsonResponse($this->error('Error de conexión a BD', 500), 500);
            }
            $columns = $this->getTableColumns('contacts');
            if (empty($columns)) {
                $this->jsonResponse($this->error('No se pudo leer la tabla contacts', 500), 500);
            }
            $orderBy = in_array('last_message_time', $columns, true)
                ? 'last_message_time DESC'
                : (in_array('created_at', $columns, true) ? 'created_at DESC' : 'id DESC');
            $stmt = $this->pdo->prepare("SELECT * FROM contacts ORDER BY $orderBy LIMIT 100");
            $stmt->execute();
            $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $this->jsonResponse($this->success($contacts, 'Contactos obtenidos exitosamente'));
        } catch (Exception $e) {
            $this->jsonResponse($this->error('Error obteniendo contactos: ' . $e->getMessage(), 500), 500);
        }
    }

    public function getById($id) {
        try {
            $id = intval($id);
            if ($id <= 0) {
                $this->jsonResponse($this->error('ID de contacto inválido', 400), 400);
            }
            $stmt = $this->pdo->prepare("SELECT * FROM contacts WHERE id = :id LIMIT 1");
            $stmt->execute([':id' => $id]);
            $contact = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$contact) {
                $this->jsonResponse($this->error('Contacto no encontrado', 404), 404);
            }
            $this->jsonResponse($this->success($contact, 'Contacto obtenido exitosamente'));
        } catch (Exception $e) {
            $this->jsonResponse($this->error('Error obteniendo contacto: ' . $e->getMessage(), 500), 500);
        }
    }

    public function create($data) {
        try {
            if (!$this->pdo) {
                $this->jsonResponse($this->error('Error de conexión a BD', 500), 500);
            }
            $columns = $this->getTableColumns('contacts');
            if (empty($columns)) {
                $this->jsonResponse($this->error('No se pudo leer la tabla contacts', 500), 500);
            }
            $name = trim((string)($data['name'] ?? ''));
            $phone = $this->normalizePhone($data['phone'] ?? '');
            $waId = $this->normalizePhone($data['wa_id'] ?? '');
            if ($name === '') {
                $this->jsonResponse($this->error('El nombre es obligatorio', 400), 400);
            }
            if ($phone === '') {
                $this->jsonResponse($this->error('El teléfono es obligatorio', 400), 400);
            }
            $existing = $this->findContact($waId ?: $phone);
            if ($existing) {
                $this->jsonResponse($this->success(['id' => $existing['id'], 'existing' => true], 'El contacto ya existe'));
            }
            $now = date('Y-m-d H:i:s');
            $possibleValues = [
                'wa_id' => $waId ?: $phone,
                'phone' => $phone,
                'name' => $name,
                'last_name' => trim((string)($data['last_name'] ?? '')),
                'email' => trim((string)($data['email'] ?? '')),
                'labels' => trim((string)($data['labels'] ?? '')),
                'notes' => trim((string)($data['notes'] ?? '')),
                'company' => trim((string)($data['company'] ?? '')),
                'position' => trim((string)($data['position'] ?? '')),
                'country_code' => trim((string)($data['country_code'] ?? '+57')),
                'status' => trim((string)($data['status'] ?? 'active')),
                'created_at' => $now,
                'updated_at' => $now
            ];
            $fields = []; $placeholders = []; $params = [];
            foreach ($possibleValues as $column => $value) {
                if ($this->hasColumn($columns, $column)) {
                    $fields[] = $column;
                    $placeholders[] = ':' . $column;
                    $params[':' . $column] = $value;
                }
            }
            $sql = "INSERT INTO contacts (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $this->jsonResponse($this->success(['id' => $this->pdo->lastInsertId()], 'Contacto creado exitosamente'));
        } catch (Exception $e) {
            $this->jsonResponse($this->error('Error creando contacto: ' . $e->getMessage(), 500), 500);
        }
    }

    public function update($data) {
        try {
            if (!$this->pdo) {
                $this->jsonResponse($this->error('Error de conexión a BD', 500), 500);
            }
            $columns = $this->getTableColumns('contacts');
            if (empty($columns)) {
                $this->jsonResponse($this->error('No se pudo leer la tabla contacts', 500), 500);
            }
            $id = intval($data['id'] ?? 0);
            if ($id <= 0) {
                $this->jsonResponse($this->error('ID de contacto inválido', 400), 400);
            }
            $check = $this->pdo->prepare("SELECT id FROM contacts WHERE id = :id LIMIT 1");
            $check->execute([':id' => $id]);
            if (!$check->fetch(PDO::FETCH_ASSOC)) {
                $this->jsonResponse($this->error('Contacto no encontrado', 404), 404);
            }
            $possibleValues = [
                'wa_id' => isset($data['wa_id']) ? $this->normalizePhone($data['wa_id']) : null,
                'phone' => isset($data['phone']) ? $this->normalizePhone($data['phone']) : null,
                'name' => isset($data['name']) ? trim((string)$data['name']) : null,
                'last_name' => isset($data['last_name']) ? trim((string)$data['last_name']) : null,
                'email' => isset($data['email']) ? trim((string)$data['email']) : null,
                'labels' => isset($data['labels']) ? trim((string)$data['labels']) : null,
                'notes' => isset($data['notes']) ? trim((string)$data['notes']) : null,
                'company' => isset($data['company']) ? trim((string)$data['company']) : null,
                'position' => isset($data['position']) ? trim((string)$data['position']) : null,
                'country_code' => isset($data['country_code']) ? trim((string)$data['country_code']) : null,
                'status' => isset($data['status']) ? trim((string)$data['status']) : null,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $setParts = []; $params = [':id' => $id];
            foreach ($possibleValues as $column => $value) {
                if ($this->hasColumn($columns, $column) && $value !== null) {
                    $setParts[] = "$column = :$column";
                    $params[":$column"] = $value;
                }
            }
            if (empty($setParts)) {
                $this->jsonResponse($this->error('No hay campos válidos para actualizar', 400), 400);
            }
            $sql = "UPDATE contacts SET " . implode(', ', $setParts) . " WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $this->jsonResponse($this->success(['id' => $id], 'Contacto actualizado exitosamente'));
        } catch (Exception $e) {
            $this->jsonResponse($this->error('Error actualizando contacto: ' . $e->getMessage(), 500), 500);
        }
    }

    public function delete($data) {
        try {
            if (!$this->pdo) {
                $this->jsonResponse($this->error('Error de conexión a BD', 500), 500);
            }
            $id = intval($data['id'] ?? 0);
            if ($id <= 0) {
                $this->jsonResponse($this->error('ID de contacto inválido', 400), 400);
            }
            $check = $this->pdo->prepare("SELECT id FROM contacts WHERE id = :id LIMIT 1");
            $check->execute([':id' => $id]);
            if (!$check->fetch(PDO::FETCH_ASSOC)) {
                $this->jsonResponse($this->error('Contacto no encontrado', 404), 404);
            }
            $stmt = $this->pdo->prepare("DELETE FROM contacts WHERE id = :id");
            $stmt->execute([':id' => $id]);
            $this->jsonResponse($this->success(['id' => $id], 'Contacto eliminado exitosamente'));
        } catch (Exception $e) {
            $this->jsonResponse($this->error('Error eliminando contacto: ' . $e->getMessage(), 500), 500);
        }
    }

    private function findContact($value) {
        $clean = $this->normalizePhone($value);
        $stmt = $this->pdo->prepare("SELECT * FROM contacts WHERE phone = :clean OR wa_id = :clean LIMIT 1");
        $stmt->execute([':clean' => $clean]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
}
