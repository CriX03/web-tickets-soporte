CREATE DATABASE IF NOT EXISTS tickets_soporte;
USE tickets_soporte;

-- Tabla de usuarios
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_usuario VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL
);

-- Tabla de tickets
CREATE TABLE IF NOT EXISTS tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo_usuario VARCHAR(20) NOT NULL,
    nombre_usuario VARCHAR(100) NOT NULL,
    categoria ENUM('Hardware','Software','Red','Otro') NOT NULL,
    descripcion TEXT NOT NULL,
    prioridad ENUM('Alta','Media','Baja') NOT NULL,
    tecnico_asignado VARCHAR(100) NOT NULL,
    estado ENUM('ABIERTO','EN CURSO','CERRADO') DEFAULT 'ABIERTO',
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Datos de prueba para usuarios
INSERT INTO usuarios (codigo_usuario, nombre) VALUES
('USR001', 'Juan Pérez'),
('USR002', 'María García'),
('USR003', 'Carlos López'),
('USR004', 'Ana Martínez'),
('USR005', 'Luis Rodríguez');
