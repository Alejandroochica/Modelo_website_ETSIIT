-- Crear la base de datos (si quieres hacerlo en consola)
-- CREATE DATABASE reservas_aulas;
-- USE reservas_aulas;
-- Borrar tablas en el caso de que existan
DROP TABLE IF EXISTS comentarios;
DROP TABLE IF EXISTS reservas;
DROP TABLE IF EXISTS fotos_salas;
DROP TABLE IF EXISTS salas;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS log_sistema;
DROP TABLE IF EXISTS config;



-- 1º Creación de tablas
CREATE TABLE usuarios (
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    dni CHAR(9) PRIMARY KEY UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    clave VARCHAR(255) NOT NULL,
    rol ENUM('cliente', 'usuario', 'admin') DEFAULT 'cliente',
    foto TEXT
);

CREATE TABLE salas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    ubicacion VARCHAR(100),
    puestos INT,
    descripcion TEXT,
    reservable BOOLEAN
);

CREATE TABLE fotos_salas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    id_sala INT NOT NULL,
    foto TEXT,
    FOREIGN KEY (id_sala) REFERENCES salas(id) ON DELETE CASCADE
);

CREATE TABLE reservas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dni char(9) NOT NULL,
    id_sala INT NOT NULL,
    motivo TEXT,
    fecha DATE,
    hora_ini TIME,
    hora_fin TIME,
    FOREIGN KEY (dni) REFERENCES usuarios(dni) ON DELETE CASCADE,
    FOREIGN KEY (id_sala) REFERENCES salas(id) ON DELETE CASCADE
);

CREATE TABLE comentarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    dni char(9) NOT NULL,
    id_sala INT NOT NULL,
    texto TEXT,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (dni) REFERENCES usuarios(dni) ON DELETE CASCADE,
    FOREIGN KEY (id_sala) REFERENCES salas(id) ON DELETE CASCADE
);

CREATE TABLE log_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fecha DATETIME DEFAULT CURRENT_TIMESTAMP,
    descripcion TEXT
);

CREATE TABLE config (
    clave VARCHAR(50) PRIMARY KEY,
    valor TEXT
);

-- 2º Inserción de datos a las tablas

INSERT INTO config (clave, valor) VALUES
('nombreCentro', 'Facultad de Ingeniería'),
('descripcionCentro', 'Centro docente de la UGR para Ingeniería Informática.'),
('logoCentro', 'img/logougr2.png'),
('horaInicio', '08:00'),
('horaFin', '15:30');

INSERT INTO usuarios (nombre, apellidos, dni, email, clave, rol, foto) VALUES
('Admin', 'Principal', '12345678Z', 'admin@void.ugr.es', SHA2('admin', 256), 'admin', NULL),
('Javier', 'Baena', '23456789X', 'javier@void.ugr.es', SHA2('javier', 256), 'admin', 'usuarios/img_usuarios/javi_baena.jpg'),
('Pedro', 'López', '34567890Y', 'pedro@void.ugr.es', SHA2('pedro', 256), 'usuario', NULL),
('Anita', 'Ruiz', '45678901H', 'anita@void.ugr.es', SHA2('anita', 256), 'usuario', NULL),
('María', 'Torres', '56789012K', 'maria@void.ugr.es', SHA2('maria', 256), 'cliente', NULL);

INSERT INTO salas (nombre, ubicacion, puestos, descripcion, reservable) VALUES
('Aula 0.1', 'Planta Baja', 60, 'Aula equipada con proyector.', true),
('Aula 0.2', 'Planta Baja', 70, 'Aula con buena ventilación.', true),
('Aula 0.3', 'Planta Baja', 80, 'Gran capacidad y luz natural.', true),
('Lab electrónica', '1ª Planta', 18, 'Laboratorio de circuitos y prácticas.', true),
('Polivalente', '1ª Planta', 30, 'Uso flexible para seminarios.', true),
('Salón de actos', 'Planta Principal', 150, 'Sala no reservable para eventos.', false),
('Salón de grados', '2ª Planta', 80, 'Actos académicos y defensa TFG.', false),
('Lab 2.1', '2ª Planta', 38, 'Laboratorio de software.', true);

-- Añadir fotos de las salas
INSERT INTO fotos_salas (id_sala, foto) VALUES 
(1, 'img/salas/aula01.jpg'),
(4, 'img/salas/lab.jpg'),
(5, 'img/salas/polivalente.jpg'),
(5, 'img/salas/polivalente2.jpeg'),
(6, 'img/salas/actos1.jpg'),
(6, 'img/salas/actos2.jpg'),
(6, 'img/salas/salon_actos3.jpeg'),
(7, 'img/salas/grados1.jpg'),
(7, 'img/salas/grados2.jpeg'),
(7, 'img/salas/grados3.jpeg'),
(8, 'img/salas/lab2.jpg'),
(8, 'img/salas/laboratorio2.jpeg'),
(8, 'img/salas/laboratorio3.jpeg');

INSERT INTO reservas (dni, id_sala, motivo, fecha, hora_ini, hora_fin) VALUES
('23456789X', 1, 'Clase de repaso', '2025-01-10', '10:00', '12:00'),
('34567890Y', 1, 'Estudio en grupo', '2025-01-10', '12:30', '14:30'),
('45678901H', 2, 'Presentación proyecto', '2025-02-15', '11:00', '13:00'),
('45678901H', 3, 'Ensayo exposición', '2025-03-01', '09:00', '11:00'),
('23456789X', 4, 'Prácticas de electrónica', '2025-03-05', '16:00', '18:00'),
('34567890Y', 5, 'Seminario externo', '2025-04-10', '10:00', '12:00'),
('23456789X', 6, 'Reserva especial', '2025-04-15', '13:00', '15:00'),
('34567890Y', 6, 'Reserva especial', '2025-04-16', '15:00', '17:00'),
('34567890Y', 7, 'Charla técnica', '2025-05-02', '11:00', '12:30'),
('45678901H', 8, 'Sesión de prácticas', '2025-06-01', '08:30', '10:30'),
('23456789X', 8, 'Examen parcial', '2025-06-01', '10:30', '12:00'),
('45678901H', 5, 'Simulación reserva', '2025-06-15', '09:00', '10:00'),
('34567890Y', 5, 'Reunión de equipo', '2025-06-15', '10:00', '11:00'),
('23456789X', 3, 'Charla', '2025-07-10', '12:00', '13:00'),
('45678901H', 1, 'Consulta docente', '2025-07-15', '13:30', '15:00');

INSERT INTO comentarios (dni, id_sala, texto) VALUES
('23456789X', 1, 'Buena iluminación y proyector en perfecto estado. Muy útil para repasar clases.'),
('45678901H', 2, 'Aula espaciosa y bien ventilada, aunque faltan enchufes cerca de algunas mesas.'),
('34567890Y', 3, 'La luz natural ayuda a concentrarse, pero faltaría aire acondicionado.'),
('23456789X', 4, 'Laboratorio muy bien equipado. Ideal para las prácticas de electrónica.'),
('45678901H', 5, 'Espacio versátil y cómodo. Lo usamos para reuniones sin problema.'),
('34567890Y', 6, 'Buena acústica para eventos, aunque el proyector necesita mantenimiento.'),
('45678901H', 7, 'Ambiente formal y elegante, perfecto para presentaciones importantes.'),
('23456789X', 8, 'Laboratorio moderno con buen equipamiento para desarrollo de software.');
