<?php
/**
 * Redirección heredada: Reportes ahora vive dentro de dashboard.php
 */
$qs = isset($_SERVER['QUERY_STRING']) ? trim((string)$_SERVER['QUERY_STRING']) : '';
header('Location: ../dashboard.php?section=reportes' . ($qs !== '' ? '&' . $qs : ''), true, 302);
exit();
