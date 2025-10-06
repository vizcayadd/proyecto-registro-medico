-- Crear base de datos
CREATE DATABASE IF NOT EXISTS gestion_medica;
USE gestion_medica;

-- Tabla de usuarios (tanto médicos como pacientes)
CREATE TABLE usuarios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    direccion TEXT,
    fecha_nacimiento DATE,
    tipo_usuario ENUM('paciente', 'medico', 'admin') DEFAULT 'paciente',
    especialidad VARCHAR(100) DEFAULT NULL,
    cedula_profesional VARCHAR(50) DEFAULT NULL,
    activo BOOLEAN DEFAULT TRUE,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de citas
CREATE TABLE citas (
    id INT PRIMARY KEY AUTO_INCREMENT,
    paciente_id INT NOT NULL,
    medico_id INT NOT NULL,
    fecha_hora DATETIME NOT NULL,
    duracion INT DEFAULT 30,
    motivo TEXT,
    estado ENUM('pendiente', 'confirmada', 'cancelada', 'completada') DEFAULT 'pendiente',
    notas TEXT,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (medico_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_fecha (fecha_hora),
    INDEX idx_paciente (paciente_id),
    INDEX idx_medico (medico_id)
);

-- Tabla de historiales médicos
CREATE TABLE historiales_medicos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    paciente_id INT NOT NULL,
    medico_id INT NOT NULL,
    fecha_consulta DATETIME NOT NULL,
    sintomas TEXT,
    diagnostico TEXT,
    tratamiento TEXT,
    prescripciones TEXT,
    observaciones TEXT,
    presion_arterial VARCHAR(20),
    temperatura DECIMAL(3,1),
    peso DECIMAL(5,2),
    altura DECIMAL(3,2),
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (paciente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (medico_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_paciente_hist (paciente_id)
);

-- Tabla de recordatorios
CREATE TABLE recordatorios (
    id INT PRIMARY KEY AUTO_INCREMENT,
    cita_id INT NOT NULL,
    fecha_envio DATETIME NOT NULL,
    enviado BOOLEAN DEFAULT FALSE,
    tipo ENUM('email', 'sms') DEFAULT 'email',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cita_id) REFERENCES citas(id) ON DELETE CASCADE
);

-- Tabla de horarios disponibles de médicos
CREATE TABLE horarios_medicos (
    id INT PRIMARY KEY AUTO_INCREMENT,
    medico_id INT NOT NULL,
    dia_semana ENUM('lunes','martes','miercoles','jueves','viernes','sabado','domingo'),
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    activo BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (medico_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    INDEX idx_medico_horario (medico_id)
);

-- Insertar datos de ejemplo
INSERT INTO usuarios (nombre, apellido, email, password, telefono, tipo_usuario, especialidad, cedula_profesional) VALUES
('Dr. Juan', 'Pérez', 'dr.perez@clinica.com', '$2y$10$YcZpXL3kqG8H5KVcZpXL3e.o3hPkU6JvQZL3kqG8H5K', '555-0001', 'medico', 'Medicina General', 'MED12345'),
('Dra. María', 'García', 'dra.garcia@clinica.com', '$2y$10$YcZpXL3kqG8H5KVcZpXL3e.o3hPkU6JvQZL3kqG8H5K', '555-0002', 'medico', 'Pediatría', 'MED67890'),
('Admin', 'Sistema', 'admin@clinica.com', '$2y$10$YcZpXL3kqG8H5KVcZpXL3e.o3hPkU6JvQZL3kqG8H5K', '555-0000', 'admin', NULL, NULL);

-- Contraseña por defecto para todos: password123


---Admin123