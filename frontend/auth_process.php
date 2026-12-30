<?php
   require_once __DIR__ . '/../backend/src/Auth.php';
   if (session_status() == PHP_SESSION_NONE) {
       session_start();
   }
   $auth = new Auth();
   function sendJsonResponse($success, $message = '', $error = '') {
       if (headers_sent()) {
           error_log("ADVERTENCIA: Encabezados ya enviados antes de sendJsonResponse(). Posible problema de salida inesperada.");
       }
       header('Content-Type: application/json');
       echo json_encode(['success' => $success, 'message' => $message, 'error' => $error]);
       exit();
   }
   if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
       $action = $_POST['action'];
       if ($action === 'login') {
           $username = $_POST['username'] ?? '';
           $password = $_POST['password'] ?? '';
           if (empty($username) || empty($password)) {
               sendJsonResponse(false, '', 'Por favor, introduce el nombre de usuario y la contraseña.');
           }
           try {
               if ($auth->login($username, $password)) {
                   
                   sendJsonResponse(true, '¡Inicio de sesión exitoso! Redirigiendo...');
               } else {
                   sendJsonResponse(false, '', 'Nombre de usuario o contraseña incorrectos.');
               }
           } catch (Exception $e) {
               sendJsonResponse(false, '', 'Error al intentar iniciar sesión: ' . $e->getMessage());
           }
       } elseif ($action === 'register') {
           $name = $_POST['name'] ?? '';
           $email = $_POST['email'] ?? '';
           $whatsapp = $_POST['whatsapp'] ?? null; 
           $username = $_POST['username'] ?? '';
           $password = $_POST['password'] ?? '';
           $confirm_password = $_POST['confirm_password'] ?? '';
           $permissions = [
               'chat_access' => isset($_POST['chat_access']) && $_POST['chat_access'] == '1',
               'contacts_access' => isset($_POST['contacts_access']) && $_POST['contacts_access'] == '1',
               'templates_access' => isset($_POST['templates_access']) && $_POST['templates_access'] == '1',
               'robots_access' => isset($_POST['robots_access']) && $_POST['robots_access'] == '1',
           ];
           if (empty($name) || empty($email) || empty($username) || empty($password) || empty($confirm_password)) {
               sendJsonResponse(false, '', 'Por favor, rellena todos los campos obligatorios.');
           }
           if ($password !== $confirm_password) {
               sendJsonResponse(false, '', 'Las contraseñas no coinciden.');
           }
           if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
               sendJsonResponse(false, '', 'Formato de correo electrónico inválido.');
           }
           if ($whatsapp && !preg_match('/^\+?\d{10,15}$/', $whatsapp)) { 
               sendJsonResponse(false, '', 'Formato de número de WhatsApp inválido. Utiliza el formato E.164 (Ej. +573001234567).');
           }
           try {
               if ($auth->register($name, $email, $whatsapp, $username, $password, $permissions)) {
                   sendJsonResponse(true, '¡Registro exitoso! Redirigiendo para iniciar sesión...');
               } else {
                   sendJsonResponse(false, '', 'Error al registrar el usuario. Por favor, inténtalo de nuevo.');
               }
           } catch (Exception $e) {
               sendJsonResponse(false, '', 'Error al registrar el usuario: ' . $e->getMessage());
           }
           } elseif ($action === 'logout') {
               $auth->logout();
               header("Location: login.php");
               exit();
           }
           } else {
               header("Location: login.php");
               exit();
           }
   ?>