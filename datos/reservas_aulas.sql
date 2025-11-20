-- phpMyAdmin SQL Dump
-- version 5.1.1deb5ubuntu1
-- https://www.phpmyadmin.net/
--
-- Servidor: localhost:3306
-- Tiempo de generación: 23-05-2025 a las 17:10:04
-- Versión del servidor: 10.6.22-MariaDB-0ubuntu0.22.04.1
-- Versión de PHP: 8.1.2-1ubuntu2.21

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `reservas_aulas`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `comentarios`
--

CREATE TABLE `comentarios` (
  `id` int(11) NOT NULL,
  `dni` char(9) NOT NULL,
  `id_sala` int(11) NOT NULL,
  `texto` text DEFAULT NULL,
  `fecha` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `config`
--

CREATE TABLE `config` (
  `clave` varchar(50) NOT NULL,
  `valor` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `config`
--

INSERT INTO `config` (`clave`, `valor`) VALUES
('descripcionCentro', 'Centro docente de la UGR para Ingeniería Informática.'),
('horaFin', '21:00'),
('horaInicio', '08:00'),
('logoCentro', 'img/logo.png'),
('nombreCentro', 'Facultad de Ingeniería');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `fotos_salas`
--

CREATE TABLE `fotos_salas` (
  `id` int(11) NOT NULL,
  `id_sala` int(11) NOT NULL,
  `foto` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `log_sistema`
--

CREATE TABLE `log_sistema` (
  `id` int(11) NOT NULL,
  `fecha` datetime DEFAULT current_timestamp(),
  `descripcion` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `reservas`
--

CREATE TABLE `reservas` (
  `id` int(11) NOT NULL,
  `dni` char(9) NOT NULL,
  `id_sala` int(11) NOT NULL,
  `motivo` text DEFAULT NULL,
  `fecha` date DEFAULT NULL,
  `hora_ini` time DEFAULT NULL,
  `hora_fin` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `reservas`
--

INSERT INTO `reservas` (`id`, `dni`, `id_sala`, `motivo`, `fecha`, `hora_ini`, `hora_fin`) VALUES
(1, '23456789X', 1, 'Clase de repaso', '2025-01-10', '10:00:00', '12:00:00'),
(2, '34567890Y', 1, 'Estudio en grupo', '2025-01-10', '12:30:00', '14:30:00'),
(3, '45678901H', 2, 'Presentación proyecto', '2025-02-15', '11:00:00', '13:00:00'),
(4, '45678901H', 3, 'Ensayo exposición', '2025-03-01', '09:00:00', '11:00:00'),
(5, '23456789X', 4, 'Prácticas de electrónica', '2025-03-05', '16:00:00', '18:00:00'),
(6, '34567890Y', 5, 'Seminario externo', '2025-04-10', '10:00:00', '12:00:00'),
(7, '23456789X', 6, 'Reserva especial', '2025-04-15', '13:00:00', '15:00:00'),
(8, '34567890Y', 6, 'Reserva especial', '2025-04-16', '15:00:00', '17:00:00'),
(9, '34567890Y', 7, 'Charla técnica', '2025-05-02', '11:00:00', '12:30:00'),
(10, '45678901H', 8, 'Sesión de prácticas', '2025-06-01', '08:30:00', '10:30:00'),
(11, '23456789X', 8, 'Examen parcial', '2025-06-01', '10:30:00', '12:00:00'),
(12, '45678901H', 5, 'Simulación reserva', '2025-06-15', '09:00:00', '10:00:00'),
(13, '34567890Y', 5, 'Reunión de equipo', '2025-06-15', '10:00:00', '11:00:00'),
(14, '23456789X', 3, 'Charla', '2025-07-10', '12:00:00', '13:00:00'),
(15, '45678901H', 1, 'Consulta docente', '2025-07-15', '13:30:00', '15:00:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `salas`
--

CREATE TABLE `salas` (
  `id` int(11) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `ubicacion` varchar(100) DEFAULT NULL,
  `puestos` int(11) DEFAULT NULL,
  `descripcion` text DEFAULT NULL,
  `reservable` tinyint(1) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `salas`
--

INSERT INTO `salas` (`id`, `nombre`, `ubicacion`, `puestos`, `descripcion`, `reservable`) VALUES
(1, 'Aula 0.1', 'Planta Baja', 60, 'Aula equipada con proyector.', 1),
(2, 'Aula 0.2', 'Planta Baja', 70, 'Aula con buena ventilación.', 1),
(3, 'Aula 0.3', 'Planta Baja', 80, 'Gran capacidad y luz natural.', 1),
(4, 'Lab electrónica', '1ª Planta', 18, 'Laboratorio de circuitos y prácticas.', 1),
(5, 'Polivalente', '1ª Planta', 30, 'Uso flexible para seminarios.', 1),
(6, 'Salón de actos', 'Planta Principal', 150, 'Sala no reservable para eventos.', 0),
(7, 'Salón de grados', '2ª Planta', 80, 'Actos académicos y defensa TFG.', 0),
(8, 'Lab 2.1', '2ª Planta', 38, 'Laboratorio de software.', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `nombre` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `dni` char(9) NOT NULL,
  `email` varchar(100) NOT NULL,
  `clave` varchar(255) NOT NULL,
  `rol` enum('cliente','usuario','admin') DEFAULT 'cliente',
  `foto` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`nombre`, `apellidos`, `dni`, `email`, `clave`, `rol`, `foto`) VALUES
('Admin', 'Principal', '12345678Z', 'admin@void.ugr.es', '8c6976e5b5410415bde908bd4dee15dfb167a9c873fc4bb8a81f6f2ab448a918', 'admin', NULL),
('Javier', 'Gómez', '23456789X', 'javier@void.ugr.es', '384dac3368de6f658d7bc66e8fd4c8206b91c17a9084498948c7dd6e44d4a055', 'admin', NULL),
('Pedro', 'López', '34567890Y', 'pedro@void.ugr.es', 'ee5cd7d5d96c8874117891b2c92a036f96918e66c102bc698ae77542c186f981', 'usuario', NULL),
('Anita', 'Ruiz', '45678901H', 'anita@void.ugr.es', '000e02e40e441be798211aaf86d037bacd3dedbc8a6318ca5f9a5c72ad52ffbe', 'usuario', NULL),
('María', 'Torres', '56789012K', 'maria@void.ugr.es', '94aec9fbed989ece189a7e172c9cf41669050495152bc4c1dbf2a38d7fd85627', 'cliente', NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `comentarios`
--
ALTER TABLE `comentarios`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dni` (`dni`),
  ADD KEY `id_sala` (`id_sala`);

--
-- Indices de la tabla `config`
--
ALTER TABLE `config`
  ADD PRIMARY KEY (`clave`);

--
-- Indices de la tabla `fotos_salas`
--
ALTER TABLE `fotos_salas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_sala` (`id_sala`);

--
-- Indices de la tabla `log_sistema`
--
ALTER TABLE `log_sistema`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `dni` (`dni`),
  ADD KEY `id_sala` (`id_sala`);

--
-- Indices de la tabla `salas`
--
ALTER TABLE `salas`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`dni`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `comentarios`
--
ALTER TABLE `comentarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `fotos_salas`
--
ALTER TABLE `fotos_salas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `log_sistema`
--
ALTER TABLE `log_sistema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `reservas`
--
ALTER TABLE `reservas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `salas`
--
ALTER TABLE `salas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `comentarios`
--
ALTER TABLE `comentarios`
  ADD CONSTRAINT `comentarios_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE,
  ADD CONSTRAINT `comentarios_ibfk_2` FOREIGN KEY (`id_sala`) REFERENCES `salas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `fotos_salas`
--
ALTER TABLE `fotos_salas`
  ADD CONSTRAINT `fotos_salas_ibfk_1` FOREIGN KEY (`id_sala`) REFERENCES `salas` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `reservas`
--
ALTER TABLE `reservas`
  ADD CONSTRAINT `reservas_ibfk_1` FOREIGN KEY (`dni`) REFERENCES `usuarios` (`dni`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservas_ibfk_2` FOREIGN KEY (`id_sala`) REFERENCES `salas` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
