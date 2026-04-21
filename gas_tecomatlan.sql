-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 11-12-2025 a las 21:30:23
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
-- Base de datos: `gas_tecomatlan`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `clientes`
--

CREATE TABLE `clientes` (
  `id` int(11) NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `telefono` varchar(30) DEFAULT NULL,
  `direccion` text DEFAULT NULL,
  `fecha_registro` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `clientes`
--

INSERT INTO `clientes` (`id`, `nombre`, `telefono`, `direccion`, `fecha_registro`) VALUES
(1, 'chela', '(993) 277-4070', 'asdasdas', '2025-12-07 21:08:28'),
(2, 'Dakar Espinosa Garrido', '9932774070', 'C. Revolución 63, Tecomatlán, Puebla.', '2025-12-09 02:24:09'),
(3, 'Maria del Rosario', '9161127645', 'c. benito juarez', '2025-12-09 02:31:32'),
(4, 'Huitlacoche', '9932774072', 'Calle los olvidados', '2025-12-09 03:37:19'),
(5, 'Dakarlo Garrido patron', '646464646464', 'adsdaadas', '2025-12-10 22:08:23'),
(6, 'chela', '9932774075', 'SDaddD', '2025-12-11 03:54:51');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `pedidos`
--

CREATE TABLE `pedidos` (
  `id` int(11) NOT NULL,
  `cliente_id` int(11) NOT NULL,
  `unidad_id` int(11) DEFAULT NULL,
  `cantidad` decimal(10,2) NOT NULL,
  `unidad` enum('Litros','Kg','Pesos') NOT NULL,
  `capacidad_kg` enum('20','30','45') DEFAULT NULL,
  `tipo_servicio` enum('Cilindro','Estacionario') NOT NULL,
  `forma_pago` enum('Efectivo','Transferencia') NOT NULL,
  `estado` enum('Pendiente','En proceso','Entregado','Cancelado') NOT NULL DEFAULT 'Pendiente',
  `direccion_entrega` text DEFAULT NULL,
  `referencia_entrega` text DEFAULT NULL,
  `notas` text DEFAULT NULL,
  `fecha_pedido` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `pedidos`
--

INSERT INTO `pedidos` (`id`, `cliente_id`, `unidad_id`, `cantidad`, `unidad`, `capacidad_kg`, `tipo_servicio`, `forma_pago`, `estado`, `direccion_entrega`, `referencia_entrega`, `notas`, `fecha_pedido`) VALUES
(1, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'Entregado', 'Calle Revolucion 63', 'Enfrente de una casa rosada', '', '2025-12-09 02:26:20'),
(2, 2, NULL, 5.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'En proceso', 'Calle revolucion', 'casa roja', '', '2025-12-09 03:36:18'),
(3, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'En proceso', 'qwes', 'asdas', '', '2025-12-09 03:38:25'),
(4, 5, NULL, 1000.00, 'Litros', NULL, 'Cilindro', 'Efectivo', 'Pendiente', 'afd', 'gsggsges', '', '2025-12-10 22:14:50'),
(5, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', '', 'Pendiente', 'ddsaasd', 'asdasd', '', '2025-12-11 02:31:49'),
(6, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', '', 'Pendiente', 'ddsaasd', 'asdasd', '', '2025-12-11 02:32:21'),
(7, 2, 2, 123.00, 'Litros', NULL, 'Estacionario', '', 'Pendiente', 'dsadas', 'dasdsa', '', '2025-12-11 02:33:15'),
(8, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'Pendiente', 'sddaa', 'aas', '', '2025-12-11 02:44:53'),
(9, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'Pendiente', 'sddaa', 'aas', '', '2025-12-11 02:45:13'),
(10, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'Pendiente', 'sddaa', 'aas', '', '2025-12-11 02:50:05'),
(11, 2, 1, 1.00, 'Kg', '20', 'Cilindro', 'Efectivo', 'Pendiente', 'sddaa', 'aas', '', '2025-12-11 02:52:02'),
(12, 2, NULL, 1.00, 'Kg', '20', 'Cilindro', 'Transferencia', 'Pendiente', 'dasdas', 'dasdas', '', '2025-12-11 03:00:30'),
(13, 3, 1, 1.00, 'Kg', '20', 'Cilindro', 'Transferencia', 'Pendiente', 'dasd', 'aaa', '', '2025-12-11 03:03:47'),
(14, 3, 5, 123.00, 'Litros', NULL, 'Estacionario', 'Transferencia', 'Pendiente', 'dasd', 'fasfa', '', '2025-12-11 20:15:56'),
(15, 3, 6, 123.00, 'Litros', NULL, 'Estacionario', 'Efectivo', 'Pendiente', 'dasd', 'fasfa', '', '2025-12-11 20:26:22');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `unidades_vehiculares`
--

CREATE TABLE `unidades_vehiculares` (
  `id` int(11) NOT NULL,
  `numero_unidad` varchar(30) NOT NULL,
  `tipo_unidad` enum('Cilindrera','Pipa') NOT NULL,
  `tipo_servicio` enum('Cilindro','Estacionario') NOT NULL,
  `ruta` varchar(100) NOT NULL,
  `zona` varchar(100) NOT NULL,
  `activa` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `unidades_vehiculares`
--

INSERT INTO `unidades_vehiculares` (`id`, `numero_unidad`, `tipo_unidad`, `tipo_servicio`, `ruta`, `zona`, `activa`) VALUES
(1, 'C-01', 'Cilindrera', 'Cilindro', 'Ruta Centro', '0', 1),
(2, 'C-02', 'Cilindrera', 'Cilindro', 'Ruta Norte', '0', 1),
(3, 'C-03', 'Cilindrera', 'Cilindro', 'Ruta Sur', 'Zona Tetecla', 1),
(4, 'C-04', 'Cilindrera', 'Cilindro', 'Ruta Oriente', 'Zona San José Buena Vista', 1),
(5, 'P-01', 'Pipa', 'Estacionario', 'Ruta Principal', 'Zona Tecomatlán', 1),
(6, 'P-02', 'Pipa', 'Estacionario', 'Ruta Poniente', 'Zona Tepetitlán', 1),
(7, 'P-03', 'Pipa', 'Estacionario', 'Ruta Norte', 'Zona Tepango', 1),
(9, 'P-04', 'Pipa', 'Estacionario', 'Ruta Mercado', 'Zona Tecomatlán', 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuarios`
--

CREATE TABLE `usuarios` (
  `id` int(11) NOT NULL,
  `usuario` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nombre` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Volcado de datos para la tabla `usuarios`
--

INSERT INTO `usuarios` (`id`, `usuario`, `password`, `nombre`) VALUES
(1, 'admin', 'admin123', 'Administrador');

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `clientes`
--
ALTER TABLE `clientes`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pedidos_clientes` (`cliente_id`),
  ADD KEY `fk_pedidos_unidad` (`unidad_id`);

--
-- Indices de la tabla `unidades_vehiculares`
--
ALTER TABLE `unidades_vehiculares`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `usuario` (`usuario`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `clientes`
--
ALTER TABLE `clientes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT de la tabla `pedidos`
--
ALTER TABLE `pedidos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT de la tabla `unidades_vehiculares`
--
ALTER TABLE `unidades_vehiculares`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT de la tabla `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `pedidos`
--
ALTER TABLE `pedidos`
  ADD CONSTRAINT `fk_pedidos_clientes` FOREIGN KEY (`cliente_id`) REFERENCES `clientes` (`id`),
  ADD CONSTRAINT `fk_pedidos_unidad` FOREIGN KEY (`unidad_id`) REFERENCES `unidades_vehiculares` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

CREATE TABLE precios (
id INT AUTO_INCREMENT PRIMARY KEY,
concepto VARCHAR(50),
precio DECIMAL(10,2)
);

INSERT INTO precios (concepto,precio) VALUES
('litro',11.50),
('cilindro_20',350),
('cilindro_30',450),
('cilindro_45',650);


CREATE TABLE choferes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    telefono VARCHAR(20),
    licencia VARCHAR(50),
    foto VARCHAR(255),
    estatus VARCHAR(20) DEFAULT 'Activo'
);