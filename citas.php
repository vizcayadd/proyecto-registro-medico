<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$action = $_GET['action'] ?? 'list';
$user_id = $_SESSION['user_id'];

// Procesar nueva cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'nueva') {
    $medico_id = sanitize($_POST['medico_id']);
    $fecha = sanitize($_POST['fecha']);
    $hora = sanitize($_POST['hora']);
    $motivo = sanitize($_POST['motivo']);
    
    $fecha_hora = $fecha . ' ' . $hora . ':00';
    
    // Verificar disponibilidad
    $stmt = $pdo->prepare("SELECT id FROM citas WHERE medico_id = ? AND fecha_hora = ? AND estado != 'cancelada'");
    $stmt->execute([$medico_id, $fecha_hora]);
    
    if ($stmt->rowCount() === 0) {
        $stmt = $pdo->prepare("INSERT INTO citas (paciente_id, medico_id, fecha_hora, motivo, estado) VALUES (?, ?, ?, ?, 'pendiente')");
        $stmt->execute([$user_id, $medico_id, $fecha_hora, $motivo]);
        
        // Programar recordatorio
        $cita_id = $pdo->lastInsertId();
        $fecha_recordatorio = date('Y-m-d H:i:s', strtotime($fecha_hora . ' -1 day'));
        $stmt = $pdo->prepare("INSERT INTO recordatorios (cita_id, fecha_envio) VALUES (?, ?)");
        $stmt->execute([$cita_id, $fecha_recordatorio]);
        
        $_SESSION['success'] = 'Cita agendada exitosamente';
        redirect('citas.php');
    } else {
        $error = 'El horario seleccionado no está disponible';
    }
}

// Obtener médicos disponibles
if ($action === 'nueva') {
    $stmt = $pdo->query("SELECT id, CONCAT(nombre, ' ', apellido) as nombre_completo, especialidad FROM usuarios WHERE tipo_usuario = 'medico' AND activo = 1");
    $medicos = $stmt->fetchAll();
}

// Obtener citas del usuario
$query = isDoctor() 
    ? "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) as paciente_nombre, u.telefono as paciente_telefono 
       FROM citas c 
       JOIN usuarios u ON c.paciente_id = u.id 
       WHERE c.medico_id = ? 
       ORDER BY c.fecha_hora DESC"
    : "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) as medico_nombre, u.especialidad 
       FROM citas c 
       JOIN usuarios u ON c.medico_id = u.id 
       WHERE c.paciente_id = ? 
       ORDER BY c.fecha_hora DESC";

$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$citas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Citas - Registro para citas Médica</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php if ($action === 'nueva' && isPaciente()): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Agendar Nueva Cita</h2>
                </div>
                
                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" action="" id="formCita">
                    <div class="form-group">
                        <label for="medico_id">Seleccionar Médico</label>
                        <select name="medico_id" id="medico_id" required onchange="cargarHorarios()">
                            <option value="">-- Seleccione un médico --</option>
                            <?php foreach ($medicos as $medico): ?>
                                <option value="<?php echo $medico['id']; ?>">
                                    <?php echo $medico['nombre_completo'] . ' - ' . $medico['especialidad']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="fecha">Fecha</label>
                        <input type="date" name="fecha" id="fecha" required 
                               min="<?php echo date('Y-m-d'); ?>" 
                               max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>"
                               onchange="cargarHorarios()">
                    </div>
                    
                    <div class="form-group">
                        <label for="hora">Hora</label>
                        <div id="horariosDisponibles" class="time-slots">
                            <p>Seleccione primero un médico y fecha</p>
                        </div>
                        <input type="hidden" name="hora" id="hora" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="motivo">Motivo de la consulta</label>
                        <textarea name="motivo" id="motivo" rows="4" 
                                  placeholder="Describa brevemente el motivo de su consulta"></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Agendar Cita</button>
                        <a href="citas.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
            
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Mis Citas</h2>
                    <?php if (isPaciente()): ?>
                        <a href="citas.php?action=nueva" class="btn btn-primary">Nueva Cita</a>
                    <?php endif; ?>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <?php if (count($citas) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha y Hora</th>
                                    <th><?php echo isDoctor() ? 'Paciente' : 'Médico'; ?></th>
                                    <th>Motivo</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($citas as $cita): ?>
                                    <tr>
                                        <td><?php echo formatDateTime($cita['fecha_hora']); ?></td>
                                        <td>
                                            <?php echo isDoctor() ? $cita['paciente_nombre'] : $cita['medico_nombre']; ?>
                                            <?php if (isPaciente() && $cita['especialidad']): ?>
                                                <br><small><?php echo $cita['especialidad']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo $cita['motivo'] ?: 'No especificado'; ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $cita['estado']; ?>">
                                                <?php echo ucfirst($cita['estado']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($cita['estado'] === 'pendiente' && isDoctor()): ?>
                                                <button onclick="cambiarEstadoCita(<?php echo $cita['id']; ?>, 'confirmada')" 
                                                        class="btn btn-sm btn-secondary">Confirmar</button>
                                            <?php endif; ?>
                                            
                                            <?php if (in_array($cita['estado'], ['pendiente', 'confirmada'])): ?>
                                                <button onclick="cambiarEstadoCita(<?php echo $cita['id']; ?>, 'cancelada')" 
                                                        class="btn btn-sm btn-danger">Cancelar</button>
                                            <?php endif; ?>
                                            
                                            <?php if (isDoctor() && $cita['estado'] === 'confirmada'): ?>
                                                <a href="historial.php?action=nuevo&paciente_id=<?php echo $cita['paciente_id']; ?>&cita_id=<?php echo $cita['id']; ?>" 
                                                   class="btn btn-sm btn-primary">Atender</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No hay citas registradas.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>