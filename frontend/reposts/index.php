<?php
/**
 * Redirección heredada: Inicio rápido ahora vive dentro de dashboard.php
 */
$qs = isset($_SERVER['QUERY_STRING']) ? trim((string)$_SERVER['QUERY_STRING']) : '';
header('Location: ../dashboard.php?section=inicio' . ($qs !== '' ? '&' . $qs : ''), true, 302);
exit();
