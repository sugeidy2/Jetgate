-- ============================================================================
-- JETGATE: Central de Control Operativo para Aeródromos y Hangares Privados
-- Esquema de Base de Datos Relacional y Datos Maestros de Prueba
-- Motor: MariaDB / MySQL 8.0+ | Charset: utf8mb4_unicode_ci
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `jetgate_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `jetgate_db`;

-- Desactivar temporalmente revisión de claves foráneas para instalación limpia
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `factura_detalles`;
DROP TABLE IF EXISTS `facturas`;
DROP TABLE IF EXISTS `catalogo_tarifas`;
DROP TABLE IF EXISTS `auditoria_sms`;
DROP TABLE IF EXISTS `listas_negras`;
DROP TABLE IF EXISTS `pases_acceso_qr`;
DROP TABLE IF EXISTS `tramites_ciq`;
DROP TABLE IF EXISTS `reservas_fbo`;
DROP TABLE IF EXISTS `salas_lounge`;
DROP TABLE IF EXISTS `mantenimiento_linea`;
DROP TABLE IF EXISTS `equipos_gse`;
DROP TABLE IF EXISTS `despachos_combustible`;
DROP TABLE IF EXISTS `tanques_combustible`;
DROP TABLE IF EXISTS `ordenes_remolque`;
DROP TABLE IF EXISTS `contratos_hangar`;
DROP TABLE IF EXISTS `vuelos`;
DROP TABLE IF EXISTS `posiciones_rampa`;
DROP TABLE IF EXISTS `hangares`;
DROP TABLE IF EXISTS `aeronaves`;
DROP TABLE IF EXISTS `usuarios`;

SET FOREIGN_KEY_CHECKS = 1;

-- ----------------------------------------------------------------------------
-- TABLA: usuarios (Personal de control, seguridad, FBO y operaciones)
-- ----------------------------------------------------------------------------
CREATE TABLE `usuarios` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `nombre` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `rol` ENUM('admin', 'despachador', 'rampa_supervisor', 'fbo_manager', 'seguridad') NOT NULL DEFAULT 'despachador',
  `telefono` VARCHAR(30) NULL,
  `estado` ENUM('activo', 'inactivo', 'suspendido') NOT NULL DEFAULT 'activo',
  `ultimo_acceso` DATETIME NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: aeronaves (Flota ejecutiva y privada registrada)
-- ----------------------------------------------------------------------------
CREATE TABLE `aeronaves` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `matricula` VARCHAR(20) NOT NULL UNIQUE,
  `fabricante` VARCHAR(80) NOT NULL,
  `modelo` VARCHAR(80) NOT NULL,
  `categoria` ENUM('Ultra-Long Range', 'Heavy Jet', 'Super Mid-Size', 'Mid-Size Jet', 'Light Jet', 'Turboprop') NOT NULL,
  `mtow_kg` DECIMAL(10,2) NOT NULL COMMENT 'Maximum Takeoff Weight en kilogramos',
  `envergadura_m` DECIMAL(6,2) NOT NULL COMMENT 'Wingspan en metros',
  `longitud_m` DECIMAL(6,2) NOT NULL,
  `altura_m` DECIMAL(6,2) NOT NULL,
  `operador_propietario` VARCHAR(150) NOT NULL,
  `pais_registro` VARCHAR(50) NOT NULL DEFAULT 'Estados Unidos',
  `estado` ENUM('operativo', 'mantenimiento', 'en_hangar', 'en_rampa') NOT NULL DEFAULT 'operativo',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: hangares (Dimensiones arquitectónicas, capacidades y estado)
-- ----------------------------------------------------------------------------
CREATE TABLE `hangares` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_hangar` VARCHAR(20) NOT NULL UNIQUE,
  `nombre` VARCHAR(100) NOT NULL,
  `largo_m` DECIMAL(6,2) NOT NULL,
  `envergadura_max_m` DECIMAL(6,2) NOT NULL,
  `altura_puerta_m` DECIMAL(6,2) NOT NULL,
  `mtow_max_kg` DECIMAL(10,2) NOT NULL,
  `capacidad_max_aeronaves` INT NOT NULL DEFAULT 4,
  `ocupacion_actual` INT NOT NULL DEFAULT 0,
  `tarifa_diaria_base` DECIMAL(10,2) NOT NULL DEFAULT 450.00,
  `estado` ENUM('operativo', 'saturado', 'mantenimiento') NOT NULL DEFAULT 'operativo',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: posiciones_rampa (Slots en plataforma y rampa activa)
-- ----------------------------------------------------------------------------
CREATE TABLE `posiciones_rampa` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_posicion` VARCHAR(20) NOT NULL UNIQUE,
  `tipo` ENUM('VIP_PRESIDENCIAL', 'EJECUTIVA_NORTE', 'EJECUTIVA_SUR', 'CARGA_EXPRESS', 'MANTENIMIENTO_QUICK') NOT NULL,
  `envergadura_max_m` DECIMAL(6,2) NOT NULL,
  `mtow_max_kg` DECIMAL(10,2) NOT NULL,
  `estado` ENUM('disponible', 'ocupada', 'reservada', 'mantenimiento') NOT NULL DEFAULT 'disponible',
  `coordenadas_plataforma` VARCHAR(60) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: vuelos (PPR - Prior Permission Required, slots y telemetría operativa)
-- ----------------------------------------------------------------------------
CREATE TABLE `vuelos` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ppr_numero` VARCHAR(30) NOT NULL UNIQUE,
  `aeronave_id` INT NOT NULL,
  `tipo_operacion` ENUM('LLEGADA', 'SALIDA', 'ESCALA_TECNICA', 'TO_HANGAR') NOT NULL,
  `origen_icao` VARCHAR(10) NOT NULL,
  `destino_icao` VARCHAR(10) NOT NULL,
  `eta` DATETIME NULL COMMENT 'Estimated Time of Arrival',
  `etd` DATETIME NULL COMMENT 'Estimated Time of Departure',
  `ata` DATETIME NULL COMMENT 'Actual Time of Arrival',
  `atd` DATETIME NULL COMMENT 'Actual Time of Departure',
  `estado_vuelo` ENUM('PROGRAMADO', 'EN_VUELO', 'ATERRIZADO', 'EN_RAMPA', 'EN_HANGAR', 'DESPEGADO', 'CANCELADO') NOT NULL DEFAULT 'PROGRAMADO',
  `posicion_rampa_id` INT NULL,
  `hangar_id` INT NULL,
  `pasajeros_pax` INT NOT NULL DEFAULT 0,
  `tripulacion_crew` INT NOT NULL DEFAULT 2,
  `proposito_vuelo` VARCHAR(100) NOT NULL DEFAULT 'Ejecutivo / Privado',
  `observaciones` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`posicion_rampa_id`) REFERENCES `posiciones_rampa`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`hangar_id`) REFERENCES `hangares`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: contratos_hangar (Alquiler y almacenamiento a plazo)
-- ----------------------------------------------------------------------------
CREATE TABLE `contratos_hangar` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `hangar_id` INT NOT NULL,
  `aeronave_id` INT NOT NULL,
  `cliente_nombre` VARCHAR(150) NOT NULL,
  `fecha_inicio` DATE NOT NULL,
  `fecha_fin` DATE NOT NULL,
  `tipo_periodo` ENUM('DIARIO', 'MENSUAL', 'ANUAL') NOT NULL DEFAULT 'MENSUAL',
  `tarifa_acordada_usd` DECIMAL(10,2) NOT NULL,
  `estado` ENUM('activo', 'finalizado', 'renovacion_pendiente', 'cancelado') NOT NULL DEFAULT 'activo',
  `condiciones_especiales` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`hangar_id`) REFERENCES `hangares`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: ordenes_remolque (Towing & Pushback entre pista, rampa y hangares)
-- ----------------------------------------------------------------------------
CREATE TABLE `ordenes_remolque` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_orden` VARCHAR(25) NOT NULL UNIQUE,
  `aeronave_id` INT NOT NULL,
  `vuelo_id` INT NULL,
  `origen_tipo` ENUM('RAMPA', 'HANGAR', 'CALLE_RODAJE', 'ZONA_LAVADO') NOT NULL,
  `origen_nombre` VARCHAR(50) NOT NULL,
  `destino_tipo` ENUM('RAMPA', 'HANGAR', 'CALLE_RODAJE', 'ZONA_LAVADO') NOT NULL,
  `destino_nombre` VARCHAR(50) NOT NULL,
  `fecha_hora_programada` DATETIME NOT NULL,
  `fecha_hora_ejecucion` DATETIME NULL,
  `operario_responsable` VARCHAR(100) NOT NULL,
  `equipo_tractor` VARCHAR(60) NOT NULL,
  `estado` ENUM('pendiente', 'en_proceso', 'completada', 'cancelada') NOT NULL DEFAULT 'pendiente',
  `notas` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`vuelo_id`) REFERENCES `vuelos`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: tanques_combustible (Almacenamiento de JET A-1 y AVGAS con densidades)
-- ----------------------------------------------------------------------------
CREATE TABLE `tanques_combustible` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_tanque` VARCHAR(20) NOT NULL UNIQUE,
  `tipo_combustible` ENUM('JET A-1', 'AVGAS 100LL') NOT NULL,
  `capacidad_litros` DECIMAL(12,2) NOT NULL,
  `nivel_actual_litros` DECIMAL(12,2) NOT NULL,
  `densidad_estandar_kg_l` DECIMAL(5,4) NOT NULL DEFAULT 0.8040,
  `lote_activo` VARCHAR(40) NOT NULL,
  `temperatura_c` DECIMAL(4,1) NOT NULL DEFAULT 15.0,
  `ultima_inspeccion_calidad` DATE NOT NULL,
  `estado` ENUM('operativo', 'en_cuarentena', 'recargando', 'mantenimiento') NOT NULL DEFAULT 'operativo',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: despachos_combustible (Refueling con lotes, densidad y precios)
-- ----------------------------------------------------------------------------
CREATE TABLE `despachos_combustible` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `numero_remision` VARCHAR(30) NOT NULL UNIQUE,
  `vuelo_id` INT NULL,
  `aeronave_id` INT NOT NULL,
  `tanque_id` INT NOT NULL,
  `tipo_combustible` ENUM('JET A-1', 'AVGAS 100LL') NOT NULL,
  `lote_numero` VARCHAR(40) NOT NULL,
  `densidad_medida` DECIMAL(5,4) NOT NULL,
  `temperatura_c` DECIMAL(4,1) NOT NULL,
  `litros_despachados` DECIMAL(10,2) NOT NULL,
  `galones_us` DECIMAL(10,2) NOT NULL,
  `precio_por_litro_usd` DECIMAL(6,3) NOT NULL,
  `total_costo_usd` DECIMAL(12,2) NOT NULL,
  `operario_despachador` VARCHAR(100) NOT NULL,
  `firma_piloto` VARCHAR(100) NULL,
  `fecha_hora` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vuelo_id`) REFERENCES `vuelos`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tanque_id`) REFERENCES `tanques_combustible`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: equipos_gse (Ground Support Equipment: GPUs, ASUs, tractores)
-- ----------------------------------------------------------------------------
CREATE TABLE `equipos_gse` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_equipo` VARCHAR(25) NOT NULL UNIQUE,
  `nombre` VARCHAR(80) NOT NULL,
  `tipo` ENUM('GPU_ELECTRICA', 'ASU_ARRANQUE', 'TRACTOR_TOWBARLESS', 'ESCALERA_VIP', 'HIDRANTE_COMBUSTIBLE', 'CARRITO_EQUIPAJE') NOT NULL,
  `horometro_horas` DECIMAL(8,1) NOT NULL DEFAULT 0.0,
  `estado` ENUM('disponible', 'en_uso', 'mantenimiento_preventivo', 'fuera_servicio') NOT NULL DEFAULT 'disponible',
  `ubicacion_sector` VARCHAR(60) NOT NULL DEFAULT 'Rampa FBO Principal',
  `ultimo_servicio` DATE NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: mantenimiento_linea (Servicios rápidos prevuelo y suministros)
-- ----------------------------------------------------------------------------
CREATE TABLE `mantenimiento_linea` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `aeronave_id` INT NOT NULL,
  `vuelo_id` INT NULL,
  `tipo_inspeccion` ENUM('WALKAROUND_PREVUELO', 'RECARGA_OXIGENO', 'NITROGENO_NEUMATICOS', 'LAVADO_CABINA_VIP', 'DESHIELO_DEICING') NOT NULL,
  `estado` ENUM('programado', 'en_proceso', 'completado_cleared', 'rechazado') NOT NULL DEFAULT 'programado',
  `tecnico_licencia` VARCHAR(80) NOT NULL,
  `presion_oxigeno_psi` DECIMAL(6,1) NULL,
  `observaciones` TEXT NULL,
  `fecha_hora` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`vuelo_id`) REFERENCES `vuelos`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: salas_lounge (Salas VIP, salones ejecutivos y Crew Snooze Rooms)
-- ----------------------------------------------------------------------------
CREATE TABLE `salas_lounge` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_sala` VARCHAR(20) NOT NULL UNIQUE,
  `nombre` VARCHAR(80) NOT NULL,
  `tipo` ENUM('PRESIDENCIAL_VIP', 'EMPRESARIAL_SUITE', 'CREW_SNOOZE_ROOM', 'SALA_CONFERENCIAS') NOT NULL,
  `capacidad_max` INT NOT NULL DEFAULT 10,
  `estado` ENUM('disponible', 'ocupada', 'en_limpieza', 'reservada') NOT NULL DEFAULT 'disponible',
  `tarifa_hora_usd` DECIMAL(8,2) NOT NULL DEFAULT 150.00,
  `amenidades` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: reservas_fbo (Experiencia VIP, limusinas, catering y descanso tripulación)
-- ----------------------------------------------------------------------------
CREATE TABLE `reservas_fbo` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_reserva` VARCHAR(25) NOT NULL UNIQUE,
  `vuelo_id` INT NULL,
  `sala_id` INT NULL,
  `cliente_nombre` VARCHAR(150) NOT NULL,
  `requiere_catering_vip` TINYINT(1) NOT NULL DEFAULT 0,
  `detalle_catering` TEXT NULL,
  `requiere_limusina` TINYINT(1) NOT NULL DEFAULT 0,
  `detalle_transporte` VARCHAR(150) NULL,
  `requiere_snooze_room` TINYINT(1) NOT NULL DEFAULT 0,
  `fecha_hora_inicio` DATETIME NOT NULL,
  `fecha_hora_fin` DATETIME NOT NULL,
  `estado` ENUM('confirmada', 'en_atencion', 'completada', 'cancelada') NOT NULL DEFAULT 'confirmada',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vuelo_id`) REFERENCES `vuelos`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`sala_id`) REFERENCES `salas_lounge`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: tramites_ciq (Customs, Immigration & Quarantine en FBO)
-- ----------------------------------------------------------------------------
CREATE TABLE `tramites_ciq` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `vuelo_id` INT NOT NULL,
  `aeronave_id` INT NOT NULL,
  `tipo_tramite` ENUM('ADUANA', 'MIGRACION', 'FITOZOOSANITARIO', 'INTEGRAL_CIQ') NOT NULL,
  `oficial_asignado` VARCHAR(100) NOT NULL,
  `cantidad_pasaportes_verificados` INT NOT NULL DEFAULT 0,
  `equipaje_inspeccionado_piezas` INT NOT NULL DEFAULT 0,
  `estado_aprobacion` ENUM('pendiente', 'en_revision', 'aprobado_liberado', 'retenido_alerta') NOT NULL DEFAULT 'pendiente',
  `observaciones` TEXT NULL,
  `fecha_tramite` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vuelo_id`) REFERENCES `vuelos`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: pases_acceso_qr (Credenciales con QR para choferes, escoltas y personal)
-- ----------------------------------------------------------------------------
CREATE TABLE `pases_acceso_qr` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_pase` VARCHAR(30) NOT NULL UNIQUE,
  `token_qr` VARCHAR(64) NOT NULL UNIQUE,
  `nombre_completo` VARCHAR(120) NOT NULL,
  `documento_identidad` VARCHAR(40) NOT NULL,
  `empresa` VARCHAR(100) NOT NULL,
  `rol_acceso` ENUM('CHOFER_VIP', 'ESCOLTA_ARMADA', 'MECANICO_EXTERNO', 'CATERING_DELIVERY', 'TRIPULACION_PASS', 'VISITANTE_HANGAR') NOT NULL,
  `placa_vehiculo` VARCHAR(25) NULL,
  `vuelo_relacionado_id` INT NULL,
  `zonas_autorizadas` VARCHAR(150) NOT NULL DEFAULT 'Rampa FBO, Sala VIP, Puerta R2',
  `valido_desde` DATETIME NOT NULL,
  `valido_hasta` DATETIME NOT NULL,
  `estado` ENUM('valido', 'ingresado', 'expirado', 'revocado') NOT NULL DEFAULT 'valido',
  `motivo_visita` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vuelo_relacionado_id`) REFERENCES `vuelos`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: listas_negras (Alertas de seguridad para matrículas, choferes o personas)
-- ----------------------------------------------------------------------------
CREATE TABLE `listas_negras` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `tipo_entidad` ENUM('MATRICULA', 'PASAJERO', 'CHOFER', 'VEHICULO_PLACA') NOT NULL,
  `identificador` VARCHAR(100) NOT NULL,
  `nombre_alias` VARCHAR(150) NULL,
  `motivo_alerta` TEXT NOT NULL,
  `nivel_alerta` ENUM('CRITICO_BLOQUEO', 'ADVERTENCIA_INSPECCION', 'MONITOREO_DISCRETO') NOT NULL DEFAULT 'ADVERTENCIA_INSPECCION',
  `reportado_por` VARCHAR(100) NOT NULL DEFAULT 'Seguridad AVSEC / Interpol',
  `activa` TINYINT(1) NOT NULL DEFAULT 1,
  `fecha_registro` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: auditoria_sms (Safety Management System según normas OACI / FAA)
-- ----------------------------------------------------------------------------
CREATE TABLE `auditoria_sms` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_sms` VARCHAR(25) NOT NULL UNIQUE,
  `tipo_evento` ENUM('FOD_RAMPA', 'DERRAME_COMBUSTIBLE', 'INCURSION_CALLE_RODAJE', 'FALLA_EQUIPO_GSE', 'INCUMPLIMIENTO_EPP', 'ACCESO_NO_AUTORIZADO') NOT NULL,
  `gravedad` ENUM('BAJA', 'MEDIA', 'ALTA', 'CRITICA') NOT NULL DEFAULT 'MEDIA',
  `lugar_ocurrencia` VARCHAR(100) NOT NULL,
  `descripcion_evento` TEXT NOT NULL,
  `accion_correctiva_inmediata` TEXT NULL,
  `responsable_investigacion` VARCHAR(100) NOT NULL,
  `estado_resolucion` ENUM('ABIERTO', 'EN_ANALISIS', 'MITIGADO', 'CERRADO') NOT NULL DEFAULT 'ABIERTO',
  `fecha_reporte` DATETIME NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: catalogo_tarifas (Tarifario maestro regulado y comercial)
-- ----------------------------------------------------------------------------
CREATE TABLE `catalogo_tarifas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `codigo_tarifa` VARCHAR(20) NOT NULL UNIQUE,
  `concepto` VARCHAR(120) NOT NULL,
  `tipo_calculo` ENUM('POR_MTOW_TONELADA', 'POR_HORA_RAMPA', 'POR_DIA_HANGAR', 'POR_LITRO_COMBUSTIBLE', 'TASA_FIJA_FBO', 'SERVICIO_ESPECIAL') NOT NULL,
  `valor_unitario_usd` DECIMAL(10,2) NOT NULL,
  `unidad_medida` VARCHAR(30) NOT NULL,
  `activo` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: facturas (Liquidación y cobro consolidado de operaciones aéreas)
-- ----------------------------------------------------------------------------
CREATE TABLE `facturas` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `numero_factura` VARCHAR(30) NOT NULL UNIQUE,
  `vuelo_id` INT NULL,
  `aeronave_id` INT NOT NULL,
  `cliente_razon_social` VARCHAR(150) NOT NULL,
  `identificacion_fiscal` VARCHAR(40) NOT NULL,
  `fecha_emision` DATE NOT NULL,
  `fecha_vencimiento` DATE NOT NULL,
  `subtotal_usd` DECIMAL(12,2) NOT NULL,
  `iva_porcentaje` DECIMAL(5,2) NOT NULL DEFAULT 16.00,
  `iva_monto_usd` DECIMAL(12,2) NOT NULL,
  `total_usd` DECIMAL(12,2) NOT NULL,
  `estado_pago` ENUM('PENDIENTE', 'PAGADA', 'VENCIDA', 'ANULADA') NOT NULL DEFAULT 'PENDIENTE',
  `metodo_pago` ENUM('TRANSFERENCIA_SWIFT', 'TARJETA_CREDITO', 'DEPOSITO_ESCROW', 'CREDITO_FBO') NULL,
  `referencia_transaccion` VARCHAR(100) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`vuelo_id`) REFERENCES `vuelos`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`aeronave_id`) REFERENCES `aeronaves`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- TABLA: factura_detalles (Desglose línea a línea de servicios y combustibles)
-- ----------------------------------------------------------------------------
CREATE TABLE `factura_detalles` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `factura_id` INT NOT NULL,
  `tarifa_id` INT NULL,
  `descripcion` VARCHAR(200) NOT NULL,
  `cantidad` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `precio_unitario_usd` DECIMAL(10,2) NOT NULL,
  `subtotal_linea_usd` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`factura_id`) REFERENCES `facturas`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`tarifa_id`) REFERENCES `catalogo_tarifas`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ============================================================================
-- INSERCIÓN DE DATOS MAESTROS Y REGISTROS REALISTAS DE PRUEBA
-- ============================================================================

-- 1. USUARIOS DEL SISTEMA (Contraseña de prueba hash: 'Admin1234*' -> Argon2/Bcrypt)
INSERT INTO `usuarios` (`id`, `nombre`, `email`, `password_hash`, `rol`, `telefono`, `estado`, `ultimo_acceso`) VALUES
(1, 'Cap. Fernando Morales', 'admin@jetgate.aero', '$2y$10$w09ZkF20BqUf52i6P2aZreQ2t9fF8YcZvhNlU5l9xG6rL3o0gO1aO', 'admin', '+1 (305) 555-0199', 'activo', NOW()),
(2, 'Valeria Domínguez', 'despacho@jetgate.aero', '$2y$10$w09ZkF20BqUf52i6P2aZreQ2t9fF8YcZvhNlU5l9xG6rL3o0gO1aO', 'despachador', '+1 (305) 555-0144', 'activo', NOW()),
(3, 'Carlos Mendoza', 'rampa@jetgate.aero', '$2y$10$w09ZkF20BqUf52i6P2aZreQ2t9fF8YcZvhNlU5l9xG6rL3o0gO1aO', 'rampa_supervisor', '+1 (305) 555-0177', 'activo', NOW()),
(4, 'Andrea Bianchi', 'fbo@jetgate.aero', '$2y$10$w09ZkF20BqUf52i6P2aZreQ2t9fF8YcZvhNlU5l9xG6rL3o0gO1aO', 'fbo_manager', '+1 (305) 555-0122', 'activo', NOW()),
(5, 'Sgt. Rodrigo Peña', 'seguridad@jetgate.aero', '$2y$10$w09ZkF20BqUf52i6P2aZreQ2t9fF8YcZvhNlU5l9xG6rL3o0gO1aO', 'seguridad', '+1 (305) 555-0188', 'activo', NOW());

-- 2. AERONAVES (Modelos representativos de aviación ejecutiva mundial)
INSERT INTO `aeronaves` (`id`, `matricula`, `fabricante`, `modelo`, `categoria`, `mtow_kg`, `envergadura_m`, `longitud_m`, `altura_m`, `operador_propietario`, `pais_registro`, `estado`) VALUES
(1, 'N650GX', 'Gulfstream Aerospace', 'Gulfstream G650ER', 'Ultra-Long Range', 45200.00, 30.36, 30.41, 7.82, 'AeroGlobal Executive Jets LLC', 'Estados Unidos', 'en_rampa'),
(2, 'N750CX', 'Cessna Textron Aviation', 'Citation X+', 'Super Mid-Size', 16601.00, 19.48, 22.05, 5.86, 'Apex Flight Partners LLC', 'Estados Unidos', 'en_rampa'),
(3, 'LV-BZD', 'Bombardier Aerospace', 'Learjet 75', 'Light Jet', 9752.00, 15.51, 17.56, 4.50, 'Sur Aviation Corp S.A.', 'Argentina', 'en_hangar'),
(4, 'XA-FLY', 'Dassault Aviation', 'Falcon 8X', 'Ultra-Long Range', 33113.00, 26.29, 24.46, 7.94, 'Grupo Alfa Capital Flight Dept', 'México', 'operativo'),
(5, 'HP-9901', 'Bombardier Aerospace', 'Global 7500', 'Ultra-Long Range', 52096.00, 31.70, 33.80, 8.20, 'Titanium Air Services S.A.', 'Panamá', 'operativo'),
(6, 'XB-JET', 'Pilatus Aircraft', 'PC-24 Super Versatile Jet', 'Light Jet', 8300.00, 17.00, 16.85, 5.40, 'Andes Mining Aviation', 'México', 'mantenimiento');

-- 3. HANGARES
INSERT INTO `hangares` (`id`, `codigo_hangar`, `nombre`, `largo_m`, `envergadura_max_m`, `altura_puerta_m`, `mtow_max_kg`, `capacidad_max_aeronaves`, `ocupacion_actual`, `tarifa_diaria_base`, `estado`) VALUES
(1, 'HNG-ALPHA', 'Hangar Alpha (Presidencial Ultra-Long)', 65.00, 48.00, 12.50, 60000.00, 3, 1, 950.00, 'operativo'),
(2, 'HNG-BRAVO', 'Hangar Bravo (Mantenimiento & Heavy Jets)', 55.00, 38.00, 10.00, 45000.00, 4, 1, 750.00, 'operativo'),
(3, 'HNG-CHARLIE', 'Hangar Charlie (Super Mid-Size & Ligeros)', 42.00, 26.00, 7.50, 25000.00, 5, 2, 500.00, 'operativo');

-- 4. POSICIONES DE RAMPA
INSERT INTO `posiciones_rampa` (`id`, `codigo_posicion`, `tipo`, `envergadura_max_m`, `mtow_max_kg`, `estado`, `coordenadas_plataforma`) VALUES
(1, 'RAMPA-01', 'VIP_PRESIDENCIAL', 35.00, 60000.00, 'ocupada', 'Gate FBO 1 - Acceso Salón Oro'),
(2, 'RAMPA-02', 'EJECUTIVA_NORTE', 32.00, 48000.00, 'ocupada', 'Gate FBO 2 - Pasarela Norte'),
(3, 'RAMPA-03', 'EJECUTIVA_SUR', 28.00, 35000.00, 'disponible', 'Gate FBO 3 - Frente a Hangares'),
(4, 'RAMPA-04', 'CARGA_EXPRESS', 30.00, 40000.00, 'disponible', 'Gate FBO 4 - Sector Aduana Carga'),
(5, 'RAMPA-05', 'MANTENIMIENTO_QUICK', 25.00, 25000.00, 'reservada', 'Área Técnica 5 - Calle Kilo'),
(6, 'RAMPA-06', 'EJECUTIVA_SUR', 28.00, 35000.00, 'disponible', 'Gate FBO 6 - Stand Echo'),
(7, 'RAMPA-07', 'EJECUTIVA_NORTE', 30.00, 42000.00, 'disponible', 'Gate FBO 7 - Stand Foxtrot'),
(8, 'RAMPA-08', 'VIP_PRESIDENCIAL', 36.00, 65000.00, 'disponible', 'Gate FBO 8 - Stand Golf');

-- 5. VUELOS Y SLOTS PPR
INSERT INTO `vuelos` (`id`, `ppr_numero`, `aeronave_id`, `tipo_operacion`, `origen_icao`, `destino_icao`, `eta`, `etd`, `ata`, `atd`, `estado_vuelo`, `posicion_rampa_id`, `hangar_id`, `pasajeros_pax`, `tripulacion_crew`, `proposito_vuelo`, `observaciones`) VALUES
(1, 'PPR-2026-0881', 1, 'LLEGADA', 'KOPF', 'SVMI', '2026-11-13 14:15:00', NULL, '2026-11-13 14:22:00', NULL, 'EN_RAMPA', 1, NULL, 6, 3, 'Traslado Corporativo VIP', 'Requiere CIQ rápido y limusina a pie de rampa.'),
(2, 'PPR-2026-0882', 2, 'ESCALA_TECNICA', 'KMIA', 'SAEZ', '2026-11-13 16:30:00', '2026-11-13 19:45:00', '2026-11-13 16:28:00', NULL, 'EN_RAMPA', 2, NULL, 4, 2, 'Reabastecimiento y Descanso', 'Solicita 4,500 litros de JET A-1 y catering sushi premium.'),
(3, 'PPR-2026-0883', 3, 'TO_HANGAR', 'SABE', 'MDPC', '2026-11-12 18:00:00', '2026-11-16 10:00:00', '2026-11-12 18:05:00', NULL, 'EN_HANGAR', NULL, 3, 2, 2, 'Pernocta en Hangar y Mantenimiento', 'Aeronave resguardada bajo contrato de hangaraje mensual.'),
(4, 'PPR-2026-0884', 4, 'LLEGADA', 'MMMX', 'TNCM', '2026-11-13 20:10:00', '2026-11-14 08:30:00', NULL, NULL, 'EN_VUELO', 3, NULL, 8, 3, 'Vuelo Privado Familiar', 'En ruta a FL410. Confirmada posición RAMPA-03.'),
(5, 'PPR-2026-0885', 5, 'SALIDA', 'SVMI', 'EGGW', NULL, '2026-11-14 07:00:00', NULL, NULL, 'PROGRAMADO', 5, NULL, 12, 4, 'Vuelo Intercontinental Londres Luton', 'Plan de vuelo IFR presentado. Abastecimiento de combustible programado a las 05:30.');

-- 6. CONTRATOS DE HANGAR
INSERT INTO `contratos_hangar` (`id`, `hangar_id`, `aeronave_id`, `cliente_nombre`, `fecha_inicio`, `fecha_fin`, `tipo_periodo`, `tarifa_acordada_usd`, `estado`, `condiciones_especiales`) VALUES
(1, 3, 3, 'Sur Aviation Corp S.A.', '2026-11-01', '2026-11-30', 'MENSUAL', 9500.00, 'activo', 'Incluye 2 remolques semanales y conexión a GPU 28V.'),
(2, 1, 1, 'AeroGlobal Executive Jets LLC', '2026-11-10', '2026-11-17', 'DIARIO', 5700.00, 'activo', 'Resguardo VIP con seguridad armada perimetral.');

-- 7. ÓRDENES DE REMOLQUE (TOWING)
INSERT INTO `ordenes_remolque` (`id`, `codigo_orden`, `aeronave_id`, `vuelo_id`, `origen_tipo`, `origen_nombre`, `destino_tipo`, `destino_nombre`, `fecha_hora_programada`, `fecha_hora_ejecucion`, `operario_responsable`, `equipo_tractor`, `estado`, `notas`) VALUES
(1, 'TOW-2026-0041', 3, 3, 'RAMPA', 'RAMPA-03', 'HANGAR', 'HNG-CHARLIE Bahía 2', '2026-11-12 19:00:00', '2026-11-12 19:15:00', 'Marcos Salcedo', 'Tractor Schopf F110', 'completada', 'Remolque suave sin novedades. Pines de seguridad verificados.'),
(2, 'TOW-2026-0042', 1, 1, 'RAMPA', 'RAMPA-01', 'HANGAR', 'HNG-ALPHA Bahía 1', '2026-11-13 21:00:00', NULL, 'Marcos Salcedo', 'Tractor Goldhofer AST-2P', 'pendiente', 'Mover tras desembarque y trámites de aduana.');

-- 8. TANQUES DE COMBUSTIBLE
INSERT INTO `tanques_combustible` (`id`, `codigo_tanque`, `tipo_combustible`, `capacidad_litros`, `nivel_actual_litros`, `densidad_estandar_kg_l`, `lote_activo`, `temperatura_c`, `ultima_inspeccion_calidad`, `estado`) VALUES
(1, 'TK-JET-01', 'JET A-1', 95000.00, 74200.00, 0.8040, 'LOTE-JET-26B-09', 15.2, '2026-11-10', 'operativo'),
(2, 'TK-JET-02', 'JET A-1', 95000.00, 88600.00, 0.8035, 'LOTE-JET-26B-10', 15.0, '2026-11-12', 'operativo'),
(3, 'TK-AVGAS-01', 'AVGAS 100LL', 35000.00, 26800.00, 0.7180, 'LOTE-AVG-26A-04', 16.0, '2026-11-08', 'operativo');

-- 9. DESPACHOS DE COMBUSTIBLE
INSERT INTO `despachos_combustible` (`id`, `numero_remision`, `vuelo_id`, `aeronave_id`, `tanque_id`, `tipo_combustible`, `lote_numero`, `densidad_medida`, `temperatura_c`, `litros_despachados`, `galones_us`, `precio_por_litro_usd`, `total_costo_usd`, `operario_despachador`, `firma_piloto`, `fecha_hora`) VALUES
(1, 'FUEL-2026-0155', 2, 2, 1, 'JET A-1', 'LOTE-JET-26B-09', 0.8042, 16.5, 4500.00, 1188.77, 1.480, 6660.00, 'Jorge Rivas', 'Capt. Martin Sterling', '2026-11-13 17:10:00'),
(2, 'FUEL-2026-0154', 1, 1, 1, 'JET A-1', 'LOTE-JET-26B-09', 0.8038, 17.0, 7800.00, 2060.54, 1.480, 11544.00, 'Jorge Rivas', 'Capt. David Hamilton', '2026-11-13 15:00:00');

-- 10. EQUIPOS GSE
INSERT INTO `equipos_gse` (`id`, `codigo_equipo`, `nombre`, `tipo`, `horometro_horas`, `estado`, `ubicacion_sector`, `ultimo_servicio`) VALUES
(1, 'GPU-01', 'Unidad de Poder Terrestre Houchin 90kVA', 'GPU_ELECTRICA', 1420.5, 'en_uso', 'RAMPA-01 (N650GX)', '2026-10-25'),
(2, 'ASU-01', 'Unidad Neumática de Arranque Guinault', 'ASU_ARRANQUE', 640.2, 'disponible', 'Sector Técnico Central', '2026-10-18'),
(3, 'TOW-01', 'Tractor Goldhofer AST-2P Towbarless', 'TRACTOR_TOWBARLESS', 2890.0, 'disponible', 'Hangar Alpha Estación GSE', '2026-11-02'),
(4, 'ESC-01', 'Escalera Hidráulica Presidencial VIP', 'ESCALERA_VIP', 410.0, 'en_uso', 'RAMPA-02 (N750CX)', '2026-11-05');

-- 11. MANTENIMIENTO DE LÍNEA
INSERT INTO `mantenimiento_linea` (`id`, `aeronave_id`, `vuelo_id`, `tipo_inspeccion`, `estado`, `tecnico_licencia`, `presion_oxigeno_psi`, `observaciones`, `fecha_hora`) VALUES
(1, 2, 2, 'RECARGA_OXIGENO', 'completado_cleared', 'TMA-8841 Roberto Cruz', 1850.0, 'Presión estándar restablecida para vuelo transatlántico.', '2026-11-13 17:25:00'),
(2, 1, 1, 'WALKAROUND_PREVUELO', 'completado_cleared', 'TMA-9102 Oscar Méndez', NULL, 'Inspección visual sin impactos por aves, trenes y reversas OK.', '2026-11-13 14:40:00');

-- 12. SALAS LOUNGE VIP
INSERT INTO `salas_lounge` (`id`, `codigo_sala`, `nombre`, `tipo`, `capacidad_max`, `estado`, `tarifa_hora_usd`, `amenidades`) VALUES
(1, 'LNG-ORO', 'Salón Presidencial Golden Gate', 'PRESIDENCIAL_VIP', 16, 'ocupada', 280.00, 'Bar de cortesía privado, TV satelital, ducha de mármol, Wi-Fi satelital Starlink y check-in CIQ exclusivo.'),
(2, 'LNG-PLATA', 'Executive Flight Suite', 'EMPRESARIAL_SUITE', 10, 'disponible', 160.00, 'Mesa de conferencias, pantalla interactiva, espresso bar premium.'),
(3, 'CREW-01', 'Pilot & Crew Snooze Pods', 'CREW_SNOOZE_ROOM', 4, 'ocupada', 75.00, '4 cápsulas de descanso insonorizadas, ducha, café orgánico y briefing room.');

-- 13. RESERVAS FBO
INSERT INTO `reservas_fbo` (`id`, `codigo_reserva`, `vuelo_id`, `sala_id`, `cliente_nombre`, `requiere_catering_vip`, `detalle_catering`, `requiere_limusina`, `detalle_transporte`, `requiere_snooze_room`, `fecha_hora_inicio`, `fecha_hora_fin`, `estado`) VALUES
(1, 'FBO-2026-0310', 1, 1, 'Embajada y Delegación Comercial', 1, 'Catering gourmet 6 tiempos con maridaje y frutas tropicales orgánicas', 1, '2x Mercedes-Benz Maybach S680 a pie de escalerilla', 0, '2026-11-13 14:20:00', '2026-11-13 18:00:00', 'en_atencion'),
(2, 'FBO-2026-0311', 2, 3, 'Apex Flight Crew (Pilotos)', 0, NULL, 0, NULL, 1, '2026-11-13 16:45:00', '2026-11-13 19:15:00', 'en_atencion');

-- 14. TRÁMITES CIQ
INSERT INTO `tramites_ciq` (`id`, `vuelo_id`, `aeronave_id`, `tipo_tramite`, `oficial_asignado`, `cantidad_pasaportes_verificados`, `equipaje_inspeccionado_piezas`, `estado_aprobacion`, `observaciones`, `fecha_tramite`) VALUES
(1, 1, 1, 'INTEGRAL_CIQ', 'Oficial Mayor R. Silva (Migración & Aduana)', 6, 11, 'aprobado_liberado', 'Ingreso liberado bajo régimen de protocolo diplomático.', '2026-11-13 14:35:00'),
(2, 2, 2, 'INTEGRAL_CIQ', 'Oficial E. Guzmán', 4, 6, 'aprobado_liberado', 'Escala técnica. Tripulación en tránsito aprobada.', '2026-11-13 16:40:00');

-- 15. PASES DE ACCESO CON QR
INSERT INTO `pases_acceso_qr` (`id`, `codigo_pase`, `token_qr`, `nombre_completo`, `documento_identidad`, `empresa`, `rol_acceso`, `placa_vehiculo`, `vuelo_relacionado_id`, `zonas_autorizadas`, `valido_desde`, `valido_hasta`, `estado`, `motivo_visita`) VALUES
(1, 'PASS-2026-0901', '7f8a9b2c3d4e5f6a7b8c9d0e1f2a3b4c5d6e7f8a9b0c1d2e3f4a5b6c7d8e9f0', 'Héctor Daniel Zambrano', 'ID-88392109', 'Blackstone VIP Chauffeurs', 'CHOFER_VIP', 'VIP-889-CD', 1, 'Punto Control Sur, Rampa FBO Gate 1', '2026-11-13 13:30:00', '2026-11-13 19:30:00', 'ingresado', 'Recojo a pie de aeronave N650GX'),
(2, 'PASS-2026-0902', '1a2b3c4d5e6f7a8b9c0d1e2f3a4b5c6d7e8f9a0b1c2d3e4f5a6b7c8d9e0f1a2', 'Ing. Javier Arismendi', 'ID-45129901', 'Rolls-Royce Engine Support', 'MECANICO_EXTERNO', 'ENG-441-MX', 4, 'Hangar Bravo, Rampa 3', '2026-11-13 18:00:00', '2026-11-14 12:00:00', 'valido', 'Inspección de boroscopía en Falcon 8X');

-- 16. LISTAS NEGRAS Y RESTRICCIONES DE SEGURIDAD
INSERT INTO `listas_negras` (`id`, `tipo_entidad`, `identificador`, `nombre_alias`, `motivo_alerta`, `nivel_alerta`, `reportado_por`, `activa`, `fecha_registro`) VALUES
(1, 'MATRICULA', 'TG-BLOCKED', 'Aeronave irregular no autorizada', 'Orden judicial internacional por embargo y sospecha de vuelo clandestino.', 'CRITICO_BLOQUEO', 'Aeronáutica Civil / OACI', 1, '2026-09-15 10:00:00'),
(2, 'CHOFER', 'ID-99201044', 'Gonzalo Valenzuela', 'Falsificación de credencial de rampa en evento anterior.', 'CRITICO_BLOQUEO', 'Seguridad AVSEC JetGate', 1, '2026-10-04 14:20:00');

-- 17. AUDITORÍA SMS (Safety Management System)
INSERT INTO `auditoria_sms` (`id`, `codigo_sms`, `tipo_evento`, `gravedad`, `lugar_ocurrencia`, `descripcion_evento`, `accion_correctiva_inmediata`, `responsable_investigacion`, `estado_resolucion`, `fecha_reporte`) VALUES
(1, 'SMS-2026-0034', 'FOD_RAMPA', 'MEDIA', 'Calle de Rodaje Bravo frente a Rampa 2', 'Se detectó tuerca metálica de 2 pulgadas sobre calle de rodaje antes del arribo del vuelo N750CX.', 'Barrido magnético completado y retiro inmediato de residuo.', 'Ing. Manuel Fonseca', 'CERRADO', '2026-11-13 16:05:00'),
(2, 'SMS-2026-0035', 'FALLA_EQUIPO_GSE', 'BAJA', 'Sector Tanques de Combustible', 'Manguera de drenaje secundario con microfuga estática sin derrame al suelo.', 'Equipo retirado a taller y reemplazo por unidad redundante.', 'Carlos Mendoza', 'MITIGADO', '2026-11-13 11:30:00');

-- 18. CATÁLOGO DE TARIFAS
INSERT INTO `catalogo_tarifas` (`id`, `codigo_tarifa`, `concepto`, `tipo_calculo`, `valor_unitario_usd`, `unidad_medida`, `activo`) VALUES
(1, 'TAR-LAND-MTOW', 'Derecho de Aterrizaje y Uso de Pista', 'POR_MTOW_TONELADA', 6.80, 'Tonelada MTOW', 1),
(2, 'TAR-RAMP-HR', 'Estacionamiento en Rampa Ejecutiva', 'POR_HORA_RAMPA', 45.00, 'Hora o fracción', 1),
(3, 'TAR-HANG-DAY', 'Pernocta en Hangar Climatizado', 'POR_DIA_HANGAR', 750.00, 'Día calendario', 1),
(4, 'TAR-FUEL-JETA1', 'Combustible JET A-1 JetGate Certified', 'POR_LITRO_COMBUSTIBLE', 1.48, 'Litro', 1),
(5, 'TAR-FUEL-AVGAS', 'Combustible AVGAS 100LL Blue', 'POR_LITRO_COMBUSTIBLE', 2.15, 'Litro', 1),
(6, 'TAR-FBO-VIP', 'Tasa Integral FBO VIP & Handling', 'TASA_FIJA_FBO', 650.00, 'Operación', 1),
(7, 'TAR-GPU-HR', 'Servicio GPU Ground Power Unit', 'POR_HORA_RAMPA', 85.00, 'Hora', 1),
(8, 'TAR-TOW-MOVE', 'Servicio Towing & Pushback Tractor', 'SERVICIO_ESPECIAL', 220.00, 'Movimiento', 1);

-- 19. FACTURAS CONSOLIDADAS
INSERT INTO `facturas` (`id`, `numero_factura`, `vuelo_id`, `aeronave_id`, `cliente_razon_social`, `identificacion_fiscal`, `fecha_emision`, `fecha_vencimiento`, `subtotal_usd`, `iva_porcentaje`, `iva_monto_usd`, `total_usd`, `estado_pago`, `metodo_pago`, `referencia_transaccion`) VALUES
(1, 'INV-2026-0412', 1, 1, 'AeroGlobal Executive Jets LLC', 'US-EIN-948102931', '2026-11-13', '2026-11-28', 12851.36, 16.00, 2056.22, 14907.58, 'PAGADA', 'TRANSFERENCIA_SWIFT', 'SWIFT-FED-992100418'),
(2, 'INV-2026-0413', 2, 2, 'Apex Flight Partners LLC', 'US-EIN-839102844', '2026-11-13', '2026-11-28', 7627.89, 16.00, 1220.46, 8848.35, 'PENDIENTE', 'TARJETA_CREDITO', 'AUTH-HOLD-88192');

-- 20. FACTURA DETALLES
INSERT INTO `factura_detalles` (`id`, `factura_id`, `tarifa_id`, `descripcion`, `cantidad`, `precio_unitario_usd`, `subtotal_linea_usd`) VALUES
(1, 1, 1, 'Derecho de Aterrizaje MTOW Gulfstream G650ER (45.2 Tn)', 45.20, 6.80, 307.36),
(2, 1, 4, 'Suministro JET A-1 (7,800 Litros - Lote 26B-09)', 7800.00, 1.48, 11544.00),
(3, 1, 6, 'Paquete Handling FBO VIP Presidencial', 1.00, 650.00, 650.00),
(4, 1, 7, 'Suministro Eléctrico GPU (4 horas)', 4.00, 85.00, 340.00),
(5, 1, 8, 'Movimiento Tractor Towing a Hangar', 1.00, 220.00, 220.00),
(6, 2, 1, 'Derecho de Aterrizaje MTOW Cessna Citation X+ (16.6 Tn)', 16.60, 6.80, 112.89),
(7, 2, 4, 'Suministro JET A-1 (4,500 Litros - Lote 26B-09)', 4500.00, 1.48, 6660.00),
(8, 2, 6, 'Servicios FBO Handling Escala Técnica', 1.00, 650.00, 650.00),
(9, 2, 8, 'Pushback y posicionamiento', 1.00, 205.00, 205.00);
