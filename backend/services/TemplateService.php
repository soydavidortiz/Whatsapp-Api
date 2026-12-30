<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../models/Template.php';

class TemplateService {
    public function getById($id) {
        $id = intval($id);
        if ($id <= 0) return null;
        if (!class_exists('Template')) {
            require_once __DIR__ . '/../models/Template.php';
        }
        return Template::getById($id);
    }
}
