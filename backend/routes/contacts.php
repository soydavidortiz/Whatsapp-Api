<?php
// Endpoints para gesti¨®n de contactos

switch($path) {
    case 'contacts/list':
        handleContactsList();
        break;
    case 'contacts/get':
        handleGetContact();
        break;
    case 'contacts/create':
        handleCreateContact();
        break;
    case 'contacts/update':
        handleUpdateContact();
        break;
    case 'contacts/delete':
        handleDeleteContact();
        break;
    case 'contacts/export':
        handleExportContacts();
        break;
    case 'contacts/import':
        handleImportContacts();
        break;
    case 'contacts/bulk-delete':
        handleBulkDeleteContacts();
        break;
    default:
        http_response_code(404);
        echo json_encode(['status' => 'error', 'message' => 'Endpoint no encontrado']);
}

function handleContactsList() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    $page = $input['page'] ?? 1;
    $limit = $input['limit'] ?? 25;
    $search = $input['search'] ?? '';
    $label = $input['label'] ?? '';
    $status = $input['status'] ?? '';
    
    $offset = ($page - 1) * $limit;
    
    try {
        // Construir WHERE clause
        $where = ['1=1'];
        $params = [];
        
        if (!empty($search)) {
            $where[] = "(name LIKE ? OR last_name LIKE ? OR phone LIKE ? OR email LIKE ?)";
            $searchParam = "%$search%";
            $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
        }
        
        if (!empty($label)) {
            $where[] = "labels LIKE ?";
            $params[] = "%$label%";
        }
        
        if (!empty($status)) {
            $where[] = "status = ?";
            $params[] = $status;
        }
        
        $whereClause = implode(' AND ', $where);
        
        // Contar total
        $countSql = "SELECT COUNT(*) FROM contacts WHERE $whereClause";
        $countStmt = $pdo->prepare($countSql);
        $countStmt->execute($params);
        $total = $countStmt->fetchColumn();
        
        // Obtener contactos
        $sql = "SELECT * FROM contacts WHERE $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'status' => 'success',
            'data' => [
                'contacts' => $contacts,
                'total' => (int)$total,
                'page' => (int)$page,
                'limit' => (int)$limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
        
    } catch (PDOException $e) {
        error_log("Error en handleContactsList: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error cargando contactos']);
    }
}

function handleGetContact() {
    global $pdo;
    
    $id = $_GET['id'] ?? null;
    
    if (!$id) {
        echo json_encode(['status' => 'error', 'message' => 'ID requerido']);
        return;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
        $stmt->execute([$id]);
        $contact = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($contact) {
            echo json_encode(['status' => 'success', 'data' => $contact]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Contacto no encontrado']);
        }
    } catch (PDOException $e) {
        error_log("Error en handleGetContact: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error obteniendo contacto']);
    }
}

function handleCreateContact() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    // Validar campos requeridos
    $required = ['name', 'phone', 'wa_id'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode(['status' => 'error', 'message' => "Campo $field es requerido"]);
            return;
        }
    }
    
    // Validar que el tel¨¦fono no exista
    try {
        $checkStmt = $pdo->prepare("SELECT id FROM contacts WHERE wa_id = ? OR phone = ?");
        $checkStmt->execute([$input['wa_id'], $input['phone']]);
        
        if ($checkStmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Ya existe un contacto con este tel¨¦fono']);
            return;
        }
        
        // Crear contacto
        $stmt = $pdo->prepare("
            INSERT INTO contacts (name, last_name, email, phone, wa_id, labels, notes, company, position, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', NOW(), NOW())
        ");
        
        $result = $stmt->execute([
            trim($input['name']),
            trim($input['last_name'] ?? ''),
            trim($input['email'] ?? ''),
            trim($input['phone']),
            trim($input['wa_id']),
            trim($input['labels'] ?? ''),
            trim($input['notes'] ?? ''),
            trim($input['company'] ?? ''),
            trim($input['position'] ?? '')
        ]);
        
        if ($result) {
            $contactId = $pdo->lastInsertId();
            echo json_encode([
                'status' => 'success', 
                'message' => 'Contacto creado exitosamente',
                'data' => ['id' => $contactId]
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error creando contacto']);
        }
        
    } catch (PDOException $e) {
        error_log("Error en handleCreateContact: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error creando contacto: ' . $e->getMessage()]);
    }
}

function handleUpdateContact() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['id'])) {
        echo json_encode(['status' => 'error', 'message' => 'ID requerido']);
        return;
    }
    
    // Validar campos requeridos
    $required = ['name', 'phone', 'wa_id'];
    foreach ($required as $field) {
        if (empty($input[$field])) {
            echo json_encode(['status' => 'error', 'message' => "Campo $field es requerido"]);
            return;
        }
    }
    
    try {
        // Verificar que el contacto existe
        $checkStmt = $pdo->prepare("SELECT id FROM contacts WHERE id = ?");
        $checkStmt->execute([$input['id']]);
        
        if (!$checkStmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Contacto no encontrado']);
            return;
        }
        
        // Verificar que el tel¨¦fono no est¨¦ en uso por otro contacto
        $phoneCheckStmt = $pdo->prepare("SELECT id FROM contacts WHERE (wa_id = ? OR phone = ?) AND id != ?");
        $phoneCheckStmt->execute([$input['wa_id'], $input['phone'], $input['id']]);
        
        if ($phoneCheckStmt->fetch()) {
            echo json_encode(['status' => 'error', 'message' => 'Ya existe otro contacto con este tel¨¦fono']);
            return;
        }
        
        // Actualizar contacto
        $stmt = $pdo->prepare("
            UPDATE contacts 
            SET name = ?, last_name = ?, email = ?, phone = ?, wa_id = ?, 
                labels = ?, notes = ?, company = ?, position = ?, updated_at = NOW()
            WHERE id = ?
        ");
        
        $result = $stmt->execute([
            trim($input['name']),
            trim($input['last_name'] ?? ''),
            trim($input['email'] ?? ''),
            trim($input['phone']),
            trim($input['wa_id']),
            trim($input['labels'] ?? ''),
            trim($input['notes'] ?? ''),
            trim($input['company'] ?? ''),
            trim($input['position'] ?? ''),
            $input['id']
        ]);
        
        if ($result) {
            echo json_encode(['status' => 'success', 'message' => 'Contacto actualizado exitosamente']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error actualizando contacto']);
        }
        
    } catch (PDOException $e) {
        error_log("Error en handleUpdateContact: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error actualizando contacto: ' . $e->getMessage()]);
    }
}

function handleDeleteContact() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['id'])) {
        echo json_encode(['status' => 'error', 'message' => 'ID requerido']);
        return;
    }
    
    try {
        // Verificar que el contacto existe
        $checkStmt = $pdo->prepare("SELECT id, name FROM contacts WHERE id = ?");
        $checkStmt->execute([$input['id']]);
        $contact = $checkStmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$contact) {
            echo json_encode(['status' => 'error', 'message' => 'Contacto no encontrado']);
            return;
        }
        
        // Eliminar contacto
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
        $result = $stmt->execute([$input['id']]);
        
        if ($result && $stmt->rowCount() > 0) {
            echo json_encode([
                'status' => 'success', 
                'message' => 'Contacto eliminado exitosamente',
                'data' => ['name' => $contact['name']]
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Error eliminando contacto']);
        }
        
    } catch (PDOException $e) {
        error_log("Error en handleDeleteContact: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error eliminando contacto: ' . $e->getMessage()]);
    }
}

function handleBulkDeleteContacts() {
    global $pdo;
    
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (empty($input['ids']) || !is_array($input['ids'])) {
        echo json_encode(['status' => 'error', 'message' => 'IDs requeridos']);
        return;
    }
    
    try {
        $pdo->beginTransaction();
        
        $placeholders = str_repeat('?,', count($input['ids']) - 1) . '?';
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id IN ($placeholders)");
        $result = $stmt->execute($input['ids']);
        
        if ($result) {
            $deletedCount = $stmt->rowCount();
            $pdo->commit();
            
            echo json_encode([
                'status' => 'success', 
                'message' => "Se eliminaron $deletedCount contactos exitosamente",
                'data' => ['deleted_count' => $deletedCount]
            ]);
        } else {
            $pdo->rollBack();
            echo json_encode(['status' => 'error', 'message' => 'Error eliminando contactos']);
        }
        
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error en handleBulkDeleteContacts: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error eliminando contactos: ' . $e->getMessage()]);
    }
}

function handleExportContacts() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT name, last_name, email, phone, wa_id, labels, company, position, status, created_at FROM contacts ORDER BY name");
        $stmt->execute();
        $contacts = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Crear CSV
        $filename = 'contactos_' . date('Y-m-d_H-i-s') . '.csv';
        
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
        header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        
        $output = fopen('php://output', 'w');
        
        // BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados
        fputcsv($output, [
            'Nombre',
            'Apellido', 
            'Email',
            'Tel¨¦fono',
            'WhatsApp ID',
            'Etiquetas',
            'Empresa',
            'Cargo',
            'Estado',
            'Fecha Creaci¨®n'
        ], ';');
        
        // Datos
        foreach ($contacts as $contact) {
            fputcsv($output, [
                $contact['name'],
                $contact['last_name'],
                $contact['email'],
                $contact['phone'],
                $contact['wa_id'],
                $contact['labels'],
                $contact['company'],
                $contact['position'],
                $contact['status'],
                $contact['created_at']
            ], ';');
        }
        
        fclose($output);
        
    } catch (PDOException $e) {
        error_log("Error en handleExportContacts: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error exportando contactos']);
    }
}

function handleImportContacts() {
    global $pdo;
    
    if (!isset($_FILES['csv_file'])) {
        echo json_encode(['status' => 'error', 'message' => 'Archivo CSV requerido']);
        return;
    }
    
    $file = $_FILES['csv_file'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 'error', 'message' => 'Error subiendo archivo']);
        return;
    }
    
    if (!in_array($file['type'], ['text/csv', 'application/csv', 'text/plain'])) {
        echo json_encode(['status' => 'error', 'message' => 'Formato de archivo no v¨¢lido']);
        return;
    }
    
    try {
        $handle = fopen($file['tmp_name'], 'r');
        
        if (!$handle) {
            echo json_encode(['status' => 'error', 'message' => 'No se pudo leer el archivo']);
            return;
        }
        
        $pdo->beginTransaction();
        
        // Saltar encabezados
        fgetcsv($handle, 1000, ';');
        
        $imported = 0;
        $errors = [];
        $line = 2; // Empezar desde l¨ªnea 2 (despu¨¦s de encabezados)
        
        $stmt = $pdo->prepare("
            INSERT INTO contacts (name, last_name, email, phone, wa_id, labels, company, position, status, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())
        ");
        
        while (($data = fgetcsv($handle, 1000, ';')) !== FALSE) {
            // Validar datos m¨ªnimos
            if (empty($data[0]) || empty($data[3])) {
                $errors[] = "Línea $line: Nombre y teléfono son requeridos";
                $line++;
                continue;
            }
            
            // Generar wa_id si no existe
            $waId = !empty($data[4]) ? $data[4] : preg_replace('/[^0-9]/', '', $data[3]);
            
            try {
                $stmt->execute([
                    trim($data[0]), // name
                    trim($data[1] ?? ''), // last_name
                    trim($data[2] ?? ''), // email
                    trim($data[3]), // phone
                    $waId, // wa_id
                    trim($data[5] ?? ''), // labels
                    trim($data[6] ?? ''), // company
                    trim($data[7] ?? ''), // position
                    !empty($data[8]) ? $data[8] : 'active' // status
                ]);
                
                $imported++;
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) { // Duplicate entry
                    $errors[] = "Línea $line: Contacto duplicado - " . $data[0];
                } else {
                    $errors[] = "Línea $line: Error - " . $e->getMessage();
                }
            }
            
            $line++;
        }
        
        fclose($handle);
        
        if ($imported > 0) {
            $pdo->commit();
            
            $response = [
                'status' => 'success',
                'message' => "Se importaron $imported contactos exitosamente",
                'data' => [
                    'imported' => $imported,
                    'errors' => $errors
                ]
            ];
        } else {
            $pdo->rollBack();
            $response = [
                'status' => 'error',
                'message' => 'No se pudo importar ning¨²n contacto',
                'data' => ['errors' => $errors]
            ];
        }
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log("Error en handleImportContacts: " . $e->getMessage());
        echo json_encode(['status' => 'error', 'message' => 'Error procesando archivo: ' . $e->getMessage()]);
    }
}

// Funci¨®n auxiliar para validar email
function isValidEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Funci¨®n auxiliar para limpiar tel¨¦fono
function cleanPhoneNumber($phone) {
    return preg_replace('/[^0-9+]/', '', $phone);
}

// Funci¨®n auxiliar para generar wa_id
function generateWaId($phone) {
    $cleaned = preg_replace('/[^0-9]/', '', $phone);
    
    // Si empieza con 0, removerlo
    if (substr($cleaned, 0, 1) === '0') {
        $cleaned = substr($cleaned, 1);
    }
    
    // Si no tiene c¨®digo de pa¨ªs, asumir Colombia (+57)
    if (strlen($cleaned) === 10) {
        $cleaned = '57' . $cleaned;
    }
    
    return $cleaned;
}
?>
