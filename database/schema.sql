-- =====================================================================
-- Sistema de Seguimiento Académico para Tutores
-- Esquema de base de datos (MySQL 8+)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS seguimiento_tutorias
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE seguimiento_tutorias;

-- ---------------------------------------------------------------------
-- Usuarios y roles (Administrador, Tutor, Coordinador)
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  correo VARCHAR(150) NOT NULL UNIQUE,
  contrasena VARCHAR(255) NOT NULL,
  rol ENUM('administrador','tutor','coordinador') NOT NULL DEFAULT 'tutor',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Catálogos académicos
-- ---------------------------------------------------------------------
CREATE TABLE carreras (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE periodos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,        -- ej. "2026-1"
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE grupos (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,        -- ej. "IS-5A"
  carrera_id INT NOT NULL,
  periodo_id INT NOT NULL,
  FOREIGN KEY (carrera_id) REFERENCES carreras(id) ON DELETE CASCADE,
  FOREIGN KEY (periodo_id) REFERENCES periodos(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE materias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  carrera_id INT NOT NULL,
  semestre INT NOT NULL,
  FOREIGN KEY (carrera_id) REFERENCES carreras(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Estudiantes
-- ---------------------------------------------------------------------
CREATE TABLE estudiantes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  matricula VARCHAR(30) NOT NULL UNIQUE,
  carrera_id INT NOT NULL,
  semestre INT NOT NULL,
  grupo_id INT NOT NULL,
  correo VARCHAR(150),
  telefono VARCHAR(20),
  tutor_id INT NOT NULL,              -- tutor asignado (usuarios.id, rol=tutor)
  indice_riesgo ENUM('verde','amarillo','rojo') NOT NULL DEFAULT 'verde',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (carrera_id) REFERENCES carreras(id),
  FOREIGN KEY (grupo_id) REFERENCES grupos(id),
  FOREIGN KEY (tutor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Seguimiento académico: calificaciones y asistencia
-- ---------------------------------------------------------------------
CREATE TABLE calificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  materia_id INT NOT NULL,
  periodo_id INT NOT NULL,
  calificacion DECIMAL(4,1) NOT NULL, -- 0.0 a 10.0
  fecha DATE NOT NULL DEFAULT (CURRENT_DATE),
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id),
  FOREIGN KEY (periodo_id) REFERENCES periodos(id)
) ENGINE=InnoDB;

CREATE TABLE asistencias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  materia_id INT NOT NULL,
  fecha DATE NOT NULL,
  asistio TINYINT(1) NOT NULL DEFAULT 1,
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
  FOREIGN KEY (materia_id) REFERENCES materias(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Tutorías: historial de reuniones, acuerdos y compromisos
-- ---------------------------------------------------------------------
CREATE TABLE tutorias (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  tutor_id INT NOT NULL,
  fecha DATETIME NOT NULL,
  motivo VARCHAR(255) NOT NULL,
  observaciones TEXT,
  acuerdos TEXT,
  compromisos TEXT,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
  FOREIGN KEY (tutor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Seguimiento de actividades: asesorías, tareas, reuniones programadas
-- ---------------------------------------------------------------------
CREATE TABLE actividades (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  tutor_id INT NOT NULL,
  tipo ENUM('asesoria','tarea','reunion') NOT NULL,
  descripcion VARCHAR(255) NOT NULL,
  fecha_limite DATE NOT NULL,
  estado ENUM('pendiente','completada','vencida') NOT NULL DEFAULT 'pendiente',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE,
  FOREIGN KEY (tutor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Alertas automáticas
-- ---------------------------------------------------------------------
CREATE TABLE alertas (
  id INT AUTO_INCREMENT PRIMARY KEY,
  estudiante_id INT NOT NULL,
  tipo ENUM('asistencia','calificacion','reprobacion','inactividad') NOT NULL,
  mensaje VARCHAR(255) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  atendida TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (estudiante_id) REFERENCES estudiantes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Notificaciones internas para usuarios (tutores/coordinadores)
-- ---------------------------------------------------------------------
CREATE TABLE notificaciones (
  id INT AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  mensaje VARCHAR(255) NOT NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  leida TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Datos semilla (usuario administrador y catálogos básicos de ejemplo)
-- Contraseña de "admin123" ya hasheada con password_hash() (bcrypt)
-- ---------------------------------------------------------------------
-- Contraseña para los 3 usuarios de ejemplo: admin123
INSERT INTO usuarios (nombre, correo, contrasena, rol) VALUES
('Administrador General', 'admin@tutorias.edu', '$2b$10$6LrRb0x1P5lIUxlbcBr4TO/icgueiAW2Jll.NqZenhsHHztrrgnx2', 'administrador'),
('Coordinación Académica', 'coordinacion@tutorias.edu', '$2b$10$6LrRb0x1P5lIUxlbcBr4TO/icgueiAW2Jll.NqZenhsHHztrrgnx2', 'coordinador'),
('Juan Pérez (Tutor)', 'tutor@tutorias.edu', '$2b$10$6LrRb0x1P5lIUxlbcBr4TO/icgueiAW2Jll.NqZenhsHHztrrgnx2', 'tutor');

INSERT INTO carreras (nombre) VALUES ('Ingeniería en Sistemas'), ('Administración de Empresas');

INSERT INTO periodos (nombre, fecha_inicio, fecha_fin) VALUES ('2026-1', '2026-02-01', '2026-06-30');

INSERT INTO grupos (nombre, carrera_id, periodo_id) VALUES ('IS-5A', 1, 1), ('AE-3B', 2, 1);

INSERT INTO materias (nombre, carrera_id, semestre) VALUES
('Programación Web', 1, 5),
('Base de Datos', 1, 5),
('Redes', 1, 5),
('Contabilidad II', 2, 3),
('Mercadotecnia', 2, 3);
