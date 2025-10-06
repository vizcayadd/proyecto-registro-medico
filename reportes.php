<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (!isLoggedIn() || (!isDoctor() && !isAdmin())) {
    redirect('dashboard.php');
}

$user_id = $_SESSION['user_id'];
$tipo_reporte = $_GET['tipo'] ?? 'citas';
$fecha_inicio = $_GET['fecha_inicio'] ?? date('Y-m-01');
$fecha_fin = $_GET['fecha_fin'] ?? date('Y-m-t');

// Obtener datos según el tipo de reporte
switch ($tipo_reporte) {
    case 'citas':
        $stmt = $pdo->prepare("
            SELECT 
                DATE(fecha_hora) as fecha,
                COUNT(*) as total,
                SUM(CASE WHEN estado = 'completada' THEN 1 ELSE 0 END) as completadas,
                SUM(CASE WHEN estado = 'cancelada' THEN 1 ELSE 0 END) as canceladas
            FROM citas 
            WHERE medico_id = ? AND fecha_hora BETWEEN ? AND ?
            GROUP BY DATE(fecha_hora)
            ORDER BY fecha
        ");
        $stmt->execute([$user_id, $fecha_inicio, $fecha_fin . ' 23:59:59']);
        $datos = $stmt->fetchAll();
        break;
        
    case 'pacientes':
        $stmt = $pdo->prepare("
            SELECT 
                u.id,
                CONCAT(u.nombre, ' ', u.apellido) as nombre,
                COUNT(DISTINCT c.id) as total_citas,
                COUNT(DISTINCT h.id) as total_historiales,
                MAX(c.fecha_hora) as ultima_cita
            FROM usuarios u
            LEFT JOIN citas c ON u.id = c.paciente_id AND c.medico_id = ?
            LEFT JOIN historiales_medicos h ON u.id = h.paciente_id AND h.medico_id = ?
            WHERE u.tipo_usuario = 'paciente'
            GROUP BY u.id
            HAVING total_citas > 0 OR total_historiales > 0
            ORDER BY total_citas DESC
        ");
        $stmt->execute([$user_id, $user_id]);
        $datos = $stmt->fetchAll();
        break;
        
    case 'ingresos':
        // Simulación de ingresos (en un sistema real vendría de una tabla de pagos)
        $stmt = $pdo->prepare("
            SELECT 
                DATE(fecha_hora) as fecha,
                COUNT(*) * 500 as ingresos
            FROM citas 
            WHERE medico_id = ? AND estado = 'completada' AND fecha_hora BETWEEN ? AND ?
            GROUP BY DATE(fecha_hora)
            ORDER BY fecha
        ");
        $stmt->execute([$user_id, $fecha_inicio, $fecha_fin . ' 23:59:59']);
        $datos = $stmt->fetchAll();
        break;
}

// Estadísticas generales
$stmt = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT CASE WHEN c.estado = 'completada' THEN c.paciente_id END) as pacientes_atendidos,
        COUNT(CASE WHEN c.estado = 'completada' THEN 1 END) as citas_completadas,
        COUNT(CASE WHEN c.estado = 'cancelada' THEN 1 END) as citas_canceladas,
        COUNT(h.id) as historiales_creados
    FROM citas c
    LEFT JOIN historiales_medicos h ON h.medico_id = c.medico_id 
        AND h.fecha_consulta BETWEEN ? AND ?
    WHERE c.medico_id = ? AND c.fecha_hora BETWEEN ? AND ?
");
$stmt->execute([$fecha_inicio, $fecha_fin . ' 23:59:59', $user_id, $fecha_inicio, $fecha_fin . ' 23:59:59']);
$estadisticas = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - Registro para citas Médica</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Reportes y Estadísticas</h2>
            </div>
            
            <!-- Filtros -->
            <div class="filtros-container">
                <form method="GET" action="" class="filtros-form">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="tipo">Tipo de Reporte</label>
                            <select name="tipo" id="tipo" onchange="this.form.submit()">
                                <option value="citas" <?php echo $tipo_reporte === 'citas' ? 'selected' : ''; ?>>
                                    Reporte de Citas
                                </option>
                                <option value="pacientes" <?php echo $tipo_reporte === 'pacientes' ? 'selected' : ''; ?>>
                                    Reporte de Pacientes
                                </option>
                                <option value="ingresos" <?php echo $tipo_reporte === 'ingresos' ? 'selected' : ''; ?>>
                                    Reporte de Ingresos
                                </option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="fecha_inicio">Fecha Inicio</label>
                            <input type="date" name="fecha_inicio" id="fecha_inicio" 
                                   value="<?php echo $fecha_inicio; ?>" onchange="this.form.submit()">
                        </div>
                        
                        <div class="form-group">
                            <label for="fecha_fin">Fecha Fin</label>
                            <input type="date" name="fecha_fin" id="fecha_fin" 
                                   value="<?php echo $fecha_fin; ?>" onchange="this.form.submit()">
                        </div>
                    </div>
                </form>
            </div>
            
            <!-- Estadísticas Generales -->
            <div class="stats-overview">
                <div class="stat-box">
                    <div class="stat-icon" style="background-color: #3498db;">👥</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo $estadisticas['pacientes_atendidos']; ?></div>
                        <div class="stat-label">Pacientes Atendidos</div>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-icon" style="background-color: #2ecc71;">✅</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo $estadisticas['citas_completadas']; ?></div>
                        <div class="stat-label">Citas Completadas</div>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-icon" style="background-color: #e74c3c;">❌</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo $estadisticas['citas_canceladas']; ?></div>
                        <div class="stat-label">Citas Canceladas</div>
                    </div>
                </div>
                
                <div class="stat-box">
                    <div class="stat-icon" style="background-color: #9b59b6;">📋</div>
                    <div class="stat-content">
                        <div class="stat-number"><?php echo $estadisticas['historiales_creados']; ?></div>
                        <div class="stat-label">Historiales Creados</div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Gráfico -->
        <?php if ($tipo_reporte === 'citas' && count($datos) > 0): ?>
        <div class="card">
            <div class="card-header">
                <h3>Gráfico de Citas</h3>
            </div>
            <div class="chart-container">
                <canvas id="chartCitas" width="400" height="200"></canvas>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Tabla de Datos -->
        <div class="card">
            <div class="card-header">
                <h3>Detalle del Reporte</h3>
                <button onclick="exportarReporte()" class="btn btn-secondary">Exportar</button>
            </div>
            
            <?php if ($tipo_reporte === 'citas'): ?>
                <div class="table-responsive">
                    <table id="tabla-reporte">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Total Citas</th>
                                <th>Completadas</th>
                                <th>Canceladas</th>
                                <th>% Efectividad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_general = 0;
                            $completadas_general = 0;
                            foreach ($datos as $fila): 
                                $efectividad = $fila['total'] > 0 ? round(($fila['completadas'] / $fila['total']) * 100, 1) : 0;
                                $total_general += $fila['total'];
                                $completadas_general += $fila['completadas'];
                            ?>
                                <tr>
                                    <td><?php echo formatDate($fila['fecha']); ?></td>
                                    <td><?php echo $fila['total']; ?></td>
                                    <td><?php echo $fila['completadas']; ?></td>
                                    <td><?php echo $fila['canceladas']; ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $efectividad; ?>%"></div>
                                            <span><?php echo $efectividad; ?>%</span>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th><?php echo $total_general; ?></th>
                                <th><?php echo $completadas_general; ?></th>
                                <th colspan="2">
                                    Promedio: <?php echo $total_general > 0 ? round(($completadas_general / $total_general) * 100, 1) : 0; ?>%
                                </th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
            <?php elseif ($tipo_reporte === 'pacientes'): ?>
                <div class="table-responsive">
                    <table id="tabla-reporte">
                        <thead>
                            <tr>
                                <th>Paciente</th>
                                <th>Total Citas</th>
                                <th>Historiales</th>
                                <th>Última Cita</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($datos as $paciente): ?>
                                <tr>
                                    <td><?php echo $paciente['nombre']; ?></td>
                                    <td><?php echo $paciente['total_citas']; ?></td>
                                    <td><?php echo $paciente['total_historiales']; ?></td>
                                    <td><?php echo $paciente['ultima_cita'] ? formatDate($paciente['ultima_cita']) : 'N/A'; ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($tipo_reporte === 'ingresos'): ?>
                <div class="table-responsive">
                    <table id="tabla-reporte">
                        <thead>
                            <tr>
                                <th>Fecha</th>
                                <th>Ingresos Estimados</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $total_ingresos = 0;
                            foreach ($datos as $fila): 
                                $total_ingresos += $fila['ingresos'];
                            ?>
                                <tr>
                                    <td><?php echo formatDate($fila['fecha']); ?></td>
                                    <td>$<?php echo number_format($fila['ingresos'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th>Total</th>
                                <th>$<?php echo number_format($total_ingresos, 2); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <style>
        .filtros-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }
        
        .filtros-form .form-row {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr;
            gap: 20px;
        }
        
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        
        .stat-box {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            transition: transform 0.3s ease;
        }
        
        .stat-box:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            color: white;
            margin-right: 20px;
        }
        
        .stat-content {
            flex: 1;
        }
        
        .chart-container {
            padding: 20px;
            position: relative;
            height: 400px;
        }
        
        .progress-bar {
            width: 100%;
            height: 20px;
            background: #e0e0e0;
            border-radius: 10px;
            overflow: hidden;
            position: relative;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3498db, #2ecc71);
            transition: width 0.5s ease;
        }
        
        .progress-bar span {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 12px;
            font-weight: bold;
        }
        
        @media (max-width: 768px) {
            .filtros-form .form-row {
                grid-template-columns: 1fr;
            }
            
            .stats-overview {
                grid-template-columns: 1fr;
            }
        }
        
        @media print {
            .filtros-container,
            .btn {
                display: none;
            }
        }
    </style>
    
    <script src="assets/js/main.js"></script>
    <script>
        // Dibujar gráfico de citas
        <?php if ($tipo_reporte === 'citas' && count($datos) > 0): ?>
        document.addEventListener('DOMContentLoaded', function() {
            const datos = [
                <?php foreach ($datos as $fila): ?>
                {
                    fecha: '<?php echo date('d/m', strtotime($fila['fecha'])); ?>',
                    total: <?php echo $fila['total']; ?>,
                    completadas: <?php echo $fila['completadas']; ?>,
                    canceladas: <?php echo $fila['canceladas']; ?>
                },
                <?php endforeach; ?>
            ];
            
            // Aquí podrías usar Chart.js o cualquier librería de gráficos
            // Por simplicidad, usamos el canvas básico
            const canvas = document.getElementById('chartCitas');
            const ctx = canvas.getContext('2d');
            
            // Configurar dimensiones
            canvas.width = canvas.offsetWidth;
            canvas.height = 300;
            
            // Dibujar gráfico básico
            const chartData = datos.map((d, i) => ({
                etiqueta: d.fecha,
                valor: d.total
            }));
            
            dibujarGrafico('chartCitas', chartData);
        });
        <?php endif; ?>
        
        // Función para exportar reporte
        function exportarReporte() {
            const tabla = document.getElementById('tabla-reporte');
            let csv = '';
            
            // Obtener headers
            const headers = tabla.querySelectorAll('thead th');
            csv += Array.from(headers).map(h => h.textContent).join(',') + '\n';
            
            // Obtener filas
            const filas = tabla.querySelectorAll('tbody tr');
            filas.forEach(fila => {
                const celdas = fila.querySelectorAll('td');
                csv += Array.from(celdas).map(c => c.textContent.trim()).join(',') + '\n';
            });
            
            // Descargar archivo
            const blob = new Blob([csv], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `reporte_${new Date().toISOString().split('T')[0]}.csv`;
            a.click();
        }
    </script>
</body>
</html>