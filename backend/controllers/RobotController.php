<?php
error_reporting(E_ALL & ~E_WARNING);
require_once __DIR__ . '/../config/db.php';
header('Content-Type: application/json; charset=utf-8'); 
class RobotController {
  // ================================
  // 📥 OBTENER FLUJOS
  // ================================
  public function getFlows() {
      try {
          $pdo = getDBConnection();
          $this->createFlowsTableIfNotExists($pdo);
          $query = "SELECT * FROM robot_flows ORDER BY created_at DESC";
          $stmt = $pdo->prepare($query);
          $stmt->execute();
          $flows = $stmt->fetchAll(PDO::FETCH_ASSOC);
          foreach ($flows as &$flow) {
              $flow['steps'] = $flow['steps'] ? json_decode($flow['steps'], true) : [];
              //$flow['total_steps'] = count($flow['steps']);
            $stepsArray = $flow['steps'] ? json_decode($flow['steps'], true) : [];
            $flow['steps'] = $stepsArray;
            $flow['total_steps'] = count($stepsArray);
            $flow['active'] = (bool)$flow['active'];
          }
          return [
              'status' => 'success',
              'data' => $flows,
              'message' => 'Flujos obtenidos correctamente'
          ];
      } catch (Exception $e) {
          error_log("Error obteniendo flujos: " . $e->getMessage());
          return [
              'status' => 'success', // Cambiar a success para evitar errores en frontend
              'data' => [],
              'message' => 'Sin flujos configurados'
          ];
      }
  }
  // ================================
  // 📝 CREAR FLUJO
  // ================================
  public function createFlow($data) {
    try {
        $pdo = getDBConnection();
        $this->createFlowsTableIfNotExists($pdo);
        // Validar datos requeridos
        if (empty($data['name'])) {
            throw new Exception('El nombre del flujo es requerido');
        }
        $query = "INSERT INTO robot_flows (name, description, steps, active, created_at) 
                  VALUES (:name, :description, :steps, :active, NOW())";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            ':name' => $data['name'],
            ':description' => $data['description'] ?? '',
            ':steps' => json_encode($data['steps'] ?? []),
            ':active' => isset($data['active']) ? (int)$data['active'] : 1
        ]);
        $flowId = $pdo->lastInsertId();
        return [
            'status' => 'success',
            'data' => [
                'id' => $flowId,
                'name' => $data['name'],
                'description' => $data['description'] ?? '',
                'steps' => $data['steps'] ?? [],
                'active' => isset($data['active']) ? (bool)$data['active'] : true
            ],
            'message' => 'Flujo creado correctamente'
        ];
    } catch (Exception $e) {
        error_log("Error creando flujo: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al crear el flujo: ' . $e->getMessage()
        ];
    }
}

  public function getFlow($flowId) {
    try {
        $pdo = getDBConnection();
        $this->createFlowsTableIfNotExists($pdo);
        $query = "SELECT * FROM robot_flows WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([':id' => $flowId]);
        $flow = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$flow) {
            return [
                'status' => 'error',
                'message' => 'Flujo no encontrado'
            ];
        }
        // Decodificar steps
        $stepsArray = $flow['steps'] ? json_decode($flow['steps'], true) : [];
        $flow['steps'] = is_array($stepsArray) ? $stepsArray : [];
        $flow['total_steps'] = count($flow['steps']);
        $flow['active'] = (bool)$flow['active'];
        return [
            'status' => 'success',
            'data' => $flow,
            'message' => 'Flujo obtenido correctamente'
        ];
    } catch (Exception $e) {
        error_log("Error obteniendo flujo: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al obtener el flujo'
        ];
    }
}



// ================================
// 📋 OBTENER PASOS DE UN FLUJO (NUEVO MÉTODO)
// ================================
public function getFlowSteps($flowId) {
    try {
        $pdo = getDBConnection();
        $query = "SELECT steps FROM robot_flows WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$flowId]);
        
        $flow = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$flow) {
            return [
                'status' => 'error',
                'message' => 'Flujo no encontrado'
            ];
        }
        
        // Decodificar JSON y validar estructura
        $steps = json_decode($flow['steps'], true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception('Formato JSON inválido en pasos: ' . json_last_error_msg());
        }
        
        return [
            'status' => 'success',
            'data' => is_array($steps) ? $steps : [],
            'message' => 'Pasos obtenidos correctamente'
        ];
        
    } catch (Exception $e) {
        error_log("Error en getFlowSteps: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al obtener pasos: ' . $e->getMessage(),
            'data' => []
        ];
    }
}



  // ================================
  // ✏️ ACTUALIZAR FLUJO
  // ================================
  public function updateFlow($data) {
      try {
          error_log("🤖 Actualizando flujo: " . print_r($data, true));
          if (empty($data['id'])) {
              return [
                  'status' => 'error',
                  'message' => 'ID del flujo es requerido'
              ];
          }
          if (empty($data['name'])) {
              return [
                  'status' => 'error',
                  'message' => 'El nombre del flujo es requerido'
              ];
          }
          $pdo = getDBConnection();
          // Verificar que existe
          $checkQuery = "SELECT id FROM robot_flows WHERE id = ?";
          $checkStmt = $pdo->prepare($checkQuery);
          $checkStmt->execute([$data['id']]);
          if (!$checkStmt->fetch()) {
              return [
                  'status' => 'error',
                  'message' => 'Flujo no encontrado'
              ];
          }
          // Actualizar
          $query = "UPDATE robot_flows SET 
                      name = ?, 
                      description = ?, 
                      trigger_word = ?, 
                      steps = ?, 
                      active = ?, 
                      updated_at = NOW() 
                    WHERE id = ?";
          $stmt = $pdo->prepare($query);
          $stmt->execute([
              $data['name'],
              $data['description'] ?? '',
              $data['trigger_word'] ?? '',
              json_encode($data['steps'] ?? []),
              isset($data['active']) ? ($data['active'] ? 1 : 0) : 1,
              $data['id']
          ]);
          error_log("✅ Flujo actualizado con ID: " . $data['id']);
          return [
              'status' => 'success',
              'message' => 'Flujo actualizado correctamente'
          ];
      } catch (Exception $e) {
          error_log("❌ Error actualizando flujo: " . $e->getMessage());
          return [
              'status' => 'error',
              'message' => 'Error al actualizar flujo: ' . $e->getMessage()
          ];
      }
  }
  // ================================
  // 🗑️ ELIMINAR FLUJO
  // ================================
  public function deleteFlow($id) {
      try {
          error_log("🤖 Eliminando flujo con ID: $id");
          
          if (empty($id)) {
              return [
                  'status' => 'error',
                  'message' => 'ID del flujo es requerido'
              ];
          }
          $pdo = getDBConnection();
          // Verificar que existe
          $checkQuery = "SELECT id FROM robot_flows WHERE id = ?";
          $checkStmt = $pdo->prepare($checkQuery);
          $checkStmt->execute([$id]);
          if (!$checkStmt->fetch()) {
              return [
                  'status' => 'error',
                  'message' => 'Flujo no encontrado'
              ];
          }
          // Eliminar
          $query = "DELETE FROM robot_flows WHERE id = ?";
          $stmt = $pdo->prepare($query);
          $stmt->execute([$id]);
          error_log("✅ Flujo eliminado con ID: $id");
          return [
              'status' => 'success',
              'message' => 'Flujo eliminado correctamente'
          ];
      } catch (Exception $e) {
        error_log("❌ Error eliminando flujo: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al eliminar flujo: ' . $e->getMessage()
        ];
    }
}
// ================================
// 🔑 OBTENER PALABRAS CLAVE
// ================================
public function getKeywords() {
    try {
        $pdo = getDBConnection();
        $this->createKeywordsTableIfNotExists($pdo);
        $query = "SELECT * FROM robot_keywords ORDER BY created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $keywords = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($keywords as &$keyword) {
            $keyword['active'] = (bool)$keyword['active'];
            $keyword['usage_count'] = (int)($keyword['usage_count'] ?? 0);
        }
        return [
            'status' => 'success',
            'data' => $keywords,
            'message' => 'Palabras clave obtenidas correctamente'
        ];
    } catch (Exception $e) {
        error_log("Error obteniendo keywords: " . $e->getMessage());
        return [
            'status' => 'success',
            'data' => [],
            'message' => 'Sin palabras clave configuradas'
        ];
    }
}
// ================================
// 📝 CREAR PALABRA CLAVE
// ================================
public function createKeyword($data) {
    try {
        error_log("🤖 Creando keyword: " . print_r($data, true));
        if (empty($data['word']) || empty($data['action'])) {
            return [
                'status' => 'error',
                'message' => 'Palabra clave y acción son requeridas'
            ];
        }
        $pdo = getDBConnection();
        $this->createKeywordsTableIfNotExists($pdo);
        // Verificar si ya existe
        $checkQuery = "SELECT id FROM robot_keywords WHERE word = ?";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute([strtolower(trim($data['word']))]);
        if ($checkStmt->fetch()) {
            return [
                'status' => 'error',
                'message' => 'Ya existe una palabra clave con ese texto'
            ];
        }
        $query = "INSERT INTO robot_keywords (word, action_type, action, active, usage_count, created_at, updated_at) 
                  VALUES (?, ?, ?, ?, 0, NOW(), NOW())";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            strtolower(trim($data['word'])),
            $data['action_type'] ?? 'message',
            $data['action'],
            isset($data['active']) ? ($data['active'] ? 1 : 0) : 1
        ]);
        $keywordId = $pdo->lastInsertId();
        error_log("✅ Keyword creada con ID: $keywordId");
        return [
            'status' => 'success',
            'message' => 'Palabra clave creada correctamente',
            'id' => $keywordId
        ];
    } catch (Exception $e) {
        error_log("❌ Error creando keyword: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al crear palabra clave: ' . $e->getMessage()
        ];
    }
}
// ================================
// ✏️ ACTUALIZAR PALABRA CLAVE
// ================================
public function updateKeyword($data) {
    try {
        error_log("🤖 Actualizando keyword: " . print_r($data, true));
        if (empty($data['id'])) {
            return [
                'status' => 'error',
                'message' => 'ID de la palabra clave es requerido'
            ];
        }
        if (empty($data['word']) || empty($data['action'])) {
            return [
                'status' => 'error',
                'message' => 'Palabra clave y acción son requeridas'
            ];
        }
        $pdo = getDBConnection();
        // Verificar que existe
        $checkQuery = "SELECT id FROM robot_keywords WHERE id = ?";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute([$data['id']]);
        if (!$checkStmt->fetch()) {
            return [
                'status' => 'error',
                'message' => 'Palabra clave no encontrada'
            ];
        }
        // Verificar duplicados (excluyendo el actual)
        $dupQuery = "SELECT id FROM robot_keywords WHERE word = ? AND id != ?";
        $dupStmt = $pdo->prepare($dupQuery);
        $dupStmt->execute([strtolower(trim($data['word'])), $data['id']]);
        if ($dupStmt->fetch()) {
            return [
                'status' => 'error',
                'message' => 'Ya existe otra palabra clave con ese texto'
            ];
        }
        // Actualizar
        $query = "UPDATE robot_keywords SET 
                    word = ?, 
                    action_type = ?, 
                    action = ?, 
                    active = ?, 
                    updated_at = NOW() 
                  WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            strtolower(trim($data['word'])),
            $data['action_type'] ?? 'message',
            $data['action'],
            isset($data['active']) ? ($data['active'] ? 1 : 0) : 1,
            $data['id']
        ]);
        error_log("✅ Keyword actualizada con ID: " . $data['id']);
        return [
            'status' => 'success',
            'message' => 'Palabra clave actualizada correctamente'
        ];
    } catch (Exception $e) {
        error_log("❌ Error actualizando keyword: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al actualizar palabra clave: ' . $e->getMessage()
        ];
    }
}
// ================================
// 💬 OBTENER RESPUESTAS RÁPIDAS
// ================================
public function getResponses() {
    try {
        $pdo = getDBConnection();
        $this->createResponsesTableIfNotExists($pdo);
        $query = "SELECT * FROM robot_responses ORDER BY created_at DESC";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($responses as &$response) {
            $response['active'] = (bool)$response['active'];
            $response['usage_count'] = (int)($response['usage_count'] ?? 0);
        }
        return [
            'status' => 'success',
            'data' => $responses,
            'message' => 'Respuestas rápidas obtenidas correctamente'
        ];
    } catch (Exception $e) {
        error_log("Error obteniendo responses: " . $e->getMessage());
        return [
            'status' => 'success',
            'data' => [],
            'message' => 'Sin respuestas rápidas configuradas'
        ];
    }
}
// ================================
// 📝 CREAR RESPUESTA RÁPIDA
// ================================
public function createResponse($data) {
    try {
        error_log("🤖 Creando response: " . print_r($data, true));
        if (empty($data['name']) || empty($data['trigger_word']) || empty($data['message'])) {
            return [
                'status' => 'error',
                'message' => 'Nombre, palabra clave y mensaje son requeridos'
            ];
        }
        $pdo = getDBConnection();
        $this->createResponsesTableIfNotExists($pdo);
        // Verificar si ya existe el trigger
        $checkQuery = "SELECT id FROM robot_responses WHERE trigger_word = ?";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute([strtolower(trim($data['trigger_word']))]);
        if ($checkStmt->fetch()) {
            return [
                'status' => 'error',
                'message' => 'Ya existe una respuesta con esa palabra clave'
            ];
        }
        $query = "INSERT INTO robot_responses (name, trigger_word, message, active, usage_count, created_at, updated_at) 
                  VALUES (?, ?, ?, ?, 0, NOW(), NOW())";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $data['name'],
            strtolower(trim($data['trigger_word'])),
            $data['message'],
            isset($data['active']) ? ($data['active'] ? 1 : 0) : 1
        ]);
        $responseId = $pdo->lastInsertId();
        error_log("✅ Response creada con ID: $responseId");
        return [
            'status' => 'success',
            'message' => 'Respuesta rápida creada correctamente',
            'id' => $responseId
        ];
    } catch (Exception $e) {
        error_log("❌ Error creando response: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al crear respuesta rápida: ' . $e->getMessage()
        ];
    }
}
// ================================
// ✏️ ACTUALIZAR RESPUESTA RÁPIDA
// ================================
public function updateResponse($data) {
    try {
        error_log("🤖 Actualizando response: " . print_r($data, true));
        if (empty($data['id'])) {
            return [
                'status' => 'error',
                'message' => 'ID de la respuesta es requerido'
            ];
        }
        if (empty($data['name']) || empty($data['trigger_word']) || empty($data['message'])) {
            return [
                'status' => 'error',
                'message' => 'Nombre, palabra clave y mensaje son requeridos'
            ];
        }
        $pdo = getDBConnection();
        // Verificar que existe
        $checkQuery = "SELECT id FROM robot_responses WHERE id = ?";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute([$data['id']]);
        if (!$checkStmt->fetch()) {
            return [
                'status' => 'error',
                'message' => 'Respuesta no encontrada'
            ];
        }
        // Verificar duplicados (excluyendo el actual)
        $dupQuery = "SELECT id FROM robot_responses WHERE trigger_word = ? AND id != ?";
        $dupStmt = $pdo->prepare($dupQuery);
        $dupStmt->execute([strtolower(trim($data['trigger_word'])), $data['id']]);
        if ($dupStmt->fetch()) {
            return [
                'status' => 'error',
                'message' => 'Ya existe otra respuesta con esa palabra clave'
            ];
        }
        // Actualizar
        $query = "UPDATE robot_responses SET 
                    name = ?, 
                    trigger_word = ?, 
                    message = ?, 
                    active = ?, 
                    updated_at = NOW() 
                  WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            $data['name'],
            strtolower(trim($data['trigger_word'])),
            $data['message'],
            isset($data['active']) ? ($data['active'] ? 1 : 0) : 1,
            $data['id']
        ]);
        error_log("✅ Response actualizada con ID: " . $data['id']);
        return [
            'status' => 'success',
            'message' => 'Respuesta rápida actualizada correctamente'
        ];
    } catch (Exception $e) {
        error_log("❌ Error actualizando response: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al actualizar respuesta rápida: ' . $e->getMessage()
        ];
    }
}
// ================================
// ⚙️ CONFIGURACIÓN DEL ROBOT - VERSIÓN CORREGIDA
// ================================
public function getConfig() {
    try {
        $pdo = getDBConnection();
        $this->createConfigTableIfNotExists($pdo);
        $query = "SELECT * FROM robot_config ORDER BY id DESC LIMIT 1";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $config = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$config) {
            // Crear configuración por defecto
            $defaultConfig = [
                'active' => true,
                'default_message' => 'Hola, gracias por escribirnos. En breve te atenderemos.',
                'response_delay' => 2,
                'working_hours_start' => '08:00',
                'working_hours_end' => '18:00',
                'working_days' => json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday'])
            ];
            $insertQuery = "INSERT INTO robot_config (active, default_message, response_delay, working_hours_start, working_hours_end, working_days, created_at) 
                           VALUES (:active, :default_message, :response_delay, :working_hours_start, :working_hours_end, :working_days, NOW())";
            $insertStmt = $pdo->prepare($insertQuery);
            $insertStmt->execute($defaultConfig);
            $config = $defaultConfig;
            $config['id'] = $pdo->lastInsertId();
        }
        // Decodificar working_days si es JSON
        if (isset($config['working_days']) && is_string($config['working_days'])) {
            $config['working_days'] = json_decode($config['working_days'], true);
        }
        return [
            'status' => 'success',
            'data' => $config,
            'message' => 'Configuración obtenida correctamente'
        ];
    } catch (Exception $e) {
        error_log("Error obteniendo configuración: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al obtener configuración: ' . $e->getMessage()
        ];
    }
}
// ================================
// 💾 GUARDAR CONFIGURACIÓN
// ================================
// MÉTODO CORREGIDO para saveConfig()
public function saveConfig($data) {
    try {
        $pdo = getDBConnection();
        $this->createConfigTableIfNotExists($pdo);
        // Convertir working_days a JSON si es array
        if (isset($data['working_days']) && is_array($data['working_days'])) {
            $data['working_days'] = json_encode($data['working_days']);
        }
        // Verificar si ya existe configuración
        $checkQuery = "SELECT id FROM robot_config LIMIT 1";
        $checkStmt = $pdo->prepare($checkQuery);
        $checkStmt->execute();
        $exists = $checkStmt->fetch();
        if ($exists) {
            // Actualizar configuración existente
            $query = "UPDATE robot_config SET 
                      active = :active,
                      default_message = :default_message,
                      response_delay = :response_delay,
                      working_hours_start = :working_hours_start,
                      working_hours_end = :working_hours_end,
                      working_days = :working_days,
                      updated_at = NOW()
                      WHERE id = :id";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':active' => isset($data['active']) ? (int)$data['active'] : 1,
                ':default_message' => $data['default_message'] ?? '',
                ':response_delay' => $data['response_delay'] ?? 2,
                ':working_hours_start' => $data['working_hours_start'] ?? '08:00',
                ':working_hours_end' => $data['working_hours_end'] ?? '18:00',
                ':working_days' => $data['working_days'] ?? json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday']),
                ':id' => $exists['id']
            ]);
        } else {
            // Crear nueva configuración
            $query = "INSERT INTO robot_config (active, default_message, response_delay, working_hours_start, working_hours_end, working_days, created_at) 
                      VALUES (:active, :default_message, :response_delay, :working_hours_start, :working_hours_end, :working_days, NOW())";
            $stmt = $pdo->prepare($query);
            $stmt->execute([
                ':active' => isset($data['active']) ? (int)$data['active'] : 1,
                ':default_message' => $data['default_message'] ?? '',
                ':response_delay' => $data['response_delay'] ?? 2,
                ':working_hours_start' => $data['working_hours_start'] ?? '08:00',
                ':working_hours_end' => $data['working_hours_end'] ?? '18:00',
                ':working_days' => $data['working_days'] ?? json_encode(['monday', 'tuesday', 'wednesday', 'thursday', 'friday'])
            ]);
        }
        return [
            'status' => 'success',
            'message' => 'Configuración guardada correctamente'
        ];
    } catch (Exception $e) {
        error_log("Error guardando configuración: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al guardar configuración: ' . $e->getMessage()
        ];
    }
}
// ================================
// 📬 OBTENER MENSAJES NUEVOS
// ================================
public function getNewMessages() {
    try {
        $pdo = getDBConnection();
        // Obtener solo mensajes NO procesados de los últimos 10 minutos
        $query = "SELECT id, wa_id, wam_id, type, body, status, caption, created_at 
                  FROM messages 
                  WHERE outgoing = 0 
                  AND (robot_processed IS NULL OR robot_processed = 0)
                  AND status = 'received'
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                  AND body IS NOT NULL 
                  AND body != ''
                  ORDER BY created_at DESC 
                  LIMIT 10";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        // Procesar cada mensaje
        $processedMessages = [];
        foreach ($messages as $message) {
            // Determinar el contenido del mensaje
            $messageContent = '';
            switch ($message['type']) {
                case 'text':
                    $messageContent = $message['body'] ?: '';
                    break;
                case 'image':
                case 'document':
                case 'audio':
                case 'video':
                    $messageContent = $message['caption'] ?: "[Mensaje de {$message['type']}]";
                    break;
                default:
                    $messageContent = $message['body'] ?: "[Mensaje de {$message['type']}]";
            }
            $processedMessages[] = [
                'id' => (int)$message['id'],
                'wa_id' => $message['wa_id'],
                'body' => $messageContent,
                'type' => $message['type'],
                'created_at' => $message['created_at']
            ];
        }
        return [
            'status' => 'success',
            'data' => $processedMessages,
            'debug' => true,
            'message' => count($processedMessages) . ' mensajes nuevos encontrados'
        ];
    } catch (Exception $e) {
        error_log("Error obteniendo mensajes nuevos: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al obtener mensajes: ' . $e->getMessage(),
            'data' => []
        ];
    }
}
// ================================
// ✅ MARCAR MENSAJE COMO PROCESADO
// ================================
public function markMessageAsProcessed($messageId) {
    try {
        $pdo = getDBConnection();
        // Agregar columna si no existe
        $this->addRobotProcessedColumn($pdo);
        $query = "UPDATE messages SET robot_processed = 1, robot_processed_at = NOW() WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([':id' => $messageId]);
        return [
            'status' => 'success',
            'message' => 'Mensaje marcado como procesado'
        ];
    } catch (Exception $e) {
        error_log("Error marcando mensaje procesado: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al marcar mensaje: ' . $e->getMessage()
        ];
    }
}

private function addRobotProcessedColumn($pdo) {
    try {
        // Verificar si la columna existe
        $query = "SHOW COLUMNS FROM messages LIKE 'robot_processed'";
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        if ($stmt->rowCount() == 0) {
            // Agregar columnas para el robot
            $alterQuery = "ALTER TABLE messages 
                          ADD COLUMN robot_processed TINYINT(1) DEFAULT 0,
                          ADD COLUMN robot_processed_at TIMESTAMP NULL";
            $pdo->exec($alterQuery);
            error_log("Columnas robot_processed agregadas a la tabla messages");
        }
    } catch (Exception $e) {
        error_log("Error agregando columnas robot: " . $e->getMessage());
    }
}

public function sendMessage($waId, $message, $type = 'text', $mediaUrl = null, $caption = null) {
    try {
        $pdo = getDBConnection();
        $normalizedPhone = preg_replace('/[^\d]/', '', (string)$waId);
        $normalizedPhone = ltrim((string)$normalizedPhone, '+');

        $meta = $this->sendToMetaCloud($normalizedPhone, $type, $message, $mediaUrl, $caption);

        $metaSuccess = !empty($meta['success']) && !empty($meta['message_id']);
        $status = $metaSuccess ? 'sent' : 'failed';
        $wamId = $metaSuccess ? (string)$meta['message_id'] : 'bot_' . uniqid();

        $query = "INSERT INTO messages (wa_id, wam_id, type, outgoing, body, status, created_at, updated_at) 
                  VALUES (:wa_id, :wam_id, :type, 1, :body, :status, NOW(), NOW())";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            ':wa_id' => $normalizedPhone,
            ':wam_id' => $wamId,
            ':type' => $type,
            ':body' => $message,
            ':status' => $status
        ]);
        $messageId = $pdo->lastInsertId();

        return [
            'status' => 'success',
            'data' => [
                'id' => $messageId,
                'wa_id' => $normalizedPhone,
                'message' => $message,
                'type' => $type,
                'meta_message_id' => $wamId,
                'meta_success' => (bool)$metaSuccess,
                'meta' => $meta
            ],
            'message' => $metaSuccess ? 'Mensaje enviado correctamente' : 'Meta no pudo entregar el mensaje: ' . ($meta['error'] ?? 'error desconocido'),
            'meta' => $meta
        ];
    } catch (Exception $e) {
        error_log("Error enviando mensaje: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al enviar mensaje: ' . $e->getMessage()
        ];
    }
}
public function sendToMetaCloud($phone, $type, $content = '', $mediaUrl = null, $caption = null) {
    $token = env('WHATSAPP_ACCESS_TOKEN', defined('WHATSAPP_ACCESS_TOKEN') ? WHATSAPP_ACCESS_TOKEN : '');
    $phoneId = env('PHONE_NUMBER_ID', defined('PHONE_NUMBER_ID') ? PHONE_NUMBER_ID : '');
    $version = env('WHATSAPP_GRAPH_VERSION', defined('WHATSAPP_GRAPH_VERSION') ? WHATSAPP_GRAPH_VERSION : 'v25.0');

    if (empty($token) || empty($phoneId)) {
        return ['success' => false, 'error' => 'Credenciales de Meta no configuradas (WHATSAPP_ACCESS_TOKEN / PHONE_NUMBER_ID).'];
    }

    $type = strtolower(trim((string)$type));
    $payload = [
        'messaging_product' => 'whatsapp',
        'to' => (string)$phone
    ];

    if ($type === 'image') {
        $payload['type'] = 'image';
        $payload['image'] = ['link' => (string)($mediaUrl ?? '')];
        if (!empty(trim((string)$caption))) { $payload['image']['caption'] = $caption; }
    } elseif ($type === 'video') {
        $payload['type'] = 'video';
        $payload['video'] = ['link' => (string)($mediaUrl ?? '')];
        if (!empty(trim((string)$caption))) { $payload['video']['caption'] = $caption; }
    } elseif ($type === 'document') {
        $payload['type'] = 'document';
        $payload['document'] = ['link' => (string)($mediaUrl ?? '')];
    } elseif ($type === 'audio') {
        $payload['type'] = 'audio';
        $payload['audio'] = ['link' => (string)($mediaUrl ?? '')];
    } else {
        $payload['type'] = 'text';
        $payload['text'] = ['body' => $content];
    }

    $url = 'https://graph.facebook.com/' . $version . '/' . $phoneId . '/messages';
    $ch = curl_init();
    curl_apply_ssl($ch);
    curl_setopt_array($ch, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Authorization: Bearer ' . $token,
            'Content-Type: application/json'
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($curlError) {
        return ['success' => false, 'error' => 'cURL Error: ' . $curlError];
    }

    $responseData = json_decode($response, true);
    if ($httpCode >= 200 && $httpCode < 300 && !empty($responseData['messages'][0]['id'])) {
        return ['success' => true, 'message_id' => $responseData['messages'][0]['id'], 'response' => $responseData];
    }

    return [
        'success' => false,
        'error' => $responseData['error']['message'] ?? ('HTTP ' . $httpCode),
        'response' => $responseData
    ];
  }

  private function findFlowByTrigger($messageBody) {
    try {
        $flows = $this->getFlows();
        if (($flows['status'] ?? '') !== 'success') {
            return null;
        }
        foreach ($flows['data'] as $flow) {
            $trigger = strtolower(trim((string)($flow['trigger_word'] ?? '')));
            if ($trigger === '') {
                continue;
            }
            $words = array_map('trim', explode(',', $trigger));
            foreach ($words as $word) {
                if ($word !== '' && strpos($messageBody, strtolower($word)) !== false) {
                    return $flow;
                }
            }
        }
        return null;
    } catch (Exception $e) {
        return null;
    }
  }

  private function executeFlow($flow, $waId, $message) {
    $steps = is_array($flow['steps'] ?? null) ? $flow['steps'] : [];
    $sent = 0;
    foreach ($steps as $step) {
        if (empty($step['content']) && empty($step['media_url'])) {
            continue;
        }
        if ((string)($step['step_type'] ?? '') === 'menu') {
            $body = (string)($step['content'] ?? 'Selecciona una opcion');
            $send = $this->sendMessage($waId, $body, 'text');
        } else {
            $type = ((string)($step['step_type'] ?? '') === 'media') ? (string)($step['media_type'] ?? 'image') : 'text';
            $send = $this->sendMessage($waId, (string)($step['content'] ?? ''), $type, (string)($step['media_url'] ?? null));
        }
        $sent++;
        if (empty($send['success'])) {
            break;
        }
    }
    if (!empty($message['id'])) {
        $this->markMessageAsProcessed($message['id']);
    }
    return ['sent' => $sent];
  }

public function processMessage($message) {
    try {
        $pdo = getDBConnection();
        $config = $this->getConfig();
        if (!$config['data']['active']) {
            return [
                'status' => 'skipped',
                'message' => 'Robot desactivado'
            ];
        }
        $messageBody = strtolower(trim((string)($message['body'] ?? '')));
        $waId = preg_replace('/[^\d]/', '', (string)$message['wa_id']);
        $flow = $this->findFlowByTrigger($messageBody);
        if ($flow) {
            $this->executeFlow($flow, $waId, $message);
            return [
                'status' => 'success',
                'message' => 'Flujo ejecutado'
            ];
        }

        $keywords = $this->getKeywords();
        foreach ($keywords['data'] as $keyword) {
            if (strpos($messageBody, strtolower($keyword['keyword'])) !== false) {
                $this->sendMessage($waId, $keyword['response']);
                $this->markMessageAsProcessed($message['id']);
                return [
                    'status' => 'success',
                    'message' => 'Mensaje procesado con palabra clave: ' . $keyword['keyword']
                ];
            }
        }
        $responses = $this->getResponses();
        foreach ($responses['data'] as $response) {
            if (strtolower($response['trigger']) === $messageBody) {
                $this->sendMessage($waId, $response['message']);
                $this->markMessageAsProcessed($message['id']);
                return [
                    'status' => 'success',
                    'message' => 'Mensaje procesado con respuesta rapida: ' . $response['trigger']
                ];
            }
        }
        // Entrenamiento (respuestas simples sin opciones)
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("SELECT * FROM robot_training WHERE active = 1 ORDER BY id ASC");
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $best = null; $bestScore = 0;
            $stop = ['para','por','con','como','que','los','las','del','una','uno','unos','unas','mas','pero','sus','este','esta','estos','estas','sobre','desde','hay','ser','son','quiero','necesito','tienen','tiene','puedo','hola','buenas','dias','tardes','noches','favor','gracias'];
            $msgWords = preg_split('/[^a-z0-9]+/u', strtolower(trim($messageBody)), -1, PREG_SPLIT_NO_EMPTY);
            $msgTokens = array_values(array_unique(array_filter($msgWords, function($w) use ($stop){ return strlen($w) >= 3 && !in_array($w, $stop, true); })));
            foreach ($rows as $row) {
                $score = 0;
                foreach (preg_split('/[,;|]+/u', (string)($row['keywords'] ?? '')) as $kw) {
                    $k = trim(strtolower($kw));
                    if ($k === '' || strlen($k) < 3) continue;
                    if (strpos($messageBody, $k) !== false) { $score += 4; }
                }
                $qWords = preg_split('/[^a-z0-9]+/u', strtolower(trim((string)($row['question'] ?? ''))), -1, PREG_SPLIT_NO_EMPTY);
                $qTokens = array_unique(array_filter($qWords, function($w) use ($stop){ return strlen($w) >= 3 && !in_array($w, $stop, true); }));
                $overlap = 0;
                foreach ($qTokens as $t) { if (in_array($t, $msgTokens, true)) $overlap++; }
                $score += min($overlap, 4);
                if ($score > $bestScore) { $bestScore = $score; $best = $row; }
            }
            $minScore = (count($msgTokens) <= 2) ? 2 : 3;
            if ($best && $bestScore >= $minScore) {
                $ans = trim((string)($best['answer'] ?? ''));
                if ($ans !== '') {
                    $this->sendMessage($waId, $ans);
                }
                if (!empty($best['media_url'])) {
                    $this->sendMessage($waId, (string)$best['media_url'], (string)($best['media_type'] ?? 'image'));
                }
                $this->markMessageAsProcessed($message['id']);
                return [
                    'status' => 'success',
                    'message' => 'Mensaje procesado con entrenamiento: ' . ($best['question'] ?? '')
                ];
            }
        } catch (Exception $e) {
            error_log('Training lookup failed: ' . $e->getMessage());
        }
        if (!empty($config['data']['default_message'])) {
            $this->sendMessage($waId, $config['data']['default_message']);
        }
        $this->markMessageAsProcessed($message['id']);
        return [
            'status' => 'success',
            'message' => 'Mensaje procesado con respuesta por defecto'
        ];
    } catch (Exception $e) {
        error_log("Error procesando mensaje: " . $e->getMessage());
        return [
            'status' => 'error',
            'message' => 'Error al procesar mensaje: ' . $e->getMessage()
        ];
    }
}

  private function createFlowsTableIfNotExists($pdo) {
    $query = "CREATE TABLE IF NOT EXISTS robot_flows (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        trigger_word VARCHAR(100),
        steps JSON,
        active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_trigger (trigger_word),
        INDEX idx_active (active)
    )";
    $pdo->exec($query);
  }

  private function createKeywordsTableIfNotExists($pdo) {
    $query = "CREATE TABLE IF NOT EXISTS robot_keywords (
        id INT AUTO_INCREMENT PRIMARY KEY,
        word VARCHAR(100) NOT NULL UNIQUE,
        action_type ENUM('message', 'flow') DEFAULT 'message',
        action TEXT NOT NULL,
        active BOOLEAN DEFAULT TRUE,
        usage_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_word (word),
        INDEX idx_active (active)
    )";
    $pdo->exec($query);
  }

  private function createResponsesTableIfNotExists($pdo) {
    $query = "CREATE TABLE IF NOT EXISTS robot_responses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        trigger_word VARCHAR(100) NOT NULL UNIQUE,
        message TEXT NOT NULL,
        active BOOLEAN DEFAULT TRUE,
        usage_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_trigger (trigger_word),
        INDEX idx_active (active)
    )";
    $pdo->exec($query);
  }

  private function createConfigTableIfNotExists($pdo) {
    $query = "CREATE TABLE IF NOT EXISTS robot_config (
        id INT AUTO_INCREMENT PRIMARY KEY,
        config_key VARCHAR(100) NOT NULL UNIQUE,
        config_value TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_key (config_key)
    )";
    $pdo->exec($query);
  }

  private function createMessagesTableIfNotExists($pdo) {
    $query = "CREATE TABLE IF NOT EXISTS whatsapp_messages (
        id INT AUTO_INCREMENT PRIMARY KEY,
        message_id VARCHAR(255),
        from_number VARCHAR(20),
        to_number VARCHAR(20),
        contact_name VARCHAR(255),
        message TEXT,
        direction ENUM('incoming', 'outgoing') DEFAULT 'incoming',
        processed BOOLEAN DEFAULT FALSE,
        processed_at TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_processed (processed),
        INDEX idx_direction (direction),
        INDEX idx_from (from_number)
    )";
    $pdo->exec($query);
  }
}
