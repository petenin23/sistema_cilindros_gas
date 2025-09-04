-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 09-09-2025 a las 13:55:29
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `sistema_cilindros_gas`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `beneficiarios`
--

CREATE TABLE `beneficiarios` (
  `id` int(11) NOT NULL,
  `cedula` varchar(20) NOT NULL,
  `nombres` varchar(100) NOT NULL,
  `apellidos` varchar(100) NOT NULL,
  `telefono` varchar(15) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `manzana_id` int(11) DEFAULT NULL,
  `familiares` int(11) DEFAULT 0,
  `fecha_registro` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `beneficiarios`
--

INSERT INTO `beneficiarios` (`id`, `cedula`, `nombres`, `apellidos`, `telefono`, `direccion`, `manzana_id`, `familiares`, `fecha_registro`) VALUES
(1, '05251764', 'Flor María', 'Castellanos', '02512520493', 'Calle 1 entre carreras 1 y 3 1-81 23 de Enero', 1, 1, '2025-09-07 11:58:50'),
(2, '15886790', 'María Eugenia', 'Torrealba Castellanos', '02512520493', 'Calle 1 entre carreras 1 y 3 1-81 23 de Enero', 1, 3, '2025-09-07 12:02:30'),
(3, '05253360', 'Herminia', 'Castellanos', '04261890378', 'Calle 1 entre carreras 1 y 3 1-81 23 de Enero', 1, 6, '2025-09-07 12:11:01'),
(4, '05252177', 'Candida Rosa', 'Linarez de Rodríguez', '04126542280', '23 de Enero', 1, 0, '2025-09-07 14:50:00'),
(5, '01431846', 'María del Rosario', 'Graterol de Arroyo', '02512520717', '23 de Enero', 1, 0, '2025-09-07 20:53:59'),
(6, '11975967', 'Belkys Romy', 'Rosales', '04161533407', '23 de Enero', 1, 0, '2025-09-07 20:55:44'),
(7, '07439563', 'Mariela Rosa', 'Paredes Rodriguez', '04261552028', '23 de Enero', 1, 0, '2025-09-07 20:57:14'),
(8, '14590791', 'Edilmar Josely', 'Vargas Perez', '02512519751', '23 de Enero', 1, 0, '2025-09-07 20:59:06'),
(9, '07407844', 'Irama del Carmen', 'Paredes Rodriguez', '04261552028', '23 de Enero', 1, 0, '2025-09-07 21:00:20');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `configuracion_sistema`
--

CREATE TABLE `configuracion_sistema` (
  `id` int(11) NOT NULL,
  `nombre_institucion` varchar(255) DEFAULT 'Sistema de Control de Cilindros de Gas',
  `telefono_institucion` varchar(50) DEFAULT '',
  `email_institucion` varchar(100) DEFAULT '',
  `direccion_institucion` text DEFAULT NULL,
  `logo_url` varchar(500) DEFAULT '',
  `tiempo_sesion_minutos` int(11) DEFAULT 30,
  `intentos_login_max` int(11) DEFAULT 3,
  `notificaciones_activas` tinyint(1) DEFAULT 1,
  `fecha_actualizacion` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `actualizado_por` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `configuracion_sistema`
--

INSERT INTO `configuracion_sistema` (`id`, `nombre_institucion`, `telefono_institucion`, `email_institucion`, `direccion_institucion`, `logo_url`, `tiempo_sesion_minutos`, `intentos_login_max`, `notificaciones_activas`, `fecha_actualizacion`, `actualizado_por`) VALUES
(1, 'Sistema de Control de Cilindros de Gas', '', '', NULL, '', 30, 3, 1, '2025-09-06 10:12:18', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `entregas`
--

CREATE TABLE `entregas` (
  `id` int(11) NOT NULL,
  `beneficiario_id` int(11) NOT NULL,
  `tipo_cilindro_id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `fecha_entrega` date NOT NULL,
  `cantidad` int(11) DEFAULT 1,
  `observaciones` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `logs_acciones`
--

CREATE TABLE `logs_acciones` (
  `id` int(11) NOT NULL,
  `usuario_id` int(11) NOT NULL,
  `accion` varchar(100) NOT NULL,
  `detalle` text DEFAULT NULL,
  `fecha` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `logs_acciones`
--

INSERT INTO `logs_acciones` (`id`, `usuario_id`, `accion`, `detalle`, `fecha`) VALUES
(1, 2, 'ACTUALIZAR_BENEFICIARIO', 'ID: 1, Cédula: 05251764, Nombre: Flor María Castellanos', '2025-09-07 12:11:21');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `manzanas`
--

CREATE TABLE `manzanas` (
  `id` int(11) NOT NULL,
  `numero` int(11) NOT NULL,
  `descripcion` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `manzanas`
--

INSERT INTO `manzanas` (`id`, `numero`, `descripcion`) VALUES
(1, 1, 'Manzana 1'),
(2, 2, 'Manzana 2'),
(3, 3, 'Manzana 3'),
(4, 4, 'Manzana 4'),
(5, 5, 'Manzana 5'),
(6, 6, 'Manzana 6'),
(7, 7, 'Manzana 7'),
(8, 8, 'Manzana 8'),
(9, 9, 'Manzana 9'),
(10, 10, 'Manzana 10'),
(11, 11, 'Manzana 11'),
(12, 12, 'Manzana 12');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipos_cilindro`
--

CREATE TABLE `tipos_cilindro` (
  `id` int(11) NOT NULL,
  `capacidad` int(11) NOT NULL,
  `descripcion` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tipos_cilindro`
--

INSERT INTO `tipos_cilindro` (`id`, `capacidad`, `descripcion`) VALUES
(1, 10, 'Cilindro de 10 Kg'),
(2, 18, 'Cilindro de 18 Kg'),
(3, 27, 'Cilindro de 27 Kg'),
(4, 43, 'Cilindro de 43 Kg');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `rol` enum('admin','usuario') DEFAULT 'usuario',
  `fecha_creacion` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `username`, `password`, `nombre`, `email`, `rol`, `fecha_creacion`) VALUES
(1, 'admin', '$2y$10$wqdr1oTj7axK2nltj3VX6ui7nx46938YZBCKfINkOdts4EKBCtDzK', 'Administrador', 'admin@sistema.com', 'admin', '2025-09-04 18:46:38'),
(2, 'alopez', '$2y$10$e/8y8zuuvJFl05VHktMuKuPqquw2voE6pJOhXSgktqzTBjuYDVs8a', 'alex lopez', 'alopez@gmail.com', 'admin', '2025-09-05 13:06:32'),
(3, 'marie23', '$2y$10$qiM5ooJwt6IhhpiGKWgIGuzUwiKnHDBS2.yIIcM5KnMri.ZhoXHRS', 'Maria E Torrealba', 'mariae23@gmail.com', 'admin', '2025-09-07 15:42:00');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `beneficiarios`
--
ALTER TABLE `beneficiarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cedula` (`cedula`),
  ADD KEY `manzana_id` (`manzana_id`);

--
-- Indices de la tabla `configuracion_sistema`
--
ALTER TABLE `configuracion_sistema`
  ADD PRIMARY KEY (`id`),
  ADD KEY `actualizado_por` (`actualizado_por`);

--
-- Indices de la tabla `entregas`
--
ALTER TABLE `entregas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `beneficiario_id` (`beneficiario_id`),
  ADD KEY `tipo_cilindro_id` (`tipo_cilindro_id`),
  ADD KEY `usuario_id` (`usuario_id`);

--
-- Indices de la tabla `logs_acciones`
--
ALTER TABLE `logs_acciones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_fecha` (`fecha`),
  ADD KEY `idx_usuario_id` (`usuario_id`),
  ADD KEY `idx_accion` (`accion`);

--
-- Indices de la tabla `manzanas`
--
ALTER TABLE `manzanas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `numero` (`numero`);

--
-- Indices de la tabla `tipos_cilindro`
--
ALTER TABLE `tipos_cilindro`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `capacidad` (`capacidad`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `beneficiarios`
--
ALTER TABLE `beneficiarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `configuracion_sistema`
--
ALTER TABLE `configuracion_sistema`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `entregas`
--
ALTER TABLE `entregas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `logs_acciones`
--
ALTER TABLE `logs_acciones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `manzanas`
--
ALTER TABLE `manzanas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT de la tabla `tipos_cilindro`
--
ALTER TABLE `tipos_cilindro`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `beneficiarios`
--
ALTER TABLE `beneficiarios`
  ADD CONSTRAINT `beneficiarios_ibfk_1` FOREIGN KEY (`manzana_id`) REFERENCES `manzanas` (`id`);

--
-- Filtros para la tabla `configuracion_sistema`
--
ALTER TABLE `configuracion_sistema`
  ADD CONSTRAINT `configuracion_sistema_ibfk_1` FOREIGN KEY (`actualizado_por`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `entregas`
--
ALTER TABLE `entregas`
  ADD CONSTRAINT `entregas_ibfk_1` FOREIGN KEY (`beneficiario_id`) REFERENCES `beneficiarios` (`id`),
  ADD CONSTRAINT `entregas_ibfk_2` FOREIGN KEY (`tipo_cilindro_id`) REFERENCES `tipos_cilindro` (`id`),
  ADD CONSTRAINT `entregas_ibfk_3` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);

--
-- Filtros para la tabla `logs_acciones`
--
ALTER TABLE `logs_acciones`
  ADD CONSTRAINT `logs_acciones_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
