<?php
require_once __DIR__.'/../services/WhatsAppService.php';

class MessageQueueService {
    private $whatsappService;
    private $db;
    
    public function __construct() {
        $this->whatsappService = new WhatsAppService();
        $this->db = Database::getConnection();
    }
    
    public function processBatch($batchId) {
        $stmt = $this->db->prepare("SELECT * FROM message_queue WHERE batch_id = ? AND status = 'PENDING'");
        $stmt->execute([$batchId]);
        $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($messages as $msg) {
            $this->processMessage($msg);
        }
    }
    
    private function processMessage($message) {
        try {
            $payload = json_decode($message['payload'], true);
            $this->whatsappService->sendTemplateMessage(
                $payload['template_id'],
                $payload['phone'],
                $payload['parameters']
            );
            
            $this->updateStatus($message['id'], 'SENT');
        } catch (Exception $e) {
            $this->handleError($message, $e);
        }
    }
    
    private function updateStatus($messageId, $status) {
        $stmt = $this->db->prepare("UPDATE message_queue SET status = ?, updated_at = NOW() WHERE id = ?");
        $stmt->execute([$status, $messageId]);
    }
    
    private function handleError($message, $exception) {
        $retryCount = $message['retry_count'] + 1;
        $maxRetries = 3;
        
        if ($retryCount >= $maxRetries) {
            $this->updateStatus($message['id'], 'FAILED');
        } else {
            $stmt = $this->db->prepare("UPDATE message_queue SET retry_count = ?, error = ? WHERE id = ?");
            $stmt->execute([$retryCount, $exception->getMessage(), $message['id']]);
        }
    }
}
