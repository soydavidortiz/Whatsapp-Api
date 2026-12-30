<?php
/**
 * Redirección heredada: Envío masivo ahora vive dentro de dashboard.php
 */
$qs = isset($_SERVER['QUERY_STRING']) ? trim((string)$_SERVER['QUERY_STRING']) : '';
header('Location: ../dashboard.php?section=masivo' . ($qs !== '' ? '&' . $qs : ''), true, 302);
exit();
