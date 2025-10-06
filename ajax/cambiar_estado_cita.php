<?php
require_once '../config/database.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    die('No autorizado');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cita_id = sanitize($_POST['cita_id']);
    $nuevo_estado = sanitize($_POST['estado']);
    
    // Verificar que la cita pertenezca al usuario
    if (isDoctor()) {
        $stmt = $pdo->prepare("UPDATE citas SET estado = ? WHERE id = ? AND medico_id = ?");
        $stmt->execute([$nuevo_estado, $cita_id, $_SESSION['user_id']]);
    } else {
        $stmt = $pdo->prepare("UPDATE citas SET estado = ? WHERE id = ? AND paciente_id = ?");
        $stmt->execute([$nuevo_estado, $cita_id, $_SESSION['user_id']]);
    }
    
    $_SESSION['success'] = 'Estado de la cita actualizado correctamente';
}

redirect('../citas.php');
?>