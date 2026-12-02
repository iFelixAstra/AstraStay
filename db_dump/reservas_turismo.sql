CREATE DATABASE IF NOT EXISTS reservas_turismo
CHARACTER SET utf8mb4
COLLATE utf8mb4_unicode_ci;

USE reservas_turismo;

CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(120) NOT NULL,
    correo VARCHAR(150) NOT NULL UNIQUE,
    telefono VARCHAR(25),
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('cliente', 'administrador') NOT NULL DEFAULT 'cliente',
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE hospedajes (
    id_hospedaje INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    tipo VARCHAR(50) NOT NULL,
    direccion VARCHAR(255) NOT NULL,
    provincia VARCHAR(80) NOT NULL,
    canton VARCHAR(80),
    capacidad_maxima INT NOT NULL,
    telefono VARCHAR(25),
    correo VARCHAR(150),
    precio_referencia DECIMAL(10,2),
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT chk_hospedaje_capacidad
        CHECK (capacidad_maxima > 0),

    CONSTRAINT chk_hospedaje_precio
        CHECK (precio_referencia IS NULL OR precio_referencia >= 0)
) ENGINE=InnoDB;

CREATE TABLE habitaciones (
    id_habitacion INT AUTO_INCREMENT PRIMARY KEY,
    id_hospedaje INT NOT NULL,
    numero VARCHAR(20) NOT NULL,
    tipo VARCHAR(60) NOT NULL,
    descripcion TEXT,
    capacidad INT NOT NULL,
    precio_noche DECIMAL(10,2) NOT NULL,

    estado ENUM('disponible', 'mantenimiento')
        NOT NULL DEFAULT 'disponible',

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_habitacion_hospedaje
        FOREIGN KEY (id_hospedaje)
        REFERENCES hospedajes(id_hospedaje)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_habitacion_numero
        UNIQUE (id_hospedaje, numero),

    CONSTRAINT chk_habitacion_capacidad
        CHECK (capacidad > 0),

    CONSTRAINT chk_habitacion_precio
        CHECK (precio_noche >= 0)
) ENGINE=InnoDB;

CREATE TABLE reservas_hospedaje (
    id_reserva_hospedaje INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL,
    id_habitacion INT NOT NULL,
    fecha_entrada DATE NOT NULL,
    fecha_salida DATE NOT NULL,
    cantidad_personas INT NOT NULL,
    precio_total DECIMAL(10,2) NOT NULL,

    estado ENUM(
        'confirmada',
        'cancelada',
        'finalizada'
    ) NOT NULL DEFAULT 'confirmada',

    observaciones TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_reserva_hospedaje_usuario
        FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_reserva_hospedaje_habitacion
        FOREIGN KEY (id_habitacion)
        REFERENCES habitaciones(id_habitacion)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_reserva_fechas
        CHECK (fecha_salida > fecha_entrada),

    CONSTRAINT chk_reserva_personas
        CHECK (cantidad_personas > 0),

    CONSTRAINT chk_reserva_precio
        CHECK (precio_total >= 0),

    INDEX idx_reserva_usuario (id_usuario),
    INDEX idx_reserva_habitacion_fechas
        (id_habitacion, fecha_entrada, fecha_salida)
) ENGINE=InnoDB;

CREATE TABLE tours (
    id_tour INT AUTO_INCREMENT PRIMARY KEY,
    id_hospedaje INT NOT NULL,
    nombre VARCHAR(150) NOT NULL,
    descripcion TEXT,
    ubicacion VARCHAR(180) NOT NULL,
    duracion_minutos INT NOT NULL,
    precio_persona DECIMAL(10,2) NOT NULL,
    edad_minima INT DEFAULT 0,
    estado ENUM('activo', 'inactivo') NOT NULL DEFAULT 'activo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_tour_hospedaje
        FOREIGN KEY (id_hospedaje)
        REFERENCES hospedajes(id_hospedaje)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_tour_duracion
        CHECK (duracion_minutos > 0),

    CONSTRAINT chk_tour_precio
        CHECK (precio_persona >= 0),

    CONSTRAINT chk_tour_edad
        CHECK (edad_minima >= 0),

    INDEX idx_tour_hospedaje (id_hospedaje)
) ENGINE=InnoDB;

CREATE TABLE salidas_tour (
    id_salida INT AUTO_INCREMENT PRIMARY KEY,
    id_tour INT NOT NULL,
    fecha_hora_inicio DATETIME NOT NULL,
    fecha_hora_fin DATETIME NOT NULL,
    cupo_total INT NOT NULL,
    estado ENUM(
        'programada',
        'cancelada',
        'finalizada'
    ) NOT NULL DEFAULT 'programada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_salida_tour
        FOREIGN KEY (id_tour)
        REFERENCES tours(id_tour)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT chk_salida_horario
        CHECK (fecha_hora_fin > fecha_hora_inicio),

    CONSTRAINT chk_salida_cupo
        CHECK (cupo_total > 0),

    INDEX idx_salida_fecha (fecha_hora_inicio),
    INDEX idx_salida_tour_fecha
        (id_tour, fecha_hora_inicio)
) ENGINE=InnoDB;

CREATE TABLE reservas_tour (
    id_reserva_tour INT AUTO_INCREMENT PRIMARY KEY,
    id_reserva_hospedaje INT NOT NULL,
    id_salida INT NOT NULL,
    cantidad_personas INT NOT NULL,
    precio_total DECIMAL(10,2) NOT NULL,
    estado ENUM(
        'reservada',
        'cancelada',
        'completada'
    ) NOT NULL DEFAULT 'reservada',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_reserva_tour_hospedaje
        FOREIGN KEY (id_reserva_hospedaje)
        REFERENCES reservas_hospedaje(id_reserva_hospedaje)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT fk_reserva_tour_salida
        FOREIGN KEY (id_salida)
        REFERENCES salidas_tour(id_salida)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,

    CONSTRAINT uq_reserva_salida
        UNIQUE (id_reserva_hospedaje, id_salida),

    CONSTRAINT chk_reserva_tour_personas
        CHECK (cantidad_personas > 0),

    CONSTRAINT chk_reserva_tour_precio
        CHECK (precio_total >= 0),

    INDEX idx_reserva_tour_salida (id_salida)
) ENGINE=InnoDB;


-- ============================================================
-- DATOS DE PRUEBA MASIVOS - RESERVAS DE HOSPEDAJE Y TOURS
-- MySQL 9.7 | Costa Rica | Base de datos inicialmente vacia
--
-- Credenciales para todos los usuarios:
--   Contrasena: password
--   Administradores: admin1@demo.cr, admin2@demo.cr, admin3@demo.cr
--   Clientes: cliente4@demo.cr ... cliente100@demo.cr
--
-- IMPORTANTE:
--   1. Ejecutar una sola vez sobre una base vacia.
--   2. El script NO elimina tablas ni registros.
--   3. Genera aproximadamente:
--      100 usuarios, 30 hospedajes, 300 habitaciones,
--      1.000 reservas de hospedaje, 120 tours,
--      36.360 salidas y hasta 1.000 reservas de tours.
-- ============================================================

USE reservas_turismo;
SET NAMES utf8mb4;
SET time_zone = '-06:00';

START TRANSACTION;

DROP PROCEDURE IF EXISTS generar_datos_prueba;

DELIMITER $$

CREATE PROCEDURE generar_datos_prueba()
BEGIN
    DECLARE i INT DEFAULT 1;
    DECLARE j INT DEFAULT 1;
    DECLARE k INT DEFAULT 1;
    DECLARE h INT DEFAULT 1;
    DECLARE t INT DEFAULT 1;
    DECLARE lote INT DEFAULT 0;
    DECLARE id_h INT;
    DECLARE id_t INT;
    DECLARE id_hab INT;
    DECLARE capacidad_hab INT;
    DECLARE precio_hab DECIMAL(10,2);
    DECLARE entrada DATE;
    DECLARE salida DATE;
    DECLARE personas INT;
    DECLARE noches INT;

    -- --------------------------------------------------------
    -- 1. USUARIOS: 3 administradores + 97 clientes
    -- Todos pueden iniciar sesion con la contrasena "password".
    -- Hash bcrypt conocido y compatible con password_verify().
    -- --------------------------------------------------------
    INSERT INTO usuarios
        (nombre, apellidos, correo, telefono, password_hash, rol, estado)
    VALUES
        ('Andrea', 'Administracion', 'admin1@demo.cr', '8888-1001',
         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'administrador', 'activo'),
        ('Carlos', 'Administrador', 'admin2@demo.cr', '8888-1002',
         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'administrador', 'activo'),
        ('Valeria', 'Coordinacion', 'admin3@demo.cr', '8888-1003',
         '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'administrador', 'activo');

    SET i = 4;
    WHILE i <= 100 DO
        INSERT INTO usuarios
            (nombre, apellidos, correo, telefono, password_hash, rol, estado)
        VALUES (
            CASE MOD(i, 12)
                WHEN 0 THEN 'Sofia' WHEN 1 THEN 'Daniel'
                WHEN 2 THEN 'Lucia' WHEN 3 THEN 'Mateo'
                WHEN 4 THEN 'Isabella' WHEN 5 THEN 'Sebastian'
                WHEN 6 THEN 'Camila' WHEN 7 THEN 'Gabriel'
                WHEN 8 THEN 'Valentina' WHEN 9 THEN 'Samuel'
                WHEN 10 THEN 'Emma' ELSE 'Nicolas'
            END,
            CONCAT(
                CASE MOD(i, 10)
                    WHEN 0 THEN 'Rodriguez' WHEN 1 THEN 'Vargas'
                    WHEN 2 THEN 'Mora' WHEN 3 THEN 'Castro'
                    WHEN 4 THEN 'Jimenez' WHEN 5 THEN 'Rojas'
                    WHEN 6 THEN 'Solano' WHEN 7 THEN 'Alvarado'
                    WHEN 8 THEN 'Chaves' ELSE 'Herrera'
                END,
                ' ',
                CASE MOD(i, 7)
                    WHEN 0 THEN 'Lopez' WHEN 1 THEN 'Gomez'
                    WHEN 2 THEN 'Perez' WHEN 3 THEN 'Sanchez'
                    WHEN 4 THEN 'Quesada' WHEN 5 THEN 'Arias'
                    ELSE 'Cordero'
                END
            ),
            CONCAT('cliente', i, '@demo.cr'),
            CONCAT('8', LPAD( MOD(i * 7919, 10000000), 3, '0'), '-', LPAD(MOD(i * 3571, 10000), 4, '0')),
            '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.',
            'cliente',
            IF(MOD(i, 23) = 0, 'inactivo', 'activo')
        );
        SET i = i + 1;
    END WHILE;

    -- --------------------------------------------------------
    -- 2. HOSPEDAJES: 30 distribuidos por Costa Rica
    -- --------------------------------------------------------
    SET h = 1;
    WHILE h <= 30 DO
        INSERT INTO hospedajes
            (nombre, descripcion, tipo, direccion, provincia, canton,
             capacidad_maxima, telefono, correo, precio_referencia, estado)
        VALUES (
            CONCAT(
                CASE MOD(h, 6)
                    WHEN 0 THEN 'Hotel' WHEN 1 THEN 'Eco Lodge'
                    WHEN 2 THEN 'Cabinas' WHEN 3 THEN 'Hostal'
                    WHEN 4 THEN 'Villa' ELSE 'Posada'
                END,
                ' ',
                CASE MOD(h, 10)
                    WHEN 0 THEN 'Bosque Azul' WHEN 1 THEN 'Vista del Valle'
                    WHEN 2 THEN 'Mar Esmeralda' WHEN 3 THEN 'Montana Verde'
                    WHEN 4 THEN 'Rincon Tropical' WHEN 5 THEN 'Sol Dorado'
                    WHEN 6 THEN 'Luna Serena' WHEN 7 THEN 'Rio Claro'
                    WHEN 8 THEN 'Jardin del Pacifico' ELSE 'Sendero Natural'
                END,
                ' ', h
            ),
            CONCAT('Hospedaje ficticio para pruebas. Instalaciones comodas y servicios para visitantes. Codigo ', h, '.'),
            CASE MOD(h, 5)
                WHEN 0 THEN 'Hotel' WHEN 1 THEN 'Cabinas'
                WHEN 2 THEN 'Hostal' WHEN 3 THEN 'Eco-lodge' ELSE 'Villa'
            END,
            CONCAT('Avenida ', 1 + MOD(h * 3, 15), ', calle ', 1 + MOD(h * 7, 20), ', zona turistica'),
            CASE MOD(h, 7)
                WHEN 0 THEN 'San Jose' WHEN 1 THEN 'Alajuela'
                WHEN 2 THEN 'Cartago' WHEN 3 THEN 'Heredia'
                WHEN 4 THEN 'Guanacaste' WHEN 5 THEN 'Puntarenas'
                ELSE 'Limon'
            END,
            CASE MOD(h, 10)
                WHEN 0 THEN 'Central' WHEN 1 THEN 'Liberia'
                WHEN 2 THEN 'Talamanca' WHEN 3 THEN 'La Fortuna'
                WHEN 4 THEN 'Perez Zeledon' WHEN 5 THEN 'Santa Cruz'
                WHEN 6 THEN 'Quepos' WHEN 7 THEN 'Monteverde'
                WHEN 8 THEN 'Orosi' ELSE 'San Carlos'
            END,
            20 + MOD(h * 7, 81),
            CONCAT('22', LPAD(MOD(h * 137, 1000000), 2, '0'), '-', LPAD(MOD(h * 791, 10000), 4, '0')),
            CONCAT('reservas.h', h, '@demo.cr'),
            25000 + MOD(h * 4371, 95000),
            IF(MOD(h, 13) = 0, 'inactivo', 'activo')
        );
        SET h = h + 1;
    END WHILE;

    -- --------------------------------------------------------
    -- 3. HABITACIONES: 10 por hospedaje = 300
    -- --------------------------------------------------------
    SET h = 1;
    WHILE h <= 30 DO
        SET j = 1;
        WHILE j <= 10 DO
            INSERT INTO habitaciones
                (id_hospedaje, numero, tipo, descripcion, capacidad, precio_noche, estado)
            VALUES (
                h,
                CONCAT('H', LPAD(j, 2, '0')),
                CASE MOD(j, 5)
                    WHEN 0 THEN 'Suite' WHEN 1 THEN 'Individual'
                    WHEN 2 THEN 'Doble' WHEN 3 THEN 'Familiar' ELSE 'Deluxe'
                END,
                CONCAT('Habitacion de prueba ', j, ' del hospedaje ', h, '.'),
                CASE MOD(j, 5)
                    WHEN 0 THEN 1 WHEN 1 THEN 2 WHEN 2 THEN 2
                    WHEN 3 THEN 4 ELSE 5
                END,
                18000 + MOD(h * 1873 + j * 6421, 105000),
                IF(j = 10, 'mantenimiento', 'disponible')
            );
            SET j = j + 1;
        END WHILE;
        SET h = h + 1;
    END WHILE;

    -- --------------------------------------------------------
    -- 4. TOURS: 4 por hospedaje = 120
    -- --------------------------------------------------------
    SET h = 1;
    WHILE h <= 30 DO
        SET j = 1;
        WHILE j <= 4 DO
            INSERT INTO tours
                (id_hospedaje, nombre, descripcion, ubicacion,
                 duracion_minutos, precio_persona, edad_minima, estado)
            VALUES (
                h,
                CASE j
                    WHEN 1 THEN CONCAT('Caminata guiada - ', h)
                    WHEN 2 THEN CONCAT('Aventura y naturaleza - ', h)
                    WHEN 3 THEN CONCAT('Experiencia cultural - ', h)
                    ELSE CONCAT('Ruta panoramica - ', h)
                END,
                CASE j
                    WHEN 1 THEN 'Recorrido guiado por senderos y paisajes naturales.'
                    WHEN 2 THEN 'Actividad de aventura con equipo y acompanamiento.'
                    WHEN 3 THEN 'Experiencia para conocer la cultura y gastronomia local.'
                    ELSE 'Visita a miradores y puntos de interes de la zona.'
                END,
                CASE MOD(h, 6)
                    WHEN 0 THEN 'Parque nacional' WHEN 1 THEN 'Reserva natural'
                    WHEN 2 THEN 'Centro historico' WHEN 3 THEN 'Zona montanosa'
                    WHEN 4 THEN 'Costa y playa' ELSE 'Rio y bosque'
                END,
                CASE j WHEN 1 THEN 120 WHEN 2 THEN 180 WHEN 3 THEN 90 ELSE 240 END,
                CASE j WHEN 1 THEN 8500 WHEN 2 THEN 18000 WHEN 3 THEN 12000 ELSE 22000 END
                    + MOD(h * 317, 7000),
                CASE j WHEN 2 THEN 12 WHEN 3 THEN 0 ELSE 6 END,
                IF(j = 4 AND MOD(h + j, 17) = 0, 'inactivo', 'activo')
            );
            SET j = j + 1;
        END WHILE;
        SET h = h + 1;
    END WHILE;

    -- --------------------------------------------------------
    -- 5. SALIDAS: 101 dias x 3 horarios x 120 tours = 36.360
    -- Incluye fechas pasadas, actuales y futuras.
    -- --------------------------------------------------------
    SET t = 1;
    WHILE t <= 120 DO
        SET i = -20;
        WHILE i <= 80 DO
            SET k = 1;
            WHILE k <= 3 DO
                INSERT INTO salidas_tour
                    (id_tour, fecha_hora_inicio, fecha_hora_fin, cupo_total, estado)
                SELECT
                    t,
                    TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL i DAY),
                        CASE k
                            WHEN 1 THEN '08:00:00'
                            WHEN 2 THEN '11:30:00'
                            ELSE '15:00:00'
                        END),
                    DATE_ADD(
                        TIMESTAMP(DATE_ADD(CURDATE(), INTERVAL i DAY),
                            CASE k
                                WHEN 1 THEN '08:00:00'
                                WHEN 2 THEN '11:30:00'
                                ELSE '15:00:00'
                            END),
                        INTERVAL duracion_minutos MINUTE
                    ),
                    12 + MOD(ABS(t * 3 + i + k), 19),
                    CASE
                        WHEN DATE_ADD(CURDATE(), INTERVAL i DAY) < CURDATE() THEN 'finalizada'
                        WHEN MOD(t + i + k, 37) = 0 THEN 'cancelada'
                        ELSE 'programada'
                    END
                FROM tours
                WHERE id_tour = t;
                SET k = k + 1;
            END WHILE;
            SET i = i + 1;
        END WHILE;
        SET t = t + 1;
    END WHILE;

    -- --------------------------------------------------------
    -- 6. RESERVAS DE HOSPEDAJE: 1.000
    -- 270 habitaciones disponibles, ciclos separados por 14 dias.
    -- Evita solapamientos de reservas en una misma habitacion.
    -- --------------------------------------------------------
    SET i = 1;
    WHILE i <= 1000 DO
        SET lote = FLOOR((i - 1) / 270);
        SET id_hab = FLOOR(MOD(i - 1, 270) / 9) * 10
                     + MOD(MOD(i - 1, 270), 9) + 1;

        SELECT capacidad, precio_noche
          INTO capacidad_hab, precio_hab
        FROM habitaciones
        WHERE id_habitacion = id_hab;

        SET entrada = DATE_ADD(
            DATE_ADD(CURDATE(), INTERVAL -10 DAY),
            INTERVAL (lote * 14 + MOD(id_hab, 5)) DAY
        );
        SET noches = 2 + MOD(i, 3);
        SET salida = DATE_ADD(entrada, INTERVAL noches DAY);
        SET personas = 1 + MOD(i, capacidad_hab);

        INSERT INTO reservas_hospedaje
            (id_usuario, id_habitacion, fecha_entrada, fecha_salida,
             cantidad_personas, precio_total, estado, observaciones)
        VALUES (
            4 + MOD(i * 17, 97),
            id_hab,
            entrada,
            salida,
            personas,
            precio_hab * noches,
            CASE
                WHEN salida < CURDATE() THEN 'finalizada'
                WHEN (SELECT estado FROM hospedajes WHERE id_hospedaje = FLOOR((id_hab - 1) / 10) + 1) = 'inactivo' THEN 'cancelada'
                WHEN MOD(i, 11) = 0 THEN 'cancelada'
                ELSE 'confirmada'
            END,
            CONCAT('Reserva ficticia generada para pruebas. Referencia R-', LPAD(i, 4, '0'))
        );

        SET i = i + 1;
    END WHILE;

    -- --------------------------------------------------------
    -- 7. RESERVAS DE TOURS: una por cada reserva de hospedaje
    -- Se elige un tour del mismo hospedaje y una salida dentro
    -- de la estadia. La cantidad no supera el cupo de salida.
    -- --------------------------------------------------------
    INSERT INTO reservas_tour
        (id_reserva_hospedaje, id_salida, cantidad_personas, precio_total, estado)
    SELECT
        rh.id_reserva_hospedaje,
        elegida.id_salida,
        rh.cantidad_personas,
        t.precio_persona * rh.cantidad_personas,
        CASE
            WHEN rh.estado = 'cancelada' THEN 'cancelada'
            WHEN s.estado = 'finalizada' THEN 'completada'
            WHEN s.estado = 'cancelada' THEN 'cancelada'
            ELSE 'reservada'
        END
    FROM reservas_hospedaje rh
    INNER JOIN habitaciones hab
        ON hab.id_habitacion = rh.id_habitacion
    INNER JOIN tours t
        ON t.id_hospedaje = hab.id_hospedaje
       AND t.id_tour = ((hab.id_hospedaje - 1) * 4) + 1
    INNER JOIN (
        SELECT
            rh2.id_reserva_hospedaje,
            MIN(st.id_salida) AS id_salida
        FROM reservas_hospedaje rh2
        INNER JOIN habitaciones hab2
            ON hab2.id_habitacion = rh2.id_habitacion
        INNER JOIN tours t2
            ON t2.id_hospedaje = hab2.id_hospedaje
           AND t2.id_tour = ((hab2.id_hospedaje - 1) * 4) + 1
        INNER JOIN salidas_tour st
            ON st.id_tour = t2.id_tour
           AND DATE(st.fecha_hora_inicio) >= rh2.fecha_entrada
           AND DATE(st.fecha_hora_inicio) < rh2.fecha_salida
        WHERE st.cupo_total >= rh2.cantidad_personas
        GROUP BY rh2.id_reserva_hospedaje
    ) elegida
        ON elegida.id_reserva_hospedaje = rh.id_reserva_hospedaje
    INNER JOIN salidas_tour s
        ON s.id_salida = elegida.id_salida
    WHERE t.estado = 'activo';

END$$

DELIMITER ;

CALL generar_datos_prueba();
DROP PROCEDURE generar_datos_prueba;

COMMIT;

-- ------------------------------------------------------------
-- RESUMEN DE REGISTROS GENERADOS
-- ------------------------------------------------------------
SELECT 'usuarios' AS tabla, COUNT(*) AS registros FROM usuarios
UNION ALL SELECT 'hospedajes', COUNT(*) FROM hospedajes
UNION ALL SELECT 'habitaciones', COUNT(*) FROM habitaciones
UNION ALL SELECT 'reservas_hospedaje', COUNT(*) FROM reservas_hospedaje
UNION ALL SELECT 'tours', COUNT(*) FROM tours
UNION ALL SELECT 'salidas_tour', COUNT(*) FROM salidas_tour
UNION ALL SELECT 'reservas_tour', COUNT(*) FROM reservas_tour;

-- Usuarios de prueba:
-- admin1@demo.cr / password
-- cliente4@demo.cr / password
