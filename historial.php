<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';

// Procesar nuevo historial (solo médicos)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'nuevo' && isDoctor()) {
    $paciente_id = sanitize($_POST['paciente_id']);
    $sintomas = sanitize($_POST['sintomas']);
    $diagnostico = sanitize($_POST['diagnostico']);
    $tratamiento = sanitize($_POST['tratamiento']);
    $prescripciones = sanitize($_POST['prescripciones']);
    $observaciones = sanitize($_POST['observaciones']);
    $presion_arterial = sanitize($_POST['presion_arterial']);
    $temperatura = sanitize($_POST['temperatura']);
    $peso = sanitize($_POST['peso']);
    $altura = sanitize($_POST['altura']);
    
    $stmt = $pdo->prepare("
        INSERT INTO historiales_medicos 
        (paciente_id, medico_id, fecha_consulta, sintomas, diagnostico, tratamiento, 
         prescripciones, observaciones, presion_arterial, temperatura, peso, altura) 
        VALUES (?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    
    $stmt->execute([
        $paciente_id, $user_id, $sintomas, $diagnostico, $tratamiento,
        $prescripciones, $observaciones, $presion_arterial, $temperatura, $peso, $altura
    ]);
    
    // Actualizar estado de la cita si existe
    if (isset($_POST['cita_id'])) {
        $cita_id = sanitize($_POST['cita_id']);
        $stmt = $pdo->prepare("UPDATE citas SET estado = 'completada' WHERE id = ?");
        $stmt->execute([$cita_id]);
    }
    
    $_SESSION['success'] = 'Historial médico registrado exitosamente';
    redirect('historial.php');
}

// Obtener historiales
if (isPaciente()) {
    $stmt = $pdo->prepare("
        SELECT h.*, CONCAT(u.nombre, ' ', u.apellido) as medico_nombre, u.especialidad 
        FROM historiales_medicos h 
        JOIN usuarios u ON h.medico_id = u.id 
        WHERE h.paciente_id = ? 
        ORDER BY h.fecha_consulta DESC
    ");
    $stmt->execute([$user_id]);
} else {
    $stmt = $pdo->prepare("
        SELECT h.*, CONCAT(u.nombre, ' ', u.apellido) as paciente_nombre 
        FROM historiales_medicos h 
        JOIN usuarios u ON h.paciente_id = u.id 
        WHERE h.medico_id = ? 
        ORDER BY h.fecha_consulta DESC
    ");
    $stmt->execute([$user_id]);
}

$historiales = $stmt->fetchAll();

// Si es nuevo historial, obtener datos del paciente
if ($action === 'nuevo' && isDoctor() && isset($_GET['paciente_id'])) {
    $paciente_id = sanitize($_GET['paciente_id']);
    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE id = ? AND tipo_usuario = 'paciente'");
    $stmt->execute([$paciente_id]);
    $paciente = $stmt->fetch();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historiales Médicos - Registro para citas Médica</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <?php if ($action === 'nuevo' && isDoctor() && isset($paciente)): ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">Nuevo Historial Médico</h2>
                    <p>Paciente: <?php echo $paciente['nombre'] . ' ' . $paciente['apellido']; ?></p>
                </div>
                
                <form method="POST" action="">
                    <input type="hidden" name="paciente_id" value="<?php echo $paciente['id']; ?>">
                    <?php if (isset($_GET['cita_id'])): ?>
                        <input type="hidden" name="cita_id" value="<?php echo sanitize($_GET['cita_id']); ?>">
                    <?php endif; ?>
                    
                    <div class="form-section">
                        <h3>Signos Vitales</h3>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="presion_arterial">Presión Arterial</label>
                                <input type="text" id="presion_arterial" name="presion_arterial" 
                                       placeholder="120/80">
                            </div>
                            
                            <div class="form-group">
                                <label for="temperatura">Temperatura (°C)</label>
                                <input type="number" id="temperatura" name="temperatura" 
                                       step="0.1" min="35" max="42">
                            </div>
                            
                            <div class="form-group">
                                <label for="peso">Peso (kg)</label>
                                <input type="number" id="peso" name="peso" 
                                       step="0.1" min="1" max="300">
                            </div>
                            
                            <div class="form-group">
                                <label for="altura">Altura (m)</label>
                                <input type="number" id="altura" name="altura" 
                                       step="0.01" min="0.5" max="2.5">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3>Consulta Médica</h3>
                        <div class="form-group">
                            <label for="sintomas">Síntomas</label>
                            <textarea id="sintomas" name="sintomas" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="diagnostico">Diagnóstico</label>
                            <textarea id="diagnostico" name="diagnostico" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="tratamiento">Tratamiento</label>
                            <textarea id="tratamiento" name="tratamiento" rows="3" required></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="prescripciones">Prescripciones</label>
                            <textarea id="prescripciones" name="prescripciones" rows="3"></textarea>
                        </div>
                        
                        <div class="form-group">
                            <label for="observaciones">Observaciones</label>
                            <textarea id="observaciones" name="observaciones" rows="3"></textarea>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Guardar Historial</button>
                        <a href="historial.php" class="btn btn-secondary">Cancelar</a>
                    </div>
                </form>
            </div>
            
        <?php elseif ($action === 'ver' && isset($_GET['id'])): ?>
            <?php
            $historial_id = sanitize($_GET['id']);
            $query = isPaciente() 
                ? "SELECT h.*, CONCAT(u.nombre, ' ', u.apellido) as medico_nombre, u.especialidad 
                   FROM historiales_medicos h 
                   JOIN usuarios u ON h.medico_id = u.id 
                   WHERE h.id = ? AND h.paciente_id = ?"
                : "SELECT h.*, CONCAT(u.nombre, ' ', u.apellido) as paciente_nombre 
                   FROM historiales_medicos h 
                   JOIN usuarios u ON h.paciente_id = u.id 
                   WHERE h.id = ? AND h.medico_id = ?";
            
            $stmt = $pdo->prepare($query);
            $stmt->execute([$historial_id, $user_id]);
            $historial = $stmt->fetch();
            
            if ($historial):
            ?>
            <div class="card" id="historial-detalle">
                <div class="card-header">
                    <h2 class="card-title">Detalle del Historial Médico</h2>
                    <button onclick="imprimirReporte('historial-detalle')" class="btn btn-secondary">
                        Imprimir
                    </button>
                </div>
                
                <div class="historial-info">
                    <div class="info-row">
                        <strong>Fecha de Consulta:</strong> 
                        <?php echo formatDateTime($historial['fecha_consulta']); ?>
                    </div>
                    
                    <div class="info-row">
                        <strong><?php echo isPaciente() ? 'Médico' : 'Paciente'; ?>:</strong> 
                        <?php echo isPaciente() ? $historial['medico_nombre'] : $historial['paciente_nombre']; ?>
                        <?php if (isPaciente() && $historial['especialidad']): ?>
                            (<?php echo $historial['especialidad']; ?>)
                        <?php endif; ?>
                    </div>
                    
                    <h3>Signos Vitales</h3>
                    <div class="vitales-grid">
                        <?php if ($historial['presion_arterial']): ?>
                            <div class="vital-item">
                                <span class="vital-label">Presión Arterial:</span>
                                <span class="vital-value"><?php echo $historial['presion_arterial']; ?></span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($historial['temperatura']): ?>
                            <div class="vital-item">
                                <span class="vital-label">Temperatura:</span>
                                <span class="vital-value"><?php echo $historial['temperatura']; ?>°C</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($historial['peso']): ?>
                            <div class="vital-item">
                                <span class="vital-label">Peso:</span>
                                <span class="vital-value"><?php echo $historial['peso']; ?> kg</span>
                            </div>
                        <?php endif; ?>
                        
                        <?php if ($historial['altura']): ?>
                            <div class="vital-item">
                                <span class="vital-label">Altura:</span>
                                <span class="vital-value"><?php echo $historial['altura']; ?> m</span>
                            </div>
                        <?php endif; ?>
                    </div>
                    
                    <h3>Información Médica</h3>
                    <div class="info-section">
                        <h4>Síntomas</h4>
                        <p><?php echo nl2br($historial['sintomas']); ?></p>
                    </div>
                    
                    <div class="info-section">
                        <h4>Diagnóstico</h4>
                        <p><?php echo nl2br($historial['diagnostico']); ?></p>
                    </div>
                    
                    <div class="info-section">
                        <h4>Tratamiento</h4>
                        <p><?php echo nl2br($historial['tratamiento']); ?></p>
                    </div>
                    
                    <?php if ($historial['prescripciones']): ?>
                    <div class="info-section">
                        <h4>Prescripciones</h4>
                        <p><?php echo nl2br($historial['prescripciones']); ?></p>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($historial['observaciones']): ?>
                    <div class="info-section">
                        <h4>Observaciones</h4>
                        <p><?php echo nl2br($historial['observaciones']); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
                <div class="alert alert-error">Historial no encontrado</div>
            <?php endif; ?>
            
        <?php else: ?>
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title">
                        <?php echo isPaciente() ? 'Mi Historial Médico' : 'Historiales Médicos'; ?>
                    </h2>
                </div>
                
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success">
                        <?php 
                        echo $_SESSION['success'];
                        unset($_SESSION['success']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <?php if (count($historiales) > 0): ?>
                    <div class="table-responsive">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th><?php echo isPaciente() ? 'Médico' : 'Paciente'; ?></th>
                                    <th>Diagnóstico</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($historiales as $historial): ?>
                                    <tr>
                                        <td><?php echo formatDateTime($historial['fecha_consulta']); ?></td>
                                        <td>
                                            <?php echo isPaciente() ? $historial['medico_nombre'] : $historial['paciente_nombre']; ?>
                                            <?php if (isPaciente() && $historial['especialidad']): ?>
                                                <br><small><?php echo $historial['especialidad']; ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo substr($historial['diagnostico'], 0, 100) . '...'; ?></td>
                                        <td>
                                            <a href="historial.php?action=ver&id=<?php echo $historial['id']; ?>" 
                                               class="btn btn-sm btn-primary">Ver Detalle</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p>No hay historiales médicos registrados.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <style>
        .form-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .form-section h3 {
            margin-bottom: 20px;
            color: var(--primary-color);
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        
        .historial-info {
            padding: 20px;
        }
        
        .info-row {
            margin-bottom: 15px;
            padding: 10px;
            background: #f8f9fa;
            border-radius: 5px;
        }
        
        .vitales-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .vital-item {
            padding: 15px;
            background: #e3f2fd;
            border-radius: 8px;
            text-align: center;
        }
        
        .vital-label {
            display: block;
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .vital-value {
            display: block;
            font-size: 20px;
            font-weight: bold;
            color: var(--primary-color);
        }
        
        .info-section {
            margin-bottom: 25px;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        
        .info-section h4 {
            margin-bottom: 10px;
            color: var(--primary-color);
        }
    </style>
    
    <script src="assets/js/main.js"></script>
</body>
</html>