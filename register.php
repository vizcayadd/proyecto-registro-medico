<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = sanitize($_POST['nombre']);
    $apellido = sanitize($_POST['apellido']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $telefono = sanitize($_POST['telefono']);
    $fecha_nacimiento = sanitize($_POST['fecha_nacimiento']);
    $direccion = sanitize($_POST['direccion']);
    
    // Validaciones
    if ($password !== $confirm_password) {
        $error = 'Las contraseñas no coinciden';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres';
    } else {
        // Verificar si el email ya existe
        $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->rowCount() > 0) {
            $error = 'El email ya está registrado';
        } else {
            // Registrar usuario
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO usuarios (nombre, apellido, email, password, telefono, fecha_nacimiento, direccion, tipo_usuario) 
                VALUES (?, ?, ?, ?, ?, ?, ?, 'paciente')
            ");
            
            try {
                $stmt->execute([$nombre, $apellido, $email, $hashed_password, $telefono, $fecha_nacimiento, $direccion]);
                $success = 'Registro exitoso. Ahora puede iniciar sesión.';
                
                // Limpiar campos
                $_POST = array();
            } catch (PDOException $e) {
                $error = 'Error al registrar usuario';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Registro para citas Médica</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-page">
    <div class="login-container" style="max-width: 500px;">
        <div class="login-box">
            <div class="login-header">
                <h1>Crear Cuenta</h1>
                <p>INgrese sus datos para registrarse</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" action="" class="login-form">
                <div class="form-row">
                    <div class="form-group">
                        <label for="nombre">Nombre</label>
                        <input type="text" id="nombre" name="nombre" required 
                               value="<?php echo $_POST['nombre'] ?? ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="apellido">Apellidos</label>
                        <input type="text" id="apellidos" name="apellidos" required 
                               value="<?php echo $_POST['apellidos'] ?? ''; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="email">Correo electronico Email</label>
                    <input type="email" id="email" name="email" required 
                           value="<?php echo $_POST['email'] ?? ''; ?>">
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="password">Contraseña</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="confirm_password">Confirmar Contraseña</label>
                        <input type="password" id="confirm_password" name="confirm_password" required>
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="telefono">Teléfono o cdelular</label>
                    <input type="tel" id="telefono" name="telefono" 
                           value="<?php echo $_POST['telefono'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="fecha_nacimiento">Fecha de Nacimiento</label>
                    <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" 
                           max="<?php echo date('Y-m-d', strtotime('-18 years')); ?>"
                           value="<?php echo $_POST['fecha_nacimiento'] ?? ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="direccion">Dirección</label>
                    <textarea id="direccion" name="direccion" rows="2"><?php echo $_POST['direccion'] ?? ''; ?></textarea>
                </div>
                
                <button type="submit" class="btn btn-primary btn-block">
                    Registrarse
                </button>
            </form>
            
            <div class="login-footer">
                <p>¿Ya tiene cuenta? <a href="login.php">Iniciar Sesión</a></p>
            </div>
        </div>
    </div>
    
    <style>
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }
        
        @media (max-width: 480px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</body>
</html>