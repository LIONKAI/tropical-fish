-- =============================================================
-- Tropical Fish Acuario — Base de datos
-- Sistema web de gestión de inventario, ventas y control de lotes
-- Motor: MySQL 8 / InnoDB / utf8mb4
-- =============================================================

CREATE DATABASE IF NOT EXISTS tropical_fish_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tropical_fish_db;

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS detalle_ventas;
DROP TABLE IF EXISTS ventas;
DROP TABLE IF EXISTS clientes;
DROP TABLE IF EXISTS retiros_lote;
DROP TABLE IF EXISTS tratamientos;
DROP TABLE IF EXISTS lotes_peces;
DROP TABLE IF EXISTS importaciones_csv;
DROP TABLE IF EXISTS detalle_entradas;
DROP TABLE IF EXISTS entradas_mercaderia;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS proveedores;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS sesiones;
DROP TABLE IF EXISTS usuarios;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================
-- Módulo: Control de acceso
-- =============================================================

CREATE TABLE usuarios (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    usuario       VARCHAR(50)  NOT NULL UNIQUE,
    clave_hash    VARCHAR(255) NOT NULL,
    rol           ENUM('administrador','vendedor') NOT NULL DEFAULT 'vendedor',
    activo        TINYINT(1)   NOT NULL DEFAULT 1,
    ultimo_acceso DATETIME     NULL,
    creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

CREATE TABLE sesiones (
    id               VARCHAR(128) NOT NULL PRIMARY KEY,
    usuario_id       INT UNSIGNED NOT NULL,
    ip               VARCHAR(45)  NULL,
    ultima_actividad DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    creado_en        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_sesiones_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE = InnoDB;

-- =============================================================
-- Módulo: Inventario y proveedores
-- =============================================================

CREATE TABLE categorias (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(60) NOT NULL UNIQUE,
    maneja_lotes TINYINT(1)  NOT NULL DEFAULT 0,
    activo       TINYINT(1)  NOT NULL DEFAULT 1
) ENGINE = InnoDB;

CREATE TABLE proveedores (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(100) NOT NULL,
    telefono  VARCHAR(30)  NULL,
    correo    VARCHAR(100) NULL,
    direccion VARCHAR(150) NULL,
    tipo      ENUM('fijo','eventual') NOT NULL DEFAULT 'eventual',
    activo    TINYINT(1) NOT NULL DEFAULT 1,
    creado_en DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

CREATE TABLE productos (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo            VARCHAR(40)  NOT NULL UNIQUE,
    nombre            VARCHAR(120) NOT NULL,
    categoria_id      INT UNSIGNED NOT NULL,
    proveedor_id      INT UNSIGNED NULL,
    unidad            VARCHAR(20)  NOT NULL DEFAULT 'unidad',
    precio_compra     DECIMAL(10,2) NOT NULL DEFAULT 0,
    precio_venta      DECIMAL(10,2) NOT NULL DEFAULT 0,
    stock             INT          NOT NULL DEFAULT 0,
    stock_minimo      INT          NOT NULL DEFAULT 0,
    control_especial  TINYINT(1)   NOT NULL DEFAULT 0,
    nota_control      VARCHAR(150) NULL,
    fecha_vencimiento DATE         NULL,
    activo            TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
        REFERENCES categorias (id) ON DELETE RESTRICT,
    CONSTRAINT fk_productos_proveedor FOREIGN KEY (proveedor_id)
        REFERENCES proveedores (id) ON DELETE RESTRICT,
    CONSTRAINT chk_precios CHECK (precio_compra >= 0 AND precio_venta >= 0),
    CONSTRAINT chk_stock CHECK (stock >= 0)
) ENGINE = InnoDB;

CREATE TABLE entradas_mercaderia (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    proveedor_id  INT UNSIGNED NOT NULL,
    usuario_id    INT UNSIGNED NOT NULL,
    fecha         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nro_documento VARCHAR(40)  NULL,
    observacion   VARCHAR(200) NULL,
    total         DECIMAL(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_entradas_proveedor FOREIGN KEY (proveedor_id)
        REFERENCES proveedores (id) ON DELETE RESTRICT,
    CONSTRAINT fk_entradas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE detalle_entradas (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    entrada_id    INT UNSIGNED NOT NULL,
    producto_id   INT UNSIGNED NOT NULL,
    cantidad      INT          NOT NULL,
    precio_compra DECIMAL(10,2) NOT NULL,
    subtotal      DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_dent_entrada FOREIGN KEY (entrada_id)
        REFERENCES entradas_mercaderia (id) ON DELETE CASCADE,
    CONSTRAINT fk_dent_producto FOREIGN KEY (producto_id)
        REFERENCES productos (id) ON DELETE RESTRICT,
    CONSTRAINT chk_dent_cantidad CHECK (cantidad > 0)
) ENGINE = InnoDB;

CREATE TABLE importaciones_csv (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id         INT UNSIGNED NOT NULL,
    nombre_archivo     VARCHAR(150) NOT NULL,
    filas_insertadas   INT NOT NULL DEFAULT 0,
    filas_actualizadas INT NOT NULL DEFAULT 0,
    filas_error        INT NOT NULL DEFAULT 0,
    fecha              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_importaciones_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

-- =============================================================
-- Módulo: Control de lotes de peces
-- =============================================================

CREATE TABLE lotes_peces (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_lote     VARCHAR(30) NOT NULL UNIQUE,
    producto_id     INT UNSIGNED NOT NULL,
    proveedor_id    INT UNSIGNED NOT NULL,
    usuario_id      INT UNSIGNED NOT NULL,
    fecha_recepcion DATE        NOT NULL,
    cantidad_inicial INT        NOT NULL,
    total_retirado  INT         NOT NULL DEFAULT 0,
    precio_compra   DECIMAL(10,2) NULL,
    ph              DECIMAL(4,2)  NULL,
    temperatura     DECIMAL(5,2)  NULL,
    amoniaco        DECIMAL(8,3)  NULL,
    nitritos        DECIMAL(8,3)  NULL,
    dureza          DECIMAL(8,2)  NULL,
    observaciones   VARCHAR(250)  NULL,
    creado_en       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_lotes_producto FOREIGN KEY (producto_id)
        REFERENCES productos (id) ON DELETE RESTRICT,
    CONSTRAINT fk_lotes_proveedor FOREIGN KEY (proveedor_id)
        REFERENCES proveedores (id) ON DELETE RESTRICT,
    CONSTRAINT fk_lotes_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT chk_lote_cantidad CHECK (cantidad_inicial > 0),
    CONSTRAINT chk_lote_ph CHECK (ph IS NULL OR (ph >= 0 AND ph <= 14))
) ENGINE = InnoDB;

CREATE TABLE tratamientos (
    id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lote_id           INT UNSIGNED NOT NULL,
    usuario_id        INT UNSIGNED NOT NULL,
    fecha_inicio      DATE         NOT NULL,
    fecha_fin         DATE         NULL,
    sintomas          VARCHAR(250) NULL,
    producto_aplicado VARCHAR(120) NOT NULL,
    dosis             VARCHAR(80)  NULL,
    observaciones     VARCHAR(250) NULL,
    creado_en         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_trat_lote FOREIGN KEY (lote_id)
        REFERENCES lotes_peces (id) ON DELETE CASCADE,
    CONSTRAINT fk_trat_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT chk_trat_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE = InnoDB;

CREATE TABLE retiros_lote (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    lote_id     INT UNSIGNED NOT NULL,
    usuario_id  INT UNSIGNED NOT NULL,
    cantidad    INT          NOT NULL,
    observacion VARCHAR(200) NULL,
    fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_retiros_lote FOREIGN KEY (lote_id)
        REFERENCES lotes_peces (id) ON DELETE RESTRICT,
    CONSTRAINT fk_retiros_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT chk_retiro_cantidad CHECK (cantidad > 0)
) ENGINE = InnoDB;

-- =============================================================
-- Módulo: Ventas
-- =============================================================

CREATE TABLE clientes (
    id        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(100) NOT NULL,
    telefono  VARCHAR(30)  NULL,
    creado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

CREATE TABLE ventas (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT UNSIGNED NOT NULL,
    cliente_id  INT UNSIGNED NULL,
    fecha       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    forma_pago  ENUM('efectivo','qr') NOT NULL,
    canal       ENUM('presencial','whatsapp','facebook','tiktok','instagram','otro') NOT NULL DEFAULT 'presencial',
    total       DECIMAL(12,2) NOT NULL DEFAULT 0,
    CONSTRAINT fk_ventas_usuario FOREIGN KEY (usuario_id)
        REFERENCES usuarios (id) ON DELETE RESTRICT,
    CONSTRAINT fk_ventas_cliente FOREIGN KEY (cliente_id)
        REFERENCES clientes (id) ON DELETE RESTRICT
) ENGINE = InnoDB;

CREATE TABLE detalle_ventas (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    venta_id        INT UNSIGNED NOT NULL,
    producto_id     INT UNSIGNED NOT NULL,
    cantidad        INT          NOT NULL,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detventa_venta FOREIGN KEY (venta_id)
        REFERENCES ventas (id) ON DELETE CASCADE,
    CONSTRAINT fk_detventa_producto FOREIGN KEY (producto_id)
        REFERENCES productos (id) ON DELETE RESTRICT,
    CONSTRAINT chk_detventa_cantidad CHECK (cantidad > 0)
) ENGINE = InnoDB;

-- =============================================================
-- Disparadores (reglas de negocio a nivel de base de datos)
-- =============================================================

DELIMITER $$

-- Impide registrar peces como entrada de mercadería (deben ir como lote)
CREATE TRIGGER trg_dent_bi BEFORE INSERT ON detalle_entradas
FOR EACH ROW
BEGIN
    DECLARE v_lotes TINYINT;
    SELECT c.maneja_lotes INTO v_lotes
      FROM productos p JOIN categorias c ON c.id = p.categoria_id
     WHERE p.id = NEW.producto_id;
    IF v_lotes = 1 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Los peces no se registran como entrada de mercadería: regístrelos como lote.';
    END IF;
END$$

-- Suma la cantidad al stock y actualiza el precio de compra y el total de la entrada
CREATE TRIGGER trg_dent_ai AFTER INSERT ON detalle_entradas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock = stock + NEW.cantidad,
           precio_compra = NEW.precio_compra
     WHERE id = NEW.producto_id;
    UPDATE entradas_mercaderia
       SET total = total + NEW.subtotal
     WHERE id = NEW.entrada_id;
END$$

-- Verifica que el producto pertenezca a una categoría manejada por lotes
CREATE TRIGGER trg_lote_bi BEFORE INSERT ON lotes_peces
FOR EACH ROW
BEGIN
    DECLARE v_lotes TINYINT;
    SELECT c.maneja_lotes INTO v_lotes
      FROM productos p JOIN categorias c ON c.id = p.categoria_id
     WHERE p.id = NEW.producto_id;
    IF v_lotes IS NULL OR v_lotes = 0 THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Solo se pueden registrar lotes de productos de la categoría Peces.';
    END IF;
    IF NEW.ph IS NOT NULL AND (NEW.ph < 0 OR NEW.ph > 14) THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'El pH debe estar en el rango de 0 a 14.';
    END IF;
END$$

-- Suma la cantidad inicial del lote al stock del producto
CREATE TRIGGER trg_lote_ai AFTER INSERT ON lotes_peces
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock = stock + NEW.cantidad_inicial,
           precio_compra = IFNULL(NEW.precio_compra, precio_compra)
     WHERE id = NEW.producto_id;
END$$

-- Impide retirar más unidades de las disponibles en el lote o en el stock
CREATE TRIGGER trg_retiro_bi BEFORE INSERT ON retiros_lote
FOR EACH ROW
BEGIN
    DECLARE v_disponible INT;
    DECLARE v_stock INT;
    SELECT cantidad_inicial - total_retirado INTO v_disponible
      FROM lotes_peces WHERE id = NEW.lote_id;
    SELECT stock INTO v_stock
      FROM productos p JOIN lotes_peces l ON l.producto_id = p.id
     WHERE l.id = NEW.lote_id;
    IF v_disponible IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El lote indicado no existe.';
    END IF;
    IF NEW.cantidad > v_disponible THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No se pueden retirar más unidades de las disponibles en el lote.';
    END IF;
    IF NEW.cantidad > v_stock THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No hay stock suficiente para registrar el retiro.';
    END IF;
END$$

-- Acumula el total retirado del lote y descuenta el stock del producto
CREATE TRIGGER trg_retiro_ai AFTER INSERT ON retiros_lote
FOR EACH ROW
BEGIN
    UPDATE lotes_peces
       SET total_retirado = total_retirado + NEW.cantidad
     WHERE id = NEW.lote_id;
    UPDATE productos p
      JOIN lotes_peces l ON l.producto_id = p.id
       SET p.stock = p.stock - NEW.cantidad
     WHERE l.id = NEW.lote_id;
END$$

-- Verifica que exista stock suficiente antes de registrar el detalle
CREATE TRIGGER trg_detventa_bi BEFORE INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    DECLARE v_stock INT;
    SELECT stock INTO v_stock FROM productos WHERE id = NEW.producto_id;
    IF v_stock IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El producto indicado no existe.';
    END IF;
    IF NEW.cantidad > v_stock THEN
        SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'No hay stock suficiente para completar la venta.';
    END IF;
END$$

-- Descuenta el stock y acumula el total de la venta
CREATE TRIGGER trg_detventa_ai AFTER INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock = stock - NEW.cantidad
     WHERE id = NEW.producto_id;
    UPDATE ventas
       SET total = total + NEW.subtotal
     WHERE id = NEW.venta_id;
END$$

DELIMITER ;

-- =============================================================
-- Vistas para reportes
-- =============================================================

CREATE OR REPLACE VIEW v_stock_critico AS
SELECT p.id, p.codigo, p.nombre, c.nombre AS categoria,
       p.stock, p.stock_minimo,
       pr.nombre AS proveedor, pr.telefono AS telefono_proveedor
  FROM productos p
  JOIN categorias c  ON c.id = p.categoria_id
  LEFT JOIN proveedores pr ON pr.id = p.proveedor_id
 WHERE p.activo = 1 AND p.stock <= p.stock_minimo
 ORDER BY p.stock ASC, p.nombre;

CREATE OR REPLACE VIEW v_productos_mas_vendidos AS
SELECT p.id, p.codigo, p.nombre, c.nombre AS categoria,
       SUM(dv.cantidad)              AS unidades_vendidas,
       COUNT(DISTINCT dv.venta_id)   AS numero_ventas,
       SUM(dv.subtotal)              AS monto_total
  FROM detalle_ventas dv
  JOIN productos p  ON p.id = dv.producto_id
  JOIN categorias c ON c.id = p.categoria_id
 GROUP BY p.id, p.codigo, p.nombre, c.nombre
 ORDER BY unidades_vendidas DESC;

CREATE OR REPLACE VIEW v_historial_ventas AS
SELECT v.id, v.fecha,
       DATE(v.fecha)      AS dia,
       YEARWEEK(v.fecha,1) AS semana,
       DATE_FORMAT(v.fecha,'%Y-%m') AS mes,
       u.nombre  AS usuario,
       cl.nombre AS cliente,
       v.forma_pago, v.canal, v.total
  FROM ventas v
  JOIN usuarios u  ON u.id = v.usuario_id
  LEFT JOIN clientes cl ON cl.id = v.cliente_id;

CREATE OR REPLACE VIEW v_retiros_por_lote AS
SELECT l.id, l.codigo_lote, p.nombre AS producto, pr.nombre AS proveedor,
       l.fecha_recepcion, l.cantidad_inicial, l.total_retirado,
       ROUND(l.total_retirado * 100 / l.cantidad_inicial, 1) AS porcentaje_retirado,
       (SELECT COUNT(*) FROM retiros_lote r WHERE r.lote_id = l.id) AS numero_retiros
  FROM lotes_peces l
  JOIN productos p   ON p.id = l.producto_id
  JOIN proveedores pr ON pr.id = l.proveedor_id
 ORDER BY l.fecha_recepcion DESC;

CREATE OR REPLACE VIEW v_productos_control_especial AS
SELECT p.id, p.codigo, p.nombre, c.nombre AS categoria,
       p.stock, p.nota_control, p.fecha_vencimiento
  FROM productos p
  JOIN categorias c ON c.id = p.categoria_id
 WHERE p.control_especial = 1 AND p.activo = 1
 ORDER BY p.fecha_vencimiento;

-- =============================================================
-- Datos iniciales
-- =============================================================

INSERT INTO categorias (nombre, maneja_lotes) VALUES
    ('Peces',        1),
    ('Accesorios',   0),
    ('Alimentos',    0),
    ('Medicamentos', 0),
    ('Reactivos',    0);

-- Usuario administrador inicial: usuario "admin", contraseña "admin123"
INSERT INTO usuarios (nombre, usuario, clave_hash, rol) VALUES
    ('Administrador', 'admin',
     '$2y$10$sWb0oxQea2QDlxWlrLf8CebBCERc0YXgW5btQu.QKJYbHOMkkF5Ty',
     'administrador');
