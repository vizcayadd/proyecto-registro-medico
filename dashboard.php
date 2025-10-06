<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$tipo_usuario = $_SESSION['tipo_usuario'];

// Obtener estadísticas según el tipo de usuario
if (isDoctor() || isAdmin()) {
    // Estadísticas para médicos
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN estado = 'pendiente' THEN 1 END) as citas_pendientes,
            COUNT(CASE WHEN estado = 'confirmada' THEN 1 END) as citas_confirmadas,
            COUNT(CASE WHEN DATE(fecha_hora) = CURDATE() THEN 1 END) as citas_hoy,
            COUNT(DISTINCT paciente_id) as total_pacientes
        FROM citas 
        WHERE medico_id = ? AND fecha_hora >= CURDATE()
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
} else {
    // Estadísticas para pacientes
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(CASE WHEN estado IN ('pendiente', 'confirmada') THEN 1 END) as citas_proximas,
            COUNT(CASE WHEN estado = 'completada' THEN 1 END) as citas_completadas,
            COUNT(DISTINCT medico_id) as total_medicos
        FROM citas 
        WHERE paciente_id = ?
    ");
    $stmt->execute([$user_id]);
    $stats = $stmt->fetch();
}

// Obtener próximas citas
$query = isDoctor() 
    ? "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) as paciente_nombre 
       FROM citas c 
       JOIN usuarios u ON c.paciente_id = u.id 
       WHERE c.medico_id = ? AND c.fecha_hora >= NOW() 
       ORDER BY c.fecha_hora ASC LIMIT 5"
    : "SELECT c.*, CONCAT(u.nombre, ' ', u.apellido) as medico_nombre 
       FROM citas c 
       JOIN usuarios u ON c.medico_id = u.id 
       WHERE c.paciente_id = ? AND c.fecha_hora >= NOW() 
       ORDER BY c.fecha_hora ASC LIMIT 5";

$stmt = $pdo->prepare($query);
$stmt->execute([$user_id]);
$proximas_citas = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SisteRegistro para citas Médica</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <h1>Bienvenido, <?php echo $_SESSION['nombre'] . ' ' . $_SESSION['apellido']; ?></h1>
        
        <div class="dashboard-grid">
            <?php if (isDoctor() || isAdmin()): ?>
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-number"><?php echo $stats['citas_hoy'] ?? 0; ?></div>
                    <div class="stat-label">Citas Hoy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⏳</div>
                    <div class="stat-number"><?php echo $stats['citas_pendientes'] ?? 0; ?></div>
                    <div class="stat-label">Citas Pendientes</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-number"><?php echo $stats['citas_confirmadas'] ?? 0; ?></div>
                    <div class="stat-label">Citas Confirmadas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?php echo $stats['total_pacientes'] ?? 0; ?></div>
                    <div class="stat-label">Total Pacientes</div>
                </div>
            <?php else: ?>
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-number"><?php echo $stats['citas_proximas'] ?? 0; ?></div>
                    <div class="stat-label">Citas Próximas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">✅</div>
                    <div class="stat-number"><?php echo $stats['citas_completadas'] ?? 0; ?></div>
                    <div class="stat-label">Citas Completadas</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">👨‍⚕️</div>
                    <div class="stat-number"><?php echo $stats['total_medicos'] ?? 0; ?></div>
                    <div class="stat-label">Médicos Visitados</div>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Próximas Citas</h2>
            </div>
            
            <?php if (count($proximas_citas) > 0): ?>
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
                            <?php foreach ($proximas_citas as $cita): ?>
                                <tr>
                                    <td><?php echo formatDateTime($cita['fecha_hora']); ?></td>
                                    <td><?php echo isDoctor() ? $cita['paciente_nombre'] : $cita['medico_nombre']; ?></td>
                                    <td><?php echo $cita['motivo'] ?: 'No especificado'; ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $cita['estado']; ?>">
                                            <?php echo ucfirst($cita['estado']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="citas.php?id=<?php echo $cita['id']; ?>" class="btn btn-sm btn-primary">
                                            Ver detalles
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p>No hay citas próximas programadas.</p>
            <?php endif; ?>
        </div>
        
        <?php if (isPaciente()): ?>
            <div class="card">
                <a href="citas.php?action=nueva" class="btn btn-primary btn-block">
                    Agendar Nueva Cita
                </a>
            </div>
        <?php endif; ?>
    </div>
    
    <script src="assets/js/main.js"></script>
</body>
</html>