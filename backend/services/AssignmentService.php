<?php
/**
 * Asignación de conversaciones por área y notificaciones internas.
 *
 * - Cada conversación tiene una fila en conversation_assignments.
 * - El reparto es round-robin entre los asesores activos del área.
 * - Si el área no tiene asesores se usa el administrador y, como último
 *   recurso, cualquier usuario activo con acceso a Chat.
 * - El asesor ve sus chats asignados y la cola sin asignar de su área.
 *   El administrador ve todo.
 */

require_once __DIR__ . '/../config/db.php';

function assignmentNormalizeText($text) {
    $text = mb_strtolower(trim((string)$text), 'UTF-8');
    $text = strtr($text, [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u',
        'à' => 'a', 'è' => 'e', 'ì' => 'i', 'ò' => 'o', 'ù' => 'u',
        'ä' => 'a', 'ë' => 'e', 'ï' => 'i', 'ö' => 'o', 'ü' => 'u',
        'ñ' => 'n', 'ç' => 'c',
    ]);
    $text = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text);
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim((string)$text);
}

function assignmentNormalizePhone($phone) {
    return preg_replace('/[^\d]/', '', (string)$phone);
}

function assignmentPreview($message, $limit = 200) {
    $text = trim(preg_replace('/\s+/u', ' ', (string)$message));
    if ($text === '') {
        return '[Mensaje]';
    }
    if (mb_strlen($text, 'UTF-8') > $limit) {
        $text = mb_substr($text, 0, $limit - 1, 'UTF-8') . '…';
    }
    return $text;
}

/**
 * Detecta el área por palabras clave. Misma puntuación que el robot:
 * palabra exacta +4, coincidencia parcial +2.
 */
function assignmentFindAreaByKeywords($pdo, $message) {
    $normalized = assignmentNormalizeText($message);
    if ($normalized === '') {
        return null;
    }
    ensureAdvisorSchema($pdo);

    try {
        $rows = $pdo->query("SELECT * FROM roles_areas WHERE active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return null;
    }
    if (empty($rows)) {
        return null;
    }

    $best = null;
    $bestScore = 0;
    foreach ($rows as $row) {
        $score = 0;
        foreach (preg_split('/[,;|]+/u', (string)($row['keywords'] ?? '')) as $keyword) {
            $keyword = trim($keyword);
            $k = assignmentNormalizeText($keyword);
            if ($k === '' || strlen($k) < 3) {
                continue;
            }
            $pattern = '/(?<![\p{L}\p{N}])' . preg_quote($k, '/') . '(?![\p{L}\p{N}])/u';
            if (@preg_match($pattern, $normalized)) {
                $score += 4;
            } elseif (strlen($k) >= 4 && strpos($normalized, $k) !== false) {
                $score += 2;
            }
        }
        if ($score > $bestScore) {
            $bestScore = $score;
            $best = $row;
        }
    }

    return ($best && $bestScore >= 2) ? $best : null;
}

/**
 * Usuario de la sesión actual con su área y condición de administrador.
 */
function assignmentSessionUser($pdo) {
    $userId = 0;
    if (isset($_SESSION['user_id'])) {
        $userId = (int)$_SESSION['user_id'];
    } elseif (isset($_SESSION['user']['id'])) {
        $userId = (int)$_SESSION['user']['id'];
    }
    if ($userId <= 0) {
        return null;
    }

    try {
        ensureAdvisorSchema($pdo);
        $stmt = $pdo->prepare("
            SELECT u.id, u.name, u.username, u.active, u.role_id, u.is_admin,
                   a.name AS area_name
            FROM users u
            LEFT JOIN roles_areas a ON a.id = u.role_id
            WHERE u.id = ? LIMIT 1
        ");
        $stmt->execute([$userId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            return null;
        }
        $user['is_admin'] = (int)($user['is_admin'] ?? 0) === 1;
        return $user;
    } catch (Exception $e) {
        error_log('No se pudo leer el usuario de la sesión: ' . $e->getMessage());
        return null;
    }
}

function assignmentQueryEligibleUsers($pdo, $where = '', $params = []) {
    $sql = "
        SELECT u.id, u.name, u.username, u.role_id, u.is_admin
        FROM users u
        LEFT JOIN user_permissions p ON p.user_id = u.id
        WHERE u.active = 1 AND COALESCE(p.chat_access, 1) = 1
    ";
    if ($where !== '') {
        $sql .= " AND " . $where;
    }
    $sql .= " ORDER BY u.id ASC";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        error_log('No se pudieron leer los asesores: ' . $e->getMessage());
        return [];
    }
}

function assignmentQueryActiveUsers($pdo, $where = '', $params = []) {
    $sql = "
        SELECT u.id, u.name, u.username, u.role_id, u.is_admin
        FROM users u
        WHERE u.active = 1
    ";
    if ($where !== '') {
        $sql .= " AND " . $where;
    }
    $sql .= " ORDER BY u.id ASC";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Exception $e) {
        return [];
    }
}

/**
 * Candidatos para repartir una conversación.
 * Prioriza el área; si no hay asesores en ella, usa administradores.
 */
function assignmentEligibleUsers($pdo, $areaId = null) {
    $areaId = $areaId ? (int)$areaId : 0;

    if ($areaId > 0) {
        // Candidatos del área: asesores (no admins). Los admins quedan en modo
        // solo lectura y solo toman control manualmente ("Tomar control").
        $rows = assignmentQueryEligibleUsers($pdo, 'u.role_id = :area AND u.is_admin = 0', [':area' => $areaId]);
        if (!empty($rows)) {
            return $rows;
        }
        $rows = assignmentQueryEligibleUsers($pdo, 'u.is_admin = 1');
        if (!empty($rows)) {
            return $rows;
        }
    } else {
        // Conversaciones sin área: primero asesores generales (sin área).
        $rows = assignmentQueryEligibleUsers($pdo, 'u.role_id IS NULL AND u.is_admin = 0');
        if (!empty($rows)) {
            return $rows;
        }
        $rows = assignmentQueryEligibleUsers($pdo, 'u.is_admin = 1');
        if (!empty($rows)) {
            return $rows;
        }
    }

    $rows = assignmentQueryEligibleUsers($pdo);
    if (!empty($rows)) {
        return $rows;
    }

    // Último recurso: usuarios activos aunque no tengan permiso de Chat.
    return assignmentQueryActiveUsers($pdo);
}

/**
 * Elige el siguiente asesor en round-robin y guarda el puntero del área.
 */
function assignmentPickNextUser($pdo, $areaId = null) {
    $areaId = $areaId ? (int)$areaId : 0;
    $users = assignmentEligibleUsers($pdo, $areaId ?: null);
    if (empty($users)) {
        return null;
    }

    $lastId = 0;
    if ($areaId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT last_assigned_user_id FROM roles_areas WHERE id = ? LIMIT 1");
            $stmt->execute([$areaId]);
            $lastId = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            $lastId = 0;
        }
    }

    if ($lastId <= 0) {
        try {
            if ($areaId > 0) {
                $stmt = $pdo->prepare("
                    SELECT assigned_user_id FROM conversation_assignments
                    WHERE assigned_user_id IS NOT NULL AND area_id = ?
                    ORDER BY id DESC LIMIT 1
                ");
                $stmt->execute([$areaId]);
            } else {
                $stmt = $pdo->query("
                    SELECT assigned_user_id FROM conversation_assignments
                    WHERE assigned_user_id IS NOT NULL AND area_id IS NULL
                    ORDER BY id DESC LIMIT 1
                ");
            }
            $lastId = (int)$stmt->fetchColumn();
        } catch (Exception $e) {
            $lastId = 0;
        }
    }

    $index = 0;
    $total = count($users);
    foreach ($users as $i => $user) {
        if ((int)$user['id'] === $lastId) {
            $index = ($i + 1) % $total;
            break;
        }
    }
    $picked = $users[$index];

    if ($areaId > 0) {
        try {
            $pdo->prepare("UPDATE roles_areas SET last_assigned_user_id = ? WHERE id = ?")
                ->execute([(int)$picked['id'], $areaId]);
        } catch (Exception $e) {
            error_log('No se pudo guardar el round-robin del área: ' . $e->getMessage());
        }
    }

    return $picked;
}

function assignmentGetByPhone($pdo, $phone) {
    $phone = assignmentNormalizePhone($phone);
    if ($phone === '') {
        return null;
    }
    try {
        ensureAdvisorSchema($pdo);
        $stmt = $pdo->prepare("
            SELECT a.*, u.name AS advisor_name, u.username AS advisor_username,
                   r.name AS area_name
            FROM conversation_assignments a
            LEFT JOIN users u ON u.id = a.assigned_user_id
            LEFT JOIN roles_areas r ON r.id = a.area_id
            WHERE a.phone = ? LIMIT 1
        ");
        $stmt->execute([$phone]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    } catch (Exception $e) {
        error_log('No se pudo leer la asignación: ' . $e->getMessage());
        return null;
    }
}

/**
 * Crea el contacto si no existe. Devuelve el ID o null.
 */
function assignmentEnsureContact($pdo, $phone, $name = null) {
    $phone = assignmentNormalizePhone($phone);
    if ($phone === '') {
        return null;
    }
    try {
        $columns = getTableColumns($pdo, 'contacts');
        if (empty($columns)) {
            return null;
        }

        $stmt = $pdo->prepare("SELECT * FROM contacts WHERE wa_id = :wa OR phone = :phone LIMIT 1");
        $stmt->execute([':wa' => $phone, ':phone' => $phone]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);

        $safeName = trim((string)$name);
        if ($safeName === '') {
            $safeName = 'Contacto WhatsApp';
        }

        if ($existing) {
            $weakNames = ['', 'sin nombre', 'contacto whatsapp', 'unknown', 'desconocido', 'no name'];
            $current = mb_strtolower(trim((string)($existing['name'] ?? '')));
            if (in_array($current, $weakNames, true) && !in_array(mb_strtolower($safeName), $weakNames, true)) {
                $pdo->prepare("UPDATE contacts SET name = ?, updated_at = NOW() WHERE id = ?")
                    ->execute([$safeName, $existing['id']]);
            }
            return (int)$existing['id'];
        }

        $now = date('Y-m-d H:i:s');
        $values = [
            'wa_id' => $phone,
            'phone' => $phone,
            'name' => $safeName,
            'status' => 'active',
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $fields = [];
        $placeholders = [];
        $params = [];
        foreach ($values as $column => $value) {
            if (hasColumn($columns, $column)) {
                $fields[] = $column;
                $placeholders[] = ':' . $column;
                $params[':' . $column] = $value;
            }
        }
        if (empty($fields)) {
            return null;
        }
        $pdo->prepare("INSERT INTO contacts (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")")
            ->execute($params);
        return (int)$pdo->lastInsertId();
    } catch (Exception $e) {
        error_log('No se pudo preparar el contacto para la asignación: ' . $e->getMessage());
        return null;
    }
}

function assignmentCreateNotification($pdo, $userId, $phone, $type, $title, $body = null, $dedupe = true) {
    $userId = (int)$userId;
    $phone = assignmentNormalizePhone($phone);
    if ($userId <= 0 || $phone === '') {
        return null;
    }

    $title = mb_substr(trim((string)$title), 0, 190, 'UTF-8');
    $body = mb_substr(trim((string)$body), 0, 500, 'UTF-8');

    try {
        ensureAdvisorSchema($pdo);
        if ($dedupe) {
            $stmt = $pdo->prepare("
                SELECT id FROM chat_notifications
                WHERE user_id = ? AND phone = ? AND type = ? AND read_at IS NULL
                ORDER BY id DESC LIMIT 1
            ");
            $stmt->execute([$userId, $phone, $type]);
            $existingId = $stmt->fetchColumn();
            if ($existingId) {
                $pdo->prepare("
                    UPDATE chat_notifications
                    SET title = ?, body = ?, count = count + 1, updated_at = NOW()
                    WHERE id = ?
                ")->execute([$title, $body, $existingId]);
                return (int)$existingId;
            }
        }

        $stmt = $pdo->prepare("
            INSERT INTO chat_notifications (user_id, phone, type, title, body, count)
            VALUES (?, ?, ?, ?, ?, 1)
        ");
        $stmt->execute([$userId, $phone, $type, $title, $body]);
        return (int)$pdo->lastInsertId();
    } catch (Exception $e) {
        error_log('No se pudo crear la notificación: ' . $e->getMessage());
        return null;
    }
}

function assignmentNotifyAdmins($pdo, $phone, $type, $title, $body = null) {
    try {
        $admins = assignmentQueryEligibleUsers($pdo, 'u.is_admin = 1');
        foreach ($admins as $admin) {
            assignmentCreateNotification($pdo, (int)$admin['id'], $phone, $type, $title, $body, true);
        }
    } catch (Exception $e) {
        // Sin notificación de respaldo si falla.
    }
}

/**
 * Crea o actualiza la asignación de una conversación.
 *
 * @param bool $isIncoming true cuando el mensaje viene del cliente; incrementa
 *                         el contador de no leídos y notifica al asesor.
 */
function ensureConversationAssignment($pdo, $phone, $contactName = null, $message = null, $messageDate = null, $isIncoming = true, $explicitAreaId = null, $forceUserId = null) {
    ensureAdvisorSchema($pdo);

    $phone = assignmentNormalizePhone($phone);
    if ($phone === '') {
        return null;
    }

    $now = $messageDate ?: date('Y-m-d H:i:s');
    $hasMessage = $message !== null;
    $preview = $hasMessage ? assignmentPreview($message) : null;
    $safeName = trim((string)$contactName);

    $existing = assignmentGetByPhone($pdo, $phone);

    if ($existing) {
        $set = [];
        $params = [':phone' => $phone];
        $justAssigned = false;
        $assignedUser = null;

        if ($safeName !== '') {
            $set[] = "contact_name = :contact_name";
            $params[':contact_name'] = mb_substr($safeName, 0, 150, 'UTF-8');
        }
        if ($hasMessage) {
            $set[] = "last_message_at = :last_message_at";
            $params[':last_message_at'] = $now;
            $set[] = "last_message_preview = :preview";
            $params[':preview'] = mb_substr((string)$preview, 0, 255, 'UTF-8');
            if ($isIncoming) {
                $set[] = "unread_count = unread_count + 1";
            }
        }

        // Si estaba en cola, intentar asignarla ahora.
        if (empty($existing['assigned_user_id'])) {
            $areaId = !empty($existing['area_id'])
                ? (int)$existing['area_id']
                : ($explicitAreaId ? (int)$explicitAreaId : 0);

            if ($areaId <= 0 && $hasMessage) {
                $detected = assignmentFindAreaByKeywords($pdo, $message);
                $areaId = $detected ? (int)$detected['id'] : 0;
            }

            $picked = null;
            if ($forceUserId) {
                $picked = assignmentQueryEligibleUsers($pdo, 'u.id = :id', [':id' => (int)$forceUserId]);
                $picked = $picked ? $picked[0] : null;
            }
            if (!$picked) {
                $picked = assignmentPickNextUser($pdo, $areaId ?: null);
            }

            if ($picked) {
                $assignedUser = $picked;
                $justAssigned = true;
                $set[] = "assigned_user_id = :assigned_user_id";
                $params[':assigned_user_id'] = (int)$picked['id'];
                $set[] = "status = 'assigned'";
                $set[] = "assigned_at = COALESCE(assigned_at, NOW())";
                $set[] = "closed_at = NULL";
                if ($areaId > 0 && empty($existing['area_id'])) {
                    $set[] = "area_id = :area_id";
                    $params[':area_id'] = $areaId;
                }
            } elseif ($areaId > 0 && empty($existing['area_id'])) {
                $set[] = "area_id = :area_id";
                $params[':area_id'] = $areaId;
            }
        } else {
            $assignedUser = [
                'id' => (int)$existing['assigned_user_id'],
                'name' => $existing['advisor_name'] ?? '',
            ];
        }

        if (!empty($set)) {
            $sql = "UPDATE conversation_assignments SET " . implode(', ', $set) . " WHERE phone = :phone";
            $pdo->prepare($sql)->execute($params);
        }

        $fresh = assignmentGetByPhone($pdo, $phone);

        if ($fresh && !empty($fresh['assigned_user_id'])) {
            $displayName = $safeName !== '' ? $safeName : ($fresh['contact_name'] ?: $fresh['phone']);
            if ($justAssigned) {
                assignmentCreateNotification(
                    $pdo,
                    (int)$fresh['assigned_user_id'],
                    $phone,
                    'assigned',
                    'Nuevo chat asignado',
                    ($displayName !== '' ? $displayName . ': ' : '') . ($preview ?: 'Tienes una conversación nueva.'),
                    false
                );
            } elseif ($isIncoming) {
                assignmentCreateNotification(
                    $pdo,
                    (int)$fresh['assigned_user_id'],
                    $phone,
                    'message',
                    'Nuevo mensaje de ' . $displayName,
                    $preview,
                    true
                );
            }
        } elseif ($fresh && $isIncoming) {
            $displayName = $safeName !== '' ? $safeName : ($fresh['contact_name'] ?: $phone);
            assignmentNotifyAdmins(
                $pdo,
                $phone,
                'queue',
                'Conversación sin asesor',
                $displayName . ': ' . ($preview ?: 'Mensaje nuevo')
            );
        }

        return $fresh;
    }

    // Nueva conversación
    $areaId = 0;
    if ($explicitAreaId) {
        $areaId = (int)$explicitAreaId;
    } elseif ($hasMessage) {
        $detected = assignmentFindAreaByKeywords($pdo, $message);
        $areaId = $detected ? (int)$detected['id'] : 0;
    }

    $picked = null;
    if ($forceUserId) {
        $rows = assignmentQueryEligibleUsers($pdo, 'u.id = :id', [':id' => (int)$forceUserId]);
        $picked = $rows ? $rows[0] : null;
    }
    if (!$picked) {
        $picked = assignmentPickNextUser($pdo, $areaId ?: null);
    }

    $status = $picked ? 'assigned' : 'queued';
    try {
        $stmt = $pdo->prepare("
            INSERT INTO conversation_assignments
                (phone, contact_name, area_id, assigned_user_id, status, assigned_at,
                 last_message_at, last_message_preview, unread_count)
            VALUES
                (:phone, :contact_name, :area_id, :assigned_user_id, :status, :assigned_at,
                 :last_message_at, :preview, :unread_count)
        ");
        $stmt->execute([
            ':phone' => $phone,
            ':contact_name' => $safeName !== '' ? mb_substr($safeName, 0, 150, 'UTF-8') : null,
            ':area_id' => $areaId > 0 ? $areaId : null,
            ':assigned_user_id' => $picked ? (int)$picked['id'] : null,
            ':status' => $status,
            ':assigned_at' => $picked ? $now : null,
            ':last_message_at' => $hasMessage ? $now : null,
            ':preview' => $preview ? mb_substr((string)$preview, 0, 255, 'UTF-8') : null,
            ':unread_count' => ($hasMessage && $isIncoming) ? 1 : 0,
        ]);
    } catch (Exception $e) {
        // Puede haber una carrera con otra petición: recuperar la fila existente.
        $race = assignmentGetByPhone($pdo, $phone);
        if ($race) {
            return $race;
        }
        error_log('No se pudo crear la asignación: ' . $e->getMessage());
        return null;
    }

    $fresh = assignmentGetByPhone($pdo, $phone);
    if ($fresh && $picked) {
        $displayName = $safeName !== '' ? $safeName : $phone;
        assignmentCreateNotification(
            $pdo,
            (int)$picked['id'],
            $phone,
            'assigned',
            'Nuevo chat asignado',
            ($displayName !== '' ? $displayName . ': ' : '') . ($preview ?: 'Tienes una conversación nueva.'),
            false
        );
    } elseif ($fresh && !$picked && $isIncoming) {
        $displayName = $safeName !== '' ? $safeName : $phone;
        assignmentNotifyAdmins(
            $pdo,
            $phone,
            'queue',
            'Conversación sin asesor',
            $displayName . ': ' . ($preview ?: 'Mensaje nuevo')
        );
    }

    return $fresh;
}

/**
 * ¿Puede el usuario ver esta conversación?
 */
function assignmentCanAccessPhone($pdo, $user, $phone) {
    if (!$user) {
        return false;
    }
    if (!empty($user['is_admin'])) {
        return true;
    }

    $phone = assignmentNormalizePhone($phone);
    if ($phone === '') {
        return false;
    }

    $assignment = assignmentGetByPhone($pdo, $phone);
    if ($assignment) {
        if (!empty($assignment['assigned_user_id']) && (int)$assignment['assigned_user_id'] === (int)$user['id']) {
            return true;
        }
        if (empty($assignment['assigned_user_id'])
            && !empty($assignment['area_id'])
            && !empty($user['role_id'])
            && (int)$assignment['area_id'] === (int)$user['role_id']) {
            return true;
        }
        return false;
    }

    // Compatibilidad con entregas creadas antes de existir las asignaciones.
    try {
        $stmt = $pdo->prepare("
            SELECT assigned_user_id, area_id
            FROM conversation_handoffs
            WHERE phone = ? AND status IN ('pending','assigned')
            ORDER BY id DESC LIMIT 1
        ");
        $stmt->execute([$phone]);
        $handoff = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($handoff) {
            if (!empty($handoff['assigned_user_id']) && (int)$handoff['assigned_user_id'] === (int)$user['id']) {
                return true;
            }
            if (empty($handoff['assigned_user_id'])
                && !empty($handoff['area_id'])
                && !empty($user['role_id'])
                && (int)$handoff['area_id'] === (int)$user['role_id']) {
                return true;
            }
        }
    } catch (Exception $e) {
        // Sin entrega: no hay acceso.
    }

    return false;
}

/**
 * Sincroniza la asignación cuando cambia una entrega (handoff).
 */
function assignmentSyncFromHandoff($pdo, $phone, $status, $userId = null, $areaId = null) {
    $phone = assignmentNormalizePhone($phone);
    if ($phone === '') {
        return;
    }
    try {
        $existing = assignmentGetByPhone($pdo, $phone);
        if (!$existing) {
            if ($status === 'pending' && empty($userId)) {
                return;
            }
            // Sin asignación previa: crear una acorde al estado de la entrega.
            ensureConversationAssignment($pdo, $phone, null, null, null, false, $areaId ?: null, $userId ?: null);
            return;
        }

        $set = [];
        $params = [':phone' => $phone];
        if ($status === 'closed') {
            $set[] = "status = 'closed'";
            $set[] = "closed_at = NOW()";
        } elseif ($status === 'assigned') {
            $set[] = "status = 'assigned'";
            $set[] = "closed_at = NULL";
            $set[] = "assigned_at = COALESCE(assigned_at, NOW())";
            if ($userId) {
                $set[] = "assigned_user_id = COALESCE(assigned_user_id, :assigned_user_id)";
                $params[':assigned_user_id'] = (int)$userId;
            }
            if ($areaId) {
                $set[] = "area_id = COALESCE(area_id, :area_id)";
                $params[':area_id'] = (int)$areaId;
            }
        } else {
            $set[] = "status = 'queued'";
            $set[] = "assigned_user_id = NULL";
            $set[] = "closed_at = NULL";
        }

        if (!empty($set)) {
            $pdo->prepare("UPDATE conversation_assignments SET " . implode(', ', $set) . " WHERE phone = :phone")
                ->execute($params);
        }
    } catch (Exception $e) {
        error_log('No se pudo sincronizar la asignación con la entrega: ' . $e->getMessage());
    }
}
