-- ============================================================
--  Proyecto : Sistema web de gestión de inventario, ventas y
--             control de lotes — Tropical Fish Acuario (Cochabamba)
--  Carrera  : Ingeniería de Sistemas | Unifranz
--  Autores  : Rolando Gutierrez · Pablo Bueno · Lisbeth Valencia
--  Base     : tropical_fish_db  (versión 3.0)
--  Motor    : MySQL 8.0.16 o superior (InnoDB, utf8mb4)
--  Fecha    : 12/11/2026
-- ------------------------------------------------------------
--  CAMBIOS RESPECTO A LA VERSIÓN 2.0  (retroalimentación del docente)
--
--  1. CÓDIGO ÚNICO EN TODO REGISTRO IDENTIFICABLE
--     - Cada entidad tiene un código legible y único, además de su id:
--         usuarios USR-0001 · categorias CAT-001 · proveedores PRV-0001
--         productos (manual o PRD-00001) · clientes CLI-00001
--         entradas ENT-00001 · importaciones IMP-00001
--         lotes L-AAAA-001 · tratamientos TRT-00001 · retiros RET-00001
--         ventas VEN-00001
--     - Si el código llega vacío, se genera automáticamente con la
--       tabla `secuencias` y el procedimiento sp_generar_codigo.
--     - Documentos de identidad únicos: usuarios.ci, clientes.ci_nit,
--       proveedores.nit (opcionales, pero no se pueden repetir).
--     - Detalles sin líneas duplicadas: UNIQUE (cabecera, producto).
--
--  2. CRUD COMPLETO (crear, consultar, editar, eliminar)
--     - Catálogos (usuarios, categorías, proveedores, productos,
--       clientes): eliminación lógica con `activo`. La eliminación
--       física solo procede si el registro no tiene dependencias
--       (ON DELETE RESTRICT, RNF-10).
--     - Ventas y entradas: no se borran, se ANULAN (estado, motivo,
--       usuario y fecha). Al anular se revierte el stock.
--     - Líneas de venta/entrada, lotes y retiros: se pueden editar o
--       eliminar y el stock se ajusta automáticamente por diferencia.
--     - No se puede desactivar ni borrar al último administrador.
--
--  3. OTROS AJUSTES
--     - Fechas de auditoría `actualizado_en` en las tablas principales.
--     - entradas_mercaderia.total y detalle_entradas.subtotal.
--     - sesiones.fin (cierre de sesión) para el registro de sesiones.
--     - lotes_peces.estado (activo / cerrado) y tratamientos con
--       producto del catálogo o texto libre.
--     - Las vistas de reportes excluyen ventas anuladas y muestran
--       los códigos.
-- ============================================================

DROP DATABASE IF EXISTS tropical_fish_db;
CREATE DATABASE tropical_fish_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE tropical_fish_db;

-- ============================================================
-- 0. GENERADOR DE CÓDIGOS
-- ============================================================

-- Último correlativo usado por cada tipo de registro.
CREATE TABLE secuencias (
    clave   VARCHAR(30) NOT NULL,
    ultimo  INT         NOT NULL DEFAULT 0,
    PRIMARY KEY (clave)
) ENGINE=InnoDB;

DELIMITER $$

-- Devuelve el siguiente código: prefijo + guion + correlativo con ceros.
-- Ej.: CALL sp_generar_codigo('PRV', 'PRV', 4, @c)  ->  PRV-0001
CREATE PROCEDURE sp_generar_codigo(
    IN  p_clave   VARCHAR(30),
    IN  p_prefijo VARCHAR(20),
    IN  p_ancho   INT,
    OUT p_codigo  VARCHAR(30))
BEGIN
    DECLARE v_num INT;
    INSERT IGNORE INTO secuencias (clave, ultimo) VALUES (p_clave, 0);
    UPDATE secuencias SET ultimo = ultimo + 1 WHERE clave = p_clave;
    SELECT ultimo INTO v_num FROM secuencias WHERE clave = p_clave;
    SET p_codigo = CONCAT(p_prefijo, '-', LPAD(v_num, p_ancho, '0'));
END$$

DELIMITER ;

-- ============================================================
-- 1. CONTROL DE ACCESO
-- ============================================================

-- ------------------------------------------------------------
-- Tabla: usuarios (RF-20, RNF-07)
-- La contraseña se guarda como hash bcrypt (password_hash de PHP).
-- ------------------------------------------------------------
CREATE TABLE usuarios (
    id_usuario        INT          NOT NULL AUTO_INCREMENT,
    codigo            VARCHAR(20)  NOT NULL,
    ci                VARCHAR(20)  NULL,
    nombre_completo   VARCHAR(150) NOT NULL,
    telefono          VARCHAR(20)  NULL,
    usuario           VARCHAR(50)  NOT NULL,
    password_hash     VARCHAR(255) NOT NULL,
    rol               ENUM('administrador','vendedor') NOT NULL DEFAULT 'vendedor',
    activo            TINYINT(1)   NOT NULL DEFAULT 1,
    intentos_fallidos TINYINT      NOT NULL DEFAULT 0,
    bloqueado_hasta   DATETIME     NULL,
    ultimo_acceso     DATETIME     NULL,
    fecha_creacion    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_usuario),
    UNIQUE KEY uq_usuario_codigo (codigo),
    UNIQUE KEY uq_usuario_usuario (usuario),
    UNIQUE KEY uq_usuario_ci (ci)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: sesiones (RNF-08)
-- ------------------------------------------------------------
CREATE TABLE sesiones (
    id_sesion         VARCHAR(128) NOT NULL,
    id_usuario        INT          NOT NULL,
    ip                VARCHAR(45),
    user_agent        VARCHAR(255),
    inicio            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultima_actividad  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fin               DATETIME     NULL,
    activa            TINYINT(1)   NOT NULL DEFAULT 1,
    PRIMARY KEY (id_sesion),
    KEY idx_sesion_usuario (id_usuario, activa),
    CONSTRAINT fk_sesion_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 2. INVENTARIO Y PROVEEDORES
-- ============================================================

-- ------------------------------------------------------------
-- Tabla: categorias
-- maneja_lotes = 1: los productos (peces) ingresan mediante lotes.
-- ------------------------------------------------------------
CREATE TABLE categorias (
    id_categoria   INT          NOT NULL AUTO_INCREMENT,
    codigo         VARCHAR(20)  NOT NULL,
    nombre         VARCHAR(100) NOT NULL,
    descripcion    TEXT,
    maneja_lotes   TINYINT(1)   NOT NULL DEFAULT 0,
    activo         TINYINT(1)   NOT NULL DEFAULT 1,
    creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_categoria),
    UNIQUE KEY uq_categoria_codigo (codigo),
    UNIQUE KEY uq_categoria_nombre (nombre)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: proveedores (RF-04)
-- ------------------------------------------------------------
CREATE TABLE proveedores (
    id_proveedor   INT          NOT NULL AUTO_INCREMENT,
    codigo         VARCHAR(20)  NOT NULL,
    nit            VARCHAR(20)  NULL,
    nombre         VARCHAR(150) NOT NULL,
    contacto       VARCHAR(150) NULL,
    telefono       VARCHAR(20),
    email          VARCHAR(100),
    direccion      VARCHAR(200),
    tipo           ENUM('fijo','eventual') NOT NULL DEFAULT 'fijo',
    activo         TINYINT(1)   NOT NULL DEFAULT 1,
    fecha_registro DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_proveedor),
    UNIQUE KEY uq_proveedor_codigo (codigo),
    UNIQUE KEY uq_proveedor_nit (nit),
    KEY idx_proveedor_nombre (nombre)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: productos (RF-01, RF-02, RF-05, RF-07)
-- El código se puede escribir (ej. PEZ-001, útil para el CSV) o
-- dejar vacío para que se genere PRD-00001.
-- ------------------------------------------------------------
CREATE TABLE productos (
    id_producto        INT            NOT NULL AUTO_INCREMENT,
    codigo             VARCHAR(30)    NOT NULL,
    id_categoria       INT            NOT NULL,
    id_proveedor       INT            NULL,
    nombre             VARCHAR(150)   NOT NULL,
    descripcion        TEXT,
    precio_compra      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    precio_venta       DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    stock_actual       INT            NOT NULL DEFAULT 0,
    stock_minimo       INT            NOT NULL DEFAULT 5,
    unidad             VARCHAR(30)    NOT NULL DEFAULT 'unidad',
    control_especial   TINYINT(1)     NOT NULL DEFAULT 0,
    nota_control       VARCHAR(200)   NULL,
    fecha_vencimiento  DATE           NULL,
    activo             TINYINT(1)     NOT NULL DEFAULT 1,
    fecha_registro     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en     DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_producto),
    UNIQUE KEY uq_producto_codigo (codigo),
    KEY idx_producto_nombre (nombre),
    CONSTRAINT chk_prod_precios CHECK (precio_compra >= 0 AND precio_venta >= 0),
    CONSTRAINT chk_prod_stock   CHECK (stock_actual >= 0 AND stock_minimo >= 0),
    CONSTRAINT fk_prod_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias(id_categoria) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_prod_proveedor FOREIGN KEY (id_proveedor)
        REFERENCES proveedores(id_proveedor) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: entradas_mercaderia (RF-06)
-- Cabecera de cada ingreso (no peces). Se anula, no se borra.
-- ------------------------------------------------------------
CREATE TABLE entradas_mercaderia (
    id_entrada        INT           NOT NULL AUTO_INCREMENT,
    codigo            VARCHAR(20)   NOT NULL,
    id_proveedor      INT           NOT NULL,
    id_usuario        INT           NOT NULL,
    fecha_entrada     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    nro_documento     VARCHAR(30),
    total             DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    observaciones     TEXT,
    estado            ENUM('registrada','anulada') NOT NULL DEFAULT 'registrada',
    motivo_anulacion  VARCHAR(255)  NULL,
    id_usuario_anula  INT           NULL,
    fecha_anulacion   DATETIME      NULL,
    actualizado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_entrada),
    UNIQUE KEY uq_entrada_codigo (codigo),
    UNIQUE KEY uq_entrada_documento (id_proveedor, nro_documento),
    CONSTRAINT fk_ent_proveedor FOREIGN KEY (id_proveedor)
        REFERENCES proveedores(id_proveedor) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ent_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_ent_usuario_anula FOREIGN KEY (id_usuario_anula)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: detalle_entradas (RF-06)
-- ------------------------------------------------------------
CREATE TABLE detalle_entradas (
    id_detalle_entrada INT           NOT NULL AUTO_INCREMENT,
    id_entrada         INT           NOT NULL,
    id_producto        INT           NOT NULL,
    cantidad           INT           NOT NULL,
    precio_compra      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    subtotal           DECIMAL(12,2) GENERATED ALWAYS AS (cantidad * precio_compra) STORED,
    PRIMARY KEY (id_detalle_entrada),
    UNIQUE KEY uq_dent_linea (id_entrada, id_producto),
    CONSTRAINT chk_dent_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_dent_precio   CHECK (precio_compra >= 0),
    CONSTRAINT fk_dent_entrada FOREIGN KEY (id_entrada)
        REFERENCES entradas_mercaderia(id_entrada) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_dent_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: importaciones_csv (RF-03)
-- ------------------------------------------------------------
CREATE TABLE importaciones_csv (
    id_importacion     INT          NOT NULL AUTO_INCREMENT,
    codigo             VARCHAR(20)  NOT NULL,
    id_usuario         INT          NOT NULL,
    nombre_archivo     VARCHAR(200) NOT NULL,
    fecha              DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    filas_procesadas   INT          NOT NULL DEFAULT 0,
    filas_insertadas   INT          NOT NULL DEFAULT 0,
    filas_actualizadas INT          NOT NULL DEFAULT 0,
    filas_con_error    INT          NOT NULL DEFAULT 0,
    detalle_errores    TEXT,
    PRIMARY KEY (id_importacion),
    UNIQUE KEY uq_importacion_codigo (codigo),
    CONSTRAINT fk_imp_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 3. CONTROL DE LOTES DE PECES
-- ============================================================

-- ------------------------------------------------------------
-- Tabla: lotes_peces (RF-13, RF-14, RF-19)
-- ------------------------------------------------------------
CREATE TABLE lotes_peces (
    id_lote            INT           NOT NULL AUTO_INCREMENT,
    codigo_lote        VARCHAR(30)   NOT NULL,
    id_producto        INT           NOT NULL,
    id_proveedor       INT           NOT NULL,
    id_usuario         INT           NOT NULL,
    fecha_recepcion    DATE          NOT NULL,
    cantidad_inicial   INT           NOT NULL,
    cantidad_retirada  INT           NOT NULL DEFAULT 0,
    precio_compra      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    ph_agua            DECIMAL(4,2)  NULL,
    temperatura_c      DECIMAL(4,1)  NULL,
    amoniaco_ppm       DECIMAL(5,2)  NULL,
    nitritos_ppm       DECIMAL(5,2)  NULL,
    dureza_gh          DECIMAL(5,2)  NULL,
    observaciones      TEXT,
    estado             ENUM('activo','cerrado') NOT NULL DEFAULT 'activo',
    actualizado_en     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_lote),
    UNIQUE KEY uq_codigo_lote (codigo_lote),
    CONSTRAINT chk_lote_cantidad CHECK (cantidad_inicial > 0 AND cantidad_retirada >= 0
                                        AND cantidad_retirada <= cantidad_inicial),
    CONSTRAINT chk_lote_ph       CHECK (ph_agua IS NULL OR (ph_agua >= 0 AND ph_agua <= 14)),
    CONSTRAINT fk_lote_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lote_proveedor FOREIGN KEY (id_proveedor)
        REFERENCES proveedores(id_proveedor) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_lote_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: tratamientos (RF-15)
-- Producto del catálogo (id_producto) o texto libre.
-- ------------------------------------------------------------
CREATE TABLE tratamientos (
    id_tratamiento     INT          NOT NULL AUTO_INCREMENT,
    codigo             VARCHAR(20)  NOT NULL,
    id_lote            INT          NOT NULL,
    id_producto        INT          NULL,
    producto_aplicado  VARCHAR(150) NULL,
    id_usuario         INT          NOT NULL,
    fecha_inicio       DATE         NOT NULL,
    fecha_fin          DATE         NULL,
    sintomas           VARCHAR(255),
    dosis              VARCHAR(100),
    observaciones      TEXT,
    actualizado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_tratamiento),
    UNIQUE KEY uq_tratamiento_codigo (codigo),
    CONSTRAINT chk_trat_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio),
    CONSTRAINT fk_trat_lote FOREIGN KEY (id_lote)
        REFERENCES lotes_peces(id_lote) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_trat_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_trat_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: retiros_lote (RF-16)
-- Unidades retiradas de un lote, independientemente del motivo.
-- ------------------------------------------------------------
CREATE TABLE retiros_lote (
    id_retiro      INT          NOT NULL AUTO_INCREMENT,
    codigo         VARCHAR(20)  NOT NULL,
    id_lote        INT          NOT NULL,
    id_usuario     INT          NOT NULL,
    fecha_retiro   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    cantidad       INT          NOT NULL,
    observaciones  VARCHAR(255),
    actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_retiro),
    UNIQUE KEY uq_retiro_codigo (codigo),
    CONSTRAINT chk_retiro_cantidad CHECK (cantidad > 0),
    CONSTRAINT fk_retiro_lote FOREIGN KEY (id_lote)
        REFERENCES lotes_peces(id_lote) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_retiro_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 4. VENTAS
-- ============================================================

-- ------------------------------------------------------------
-- Tabla: clientes (RF-10)
-- codigo: generado (CLI-00001). ci_nit: carnet o NIT, opcional y único.
-- ------------------------------------------------------------
CREATE TABLE clientes (
    id_cliente     INT          NOT NULL AUTO_INCREMENT,
    codigo         VARCHAR(20)  NOT NULL,
    ci_nit         VARCHAR(20)  NULL,
    nombre         VARCHAR(150) NOT NULL,
    telefono       VARCHAR(20),
    email          VARCHAR(100),
    activo         TINYINT(1)   NOT NULL DEFAULT 1,
    fecha_registro DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    actualizado_en DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_cliente),
    UNIQUE KEY uq_cliente_codigo (codigo),
    UNIQUE KEY uq_cliente_ci_nit (ci_nit),
    KEY idx_cliente_nombre (nombre)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: ventas (RF-08, RF-09, RF-10, RF-12)
-- codigo = número de comprobante (VEN-00001). Se anula, no se borra.
-- ------------------------------------------------------------
CREATE TABLE ventas (
    id_venta          INT           NOT NULL AUTO_INCREMENT,
    codigo            VARCHAR(20)   NOT NULL,
    id_cliente        INT           NULL,
    id_usuario        INT           NOT NULL,
    fecha_venta       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total             DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    forma_pago        ENUM('efectivo','qr') NOT NULL DEFAULT 'efectivo',
    canal             ENUM('presencial','whatsapp','facebook','tiktok','instagram','otro')
                      NOT NULL DEFAULT 'presencial',
    observaciones     VARCHAR(255),
    estado            ENUM('registrada','anulada') NOT NULL DEFAULT 'registrada',
    motivo_anulacion  VARCHAR(255)  NULL,
    id_usuario_anula  INT           NULL,
    fecha_anulacion   DATETIME      NULL,
    actualizado_en    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id_venta),
    UNIQUE KEY uq_venta_codigo (codigo),
    KEY idx_venta_fecha (fecha_venta),
    CONSTRAINT fk_venta_cliente FOREIGN KEY (id_cliente)
        REFERENCES clientes(id_cliente) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_venta_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_venta_usuario_anula FOREIGN KEY (id_usuario_anula)
        REFERENCES usuarios(id_usuario) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- Tabla: detalle_ventas (RF-11)
-- ------------------------------------------------------------
CREATE TABLE detalle_ventas (
    id_detalle      INT           NOT NULL AUTO_INCREMENT,
    id_venta        INT           NOT NULL,
    id_producto     INT           NOT NULL,
    cantidad        INT           NOT NULL DEFAULT 1,
    precio_unitario DECIMAL(10,2) NOT NULL,
    subtotal        DECIMAL(10,2) GENERATED ALWAYS AS (cantidad * precio_unitario) STORED,
    PRIMARY KEY (id_detalle),
    UNIQUE KEY uq_det_linea (id_venta, id_producto),
    CONSTRAINT chk_det_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_det_precio   CHECK (precio_unitario >= 0),
    CONSTRAINT fk_det_venta    FOREIGN KEY (id_venta)
        REFERENCES ventas(id_venta) ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_det_producto FOREIGN KEY (id_producto)
        REFERENCES productos(id_producto) ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================
-- 5. DISPARADORES
-- ============================================================
DELIMITER $$

-- ------------------------------------------------------------
-- 5.1 Códigos automáticos (si el código llega vacío)
-- ------------------------------------------------------------
CREATE TRIGGER trg_usuarios_bi BEFORE INSERT ON usuarios
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('USR', 'USR', 4, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_categorias_bi BEFORE INSERT ON categorias
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('CAT', 'CAT', 3, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_proveedores_bi BEFORE INSERT ON proveedores
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('PRV', 'PRV', 4, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_productos_bi BEFORE INSERT ON productos
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('PRD', 'PRD', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_clientes_bi BEFORE INSERT ON clientes
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('CLI', 'CLI', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_importaciones_bi BEFORE INSERT ON importaciones_csv
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('IMP', 'IMP', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_tratamientos_bi BEFORE INSERT ON tratamientos
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('TRT', 'TRT', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
    IF NEW.id_producto IS NULL AND (NEW.producto_aplicado IS NULL OR NEW.producto_aplicado = '') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Indique el producto aplicado en el tratamiento.';
    END IF;
END$$

-- ------------------------------------------------------------
-- 5.2 Usuarios: siempre debe quedar un administrador activo
-- ------------------------------------------------------------
CREATE TRIGGER trg_usuarios_bu BEFORE UPDATE ON usuarios
FOR EACH ROW
BEGIN
    IF OLD.rol = 'administrador' AND OLD.activo = 1
       AND (NEW.rol <> 'administrador' OR NEW.activo = 0)
       AND (SELECT COUNT(*) FROM usuarios
             WHERE rol = 'administrador' AND activo = 1
               AND id_usuario <> OLD.id_usuario) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede desactivar ni cambiar el rol del último administrador activo.';
    END IF;
END$$

CREATE TRIGGER trg_usuarios_bd BEFORE DELETE ON usuarios
FOR EACH ROW
BEGIN
    IF OLD.rol = 'administrador'
       AND (SELECT COUNT(*) FROM usuarios
             WHERE rol = 'administrador' AND activo = 1
               AND id_usuario <> OLD.id_usuario) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede eliminar al último administrador activo.';
    END IF;
END$$

-- ------------------------------------------------------------
-- 5.3 Entradas de mercadería (RF-06)
-- ------------------------------------------------------------
CREATE TRIGGER trg_entradas_bi BEFORE INSERT ON entradas_mercaderia
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('ENT', 'ENT', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
    SET NEW.total = 0, NEW.estado = 'registrada';
END$$

-- Una entrada anulada no se modifica. Al anular, se valida que el
-- stock alcance para revertir todas sus líneas.
CREATE TRIGGER trg_entradas_bu BEFORE UPDATE ON entradas_mercaderia
FOR EACH ROW
BEGIN
    IF OLD.estado = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entrada está anulada y ya no se puede modificar.';
    END IF;
    IF NEW.estado = 'anulada' THEN
        IF NEW.motivo_anulacion IS NULL OR NEW.motivo_anulacion = '' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Indique el motivo de la anulación.';
        END IF;
        IF EXISTS (SELECT 1 FROM detalle_entradas d
                     JOIN productos p ON p.id_producto = d.id_producto
                    WHERE d.id_entrada = OLD.id_entrada
                      AND p.stock_actual < d.cantidad) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'No se puede anular: parte de la mercadería ya fue vendida.';
        END IF;
        SET NEW.fecha_anulacion = NOW();
    END IF;
END$$

CREATE TRIGGER trg_entradas_au AFTER UPDATE ON entradas_mercaderia
FOR EACH ROW
BEGIN
    IF OLD.estado = 'registrada' AND NEW.estado = 'anulada' THEN
        UPDATE productos p
          JOIN detalle_entradas d ON d.id_producto = p.id_producto
           SET p.stock_actual = p.stock_actual - d.cantidad
         WHERE d.id_entrada = NEW.id_entrada;
    END IF;
END$$

-- Solo productos que no se manejan por lotes, y en entradas vigentes
CREATE TRIGGER trg_dent_bi BEFORE INSERT ON detalle_entradas
FOR EACH ROW
BEGIN
    DECLARE v_lotes TINYINT DEFAULT 0;
    IF (SELECT estado FROM entradas_mercaderia WHERE id_entrada = NEW.id_entrada) = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se pueden agregar productos a una entrada anulada.';
    END IF;
    SELECT c.maneja_lotes INTO v_lotes
      FROM productos p JOIN categorias c ON c.id_categoria = p.id_categoria
     WHERE p.id_producto = NEW.id_producto;
    IF v_lotes = 1 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Los peces se registran mediante el módulo de lotes, no como entrada de mercadería.';
    END IF;
END$$

CREATE TRIGGER trg_dent_ai AFTER INSERT ON detalle_entradas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual  = stock_actual + NEW.cantidad,
           precio_compra = IF(NEW.precio_compra > 0, NEW.precio_compra, precio_compra)
     WHERE id_producto = NEW.id_producto;
    UPDATE entradas_mercaderia
       SET total = total + NEW.subtotal
     WHERE id_entrada = NEW.id_entrada;
END$$

-- Editar una línea: ajusta el stock por la diferencia
CREATE TRIGGER trg_dent_bu BEFORE UPDATE ON detalle_entradas
FOR EACH ROW
BEGIN
    IF (SELECT estado FROM entradas_mercaderia WHERE id_entrada = OLD.id_entrada) = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entrada está anulada y ya no se puede modificar.';
    END IF;
    IF NEW.id_producto <> OLD.id_producto OR NEW.id_entrada <> OLD.id_entrada THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Para cambiar de producto elimine la línea y agregue una nueva.';
    END IF;
    IF NEW.cantidad < OLD.cantidad AND
       (SELECT stock_actual FROM productos WHERE id_producto = OLD.id_producto)
         < OLD.cantidad - NEW.cantidad THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede reducir la cantidad: esas unidades ya fueron vendidas.';
    END IF;
END$$

CREATE TRIGGER trg_dent_au AFTER UPDATE ON detalle_entradas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual = stock_actual + (NEW.cantidad - OLD.cantidad)
     WHERE id_producto = NEW.id_producto;
    UPDATE entradas_mercaderia
       SET total = total + (NEW.subtotal - OLD.subtotal)
     WHERE id_entrada = NEW.id_entrada;
END$$

-- Eliminar una línea: descuenta lo que había ingresado
CREATE TRIGGER trg_dent_bd BEFORE DELETE ON detalle_entradas
FOR EACH ROW
BEGIN
    IF (SELECT estado FROM entradas_mercaderia WHERE id_entrada = OLD.id_entrada) = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entrada está anulada y ya no se puede modificar.';
    END IF;
    IF (SELECT stock_actual FROM productos WHERE id_producto = OLD.id_producto) < OLD.cantidad THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede eliminar la línea: esas unidades ya fueron vendidas.';
    END IF;
END$$

CREATE TRIGGER trg_dent_ad AFTER DELETE ON detalle_entradas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual = stock_actual - OLD.cantidad
     WHERE id_producto = OLD.id_producto;
    UPDATE entradas_mercaderia
       SET total = total - OLD.subtotal
     WHERE id_entrada = OLD.id_entrada;
END$$

-- ------------------------------------------------------------
-- 5.4 Lotes de peces (RF-13)
-- ------------------------------------------------------------
CREATE TRIGGER trg_lote_bi BEFORE INSERT ON lotes_peces
FOR EACH ROW
BEGIN
    DECLARE v_lotes TINYINT DEFAULT 0;
    DECLARE v_cod   VARCHAR(30);
    SELECT c.maneja_lotes INTO v_lotes
      FROM productos p JOIN categorias c ON c.id_categoria = p.id_categoria
     WHERE p.id_producto = NEW.id_producto;
    IF v_lotes = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se pueden registrar lotes de productos de la categoría Peces.';
    END IF;
    IF NEW.codigo_lote IS NULL OR NEW.codigo_lote = '' THEN
        CALL sp_generar_codigo(CONCAT('LOTE-', YEAR(NEW.fecha_recepcion)),
                               CONCAT('L-', YEAR(NEW.fecha_recepcion)), 3, v_cod);
        SET NEW.codigo_lote = v_cod;
    END IF;
    SET NEW.cantidad_retirada = 0;
END$$

CREATE TRIGGER trg_lote_ai AFTER INSERT ON lotes_peces
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual  = stock_actual + NEW.cantidad_inicial,
           precio_compra = IF(NEW.precio_compra > 0, NEW.precio_compra, precio_compra)
     WHERE id_producto = NEW.id_producto;
END$$

-- Editar lote: no cambia la especie; la cantidad inicial ajusta el stock
CREATE TRIGGER trg_lote_bu BEFORE UPDATE ON lotes_peces
FOR EACH ROW
BEGIN
    IF NEW.id_producto <> OLD.id_producto THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede cambiar la especie de un lote registrado.';
    END IF;
    IF NEW.cantidad_inicial < OLD.cantidad_inicial AND
       (SELECT stock_actual FROM productos WHERE id_producto = OLD.id_producto)
         < OLD.cantidad_inicial - NEW.cantidad_inicial THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede reducir la cantidad inicial: no hay stock suficiente.';
    END IF;
END$$

CREATE TRIGGER trg_lote_au AFTER UPDATE ON lotes_peces
FOR EACH ROW
BEGIN
    IF NEW.cantidad_inicial <> OLD.cantidad_inicial THEN
        UPDATE productos
           SET stock_actual = stock_actual + (NEW.cantidad_inicial - OLD.cantidad_inicial)
         WHERE id_producto = NEW.id_producto;
    END IF;
END$$

-- Eliminar lote: solo sin retiros ni tratamientos (lo impide la FK)
-- y si sus unidades siguen en stock.
CREATE TRIGGER trg_lote_bd BEFORE DELETE ON lotes_peces
FOR EACH ROW
BEGIN
    IF (SELECT stock_actual FROM productos WHERE id_producto = OLD.id_producto)
         < OLD.cantidad_inicial - OLD.cantidad_retirada THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede eliminar el lote: parte de sus peces ya fueron vendidos.';
    END IF;
END$$

CREATE TRIGGER trg_lote_ad AFTER DELETE ON lotes_peces
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual = stock_actual - (OLD.cantidad_inicial - OLD.cantidad_retirada)
     WHERE id_producto = OLD.id_producto;
END$$

-- ------------------------------------------------------------
-- 5.5 Retiros de lote (RF-16, RF-19)
-- ------------------------------------------------------------
CREATE TRIGGER trg_retiro_bi BEFORE INSERT ON retiros_lote
FOR EACH ROW
BEGIN
    DECLARE v_inicial INT;
    DECLARE v_retirada INT;
    DECLARE v_stock INT;
    DECLARE v_cod VARCHAR(30);
    SELECT l.cantidad_inicial, l.cantidad_retirada, p.stock_actual
      INTO v_inicial, v_retirada, v_stock
      FROM lotes_peces l JOIN productos p ON p.id_producto = l.id_producto
     WHERE l.id_lote = NEW.id_lote;
    IF v_retirada + NEW.cantidad > v_inicial THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La cantidad a retirar supera las unidades recibidas en el lote.';
    END IF;
    IF NEW.cantidad > v_stock THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La cantidad a retirar supera el stock disponible del producto.';
    END IF;
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('RET', 'RET', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
END$$

CREATE TRIGGER trg_retiro_ai AFTER INSERT ON retiros_lote
FOR EACH ROW
BEGIN
    DECLARE v_producto INT;
    SELECT id_producto INTO v_producto FROM lotes_peces WHERE id_lote = NEW.id_lote;
    UPDATE lotes_peces
       SET cantidad_retirada = cantidad_retirada + NEW.cantidad
     WHERE id_lote = NEW.id_lote;
    UPDATE productos
       SET stock_actual = stock_actual - NEW.cantidad
     WHERE id_producto = v_producto;
END$$

-- Editar retiro: misma validación, aplicada a la diferencia
CREATE TRIGGER trg_retiro_bu BEFORE UPDATE ON retiros_lote
FOR EACH ROW
BEGIN
    DECLARE v_inicial INT;
    DECLARE v_retirada INT;
    DECLARE v_stock INT;
    IF NEW.id_lote <> OLD.id_lote THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se puede mover un retiro a otro lote: elimínelo y regístrelo de nuevo.';
    END IF;
    IF NEW.cantidad > OLD.cantidad THEN
        SELECT l.cantidad_inicial, l.cantidad_retirada, p.stock_actual
          INTO v_inicial, v_retirada, v_stock
          FROM lotes_peces l JOIN productos p ON p.id_producto = l.id_producto
         WHERE l.id_lote = OLD.id_lote;
        IF v_retirada + (NEW.cantidad - OLD.cantidad) > v_inicial THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La cantidad a retirar supera las unidades recibidas en el lote.';
        END IF;
        IF NEW.cantidad - OLD.cantidad > v_stock THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La cantidad a retirar supera el stock disponible del producto.';
        END IF;
    END IF;
END$$

CREATE TRIGGER trg_retiro_au AFTER UPDATE ON retiros_lote
FOR EACH ROW
BEGIN
    DECLARE v_producto INT;
    IF NEW.cantidad <> OLD.cantidad THEN
        SELECT id_producto INTO v_producto FROM lotes_peces WHERE id_lote = NEW.id_lote;
        UPDATE lotes_peces
           SET cantidad_retirada = cantidad_retirada + (NEW.cantidad - OLD.cantidad)
         WHERE id_lote = NEW.id_lote;
        UPDATE productos
           SET stock_actual = stock_actual - (NEW.cantidad - OLD.cantidad)
         WHERE id_producto = v_producto;
    END IF;
END$$

-- Eliminar retiro (registro equivocado): devuelve las unidades
CREATE TRIGGER trg_retiro_ad AFTER DELETE ON retiros_lote
FOR EACH ROW
BEGIN
    DECLARE v_producto INT;
    SELECT id_producto INTO v_producto FROM lotes_peces WHERE id_lote = OLD.id_lote;
    UPDATE lotes_peces
       SET cantidad_retirada = cantidad_retirada - OLD.cantidad
     WHERE id_lote = OLD.id_lote;
    UPDATE productos
       SET stock_actual = stock_actual + OLD.cantidad
     WHERE id_producto = v_producto;
END$$

-- ------------------------------------------------------------
-- 5.6 Ventas (RF-08 a RF-11)
-- ------------------------------------------------------------
CREATE TRIGGER trg_ventas_bi BEFORE INSERT ON ventas
FOR EACH ROW
BEGIN
    DECLARE v_cod VARCHAR(30);
    IF NEW.codigo IS NULL OR NEW.codigo = '' THEN
        CALL sp_generar_codigo('VEN', 'VEN', 5, v_cod);
        SET NEW.codigo = v_cod;
    END IF;
    SET NEW.total = 0, NEW.estado = 'registrada';
END$$

-- Una venta anulada no se modifica; anular exige motivo
CREATE TRIGGER trg_ventas_bu BEFORE UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La venta está anulada y ya no se puede modificar.';
    END IF;
    IF NEW.estado = 'anulada' THEN
        IF NEW.motivo_anulacion IS NULL OR NEW.motivo_anulacion = '' THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Indique el motivo de la anulación.';
        END IF;
        SET NEW.fecha_anulacion = NOW();
    END IF;
END$$

-- Al anular, los productos vuelven al stock
CREATE TRIGGER trg_ventas_au AFTER UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado = 'registrada' AND NEW.estado = 'anulada' THEN
        UPDATE productos p
          JOIN detalle_ventas d ON d.id_producto = p.id_producto
           SET p.stock_actual = p.stock_actual + d.cantidad
         WHERE d.id_venta = NEW.id_venta;
    END IF;
END$$

-- Las ventas no se borran: se anulan
CREATE TRIGGER trg_ventas_bd BEFORE DELETE ON ventas
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000'
        SET MESSAGE_TEXT = 'Las ventas no se eliminan: use la opción Anular venta.';
END$$

CREATE TRIGGER trg_detventa_bi BEFORE INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    DECLARE v_stock INT;
    IF (SELECT estado FROM ventas WHERE id_venta = NEW.id_venta) = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No se pueden agregar productos a una venta anulada.';
    END IF;
    SELECT stock_actual INTO v_stock FROM productos WHERE id_producto = NEW.id_producto;
    IF NEW.cantidad > v_stock THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No hay stock suficiente para completar la venta.';
    END IF;
END$$

CREATE TRIGGER trg_detventa_ai AFTER INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual = stock_actual - NEW.cantidad
     WHERE id_producto = NEW.id_producto;
    UPDATE ventas
       SET total = total + NEW.subtotal
     WHERE id_venta = NEW.id_venta;
END$$

-- Corregir una línea de una venta vigente: ajusta stock y total
CREATE TRIGGER trg_detventa_bu BEFORE UPDATE ON detalle_ventas
FOR EACH ROW
BEGIN
    IF (SELECT estado FROM ventas WHERE id_venta = OLD.id_venta) = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La venta está anulada y ya no se puede modificar.';
    END IF;
    IF NEW.id_producto <> OLD.id_producto OR NEW.id_venta <> OLD.id_venta THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Para cambiar de producto elimine la línea y agregue una nueva.';
    END IF;
    IF NEW.cantidad > OLD.cantidad AND
       (SELECT stock_actual FROM productos WHERE id_producto = OLD.id_producto)
         < NEW.cantidad - OLD.cantidad THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'No hay stock suficiente para completar la venta.';
    END IF;
END$$

CREATE TRIGGER trg_detventa_au AFTER UPDATE ON detalle_ventas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual = stock_actual - (NEW.cantidad - OLD.cantidad)
     WHERE id_producto = NEW.id_producto;
    UPDATE ventas
       SET total = total + (NEW.subtotal - OLD.subtotal)
     WHERE id_venta = NEW.id_venta;
END$$

CREATE TRIGGER trg_detventa_bd BEFORE DELETE ON detalle_ventas
FOR EACH ROW
BEGIN
    IF (SELECT estado FROM ventas WHERE id_venta = OLD.id_venta) = 'anulada' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La venta está anulada y ya no se puede modificar.';
    END IF;
END$$

CREATE TRIGGER trg_detventa_ad AFTER DELETE ON detalle_ventas
FOR EACH ROW
BEGIN
    UPDATE productos
       SET stock_actual = stock_actual + OLD.cantidad
     WHERE id_producto = OLD.id_producto;
    UPDATE ventas
       SET total = total - OLD.subtotal
     WHERE id_venta = OLD.id_venta;
END$$

DELIMITER ;

-- ============================================================
-- 6. VISTAS PARA REPORTES Y LISTADOS
-- ============================================================

-- RF-02 / RF-18: productos con stock crítico
CREATE OR REPLACE VIEW v_stock_critico AS
SELECT p.id_producto, p.codigo, p.nombre, c.nombre AS categoria,
       pr.codigo AS codigo_proveedor, pr.nombre AS proveedor,
       pr.telefono AS telefono_proveedor,
       p.stock_actual, p.stock_minimo,
       (p.stock_minimo - p.stock_actual) AS faltante
  FROM productos p
  JOIN categorias c       ON c.id_categoria  = p.id_categoria
  LEFT JOIN proveedores pr ON pr.id_proveedor = p.id_proveedor
 WHERE p.activo = 1
   AND p.stock_actual <= p.stock_minimo;

-- RF-17: productos más vendidos (solo ventas vigentes)
CREATE OR REPLACE VIEW v_productos_mas_vendidos AS
SELECT p.id_producto, p.codigo, p.nombre, c.nombre AS categoria,
       SUM(d.cantidad)  AS unidades_vendidas,
       SUM(d.subtotal)  AS monto_vendido,
       COUNT(DISTINCT d.id_venta) AS nro_ventas
  FROM detalle_ventas d
  JOIN ventas     v ON v.id_venta     = d.id_venta AND v.estado = 'registrada'
  JOIN productos  p ON p.id_producto  = d.id_producto
  JOIN categorias c ON c.id_categoria = p.id_categoria
 GROUP BY p.id_producto, p.codigo, p.nombre, c.nombre;

-- RF-12: historial de ventas (filtrar por día, semana o mes y estado)
CREATE OR REPLACE VIEW v_historial_ventas AS
SELECT v.id_venta, v.codigo, v.fecha_venta,
       DATE(v.fecha_venta)                 AS dia,
       YEARWEEK(v.fecha_venta, 1)          AS semana,
       DATE_FORMAT(v.fecha_venta,'%Y-%m')  AS mes,
       cl.codigo                           AS codigo_cliente,
       COALESCE(cl.nombre,'Cliente general') AS cliente,
       u.codigo                            AS codigo_usuario,
       u.nombre_completo                   AS registrado_por,
       v.forma_pago, v.canal, v.total, v.estado, v.motivo_anulacion
  FROM ventas v
  LEFT JOIN clientes cl ON cl.id_cliente = v.id_cliente
  JOIN usuarios u       ON u.id_usuario  = v.id_usuario;

-- RF-19: unidades retiradas por lote desde su ingreso
CREATE OR REPLACE VIEW v_retiros_por_lote AS
SELECT l.id_lote, l.codigo_lote, p.codigo AS codigo_producto, p.nombre AS producto,
       pr.codigo AS codigo_proveedor, pr.nombre AS proveedor,
       l.fecha_recepcion, l.cantidad_inicial, l.cantidad_retirada,
       ROUND(l.cantidad_retirada * 100 / l.cantidad_inicial, 2) AS porcentaje_retirado,
       (SELECT COUNT(*) FROM retiros_lote r WHERE r.id_lote = l.id_lote) AS nro_retiros,
       DATEDIFF(CURDATE(), l.fecha_recepcion) AS dias_desde_ingreso
  FROM lotes_peces l
  JOIN productos   p  ON p.id_producto  = l.id_producto
  JOIN proveedores pr ON pr.id_proveedor = l.id_proveedor;

-- RF-07: productos con control especial por normativa
CREATE OR REPLACE VIEW v_productos_control_especial AS
SELECT p.id_producto, p.codigo, p.nombre, c.nombre AS categoria,
       p.nota_control, p.stock_actual, p.fecha_vencimiento
  FROM productos p
  JOIN categorias c ON c.id_categoria = p.id_categoria
 WHERE p.control_especial = 1 AND p.activo = 1;

-- Listado de lotes con disponibles y si tienen tratamiento en curso
CREATE OR REPLACE VIEW v_lotes AS
SELECT l.id_lote, l.codigo_lote, p.codigo AS codigo_producto, p.nombre AS especie,
       pr.nombre AS proveedor, l.fecha_recepcion,
       l.cantidad_inicial, l.cantidad_retirada,
       (l.cantidad_inicial - l.cantidad_retirada) AS disponibles,
       l.ph_agua, l.estado,
       EXISTS (SELECT 1 FROM tratamientos t
                WHERE t.id_lote = l.id_lote AND t.fecha_fin IS NULL) AS en_tratamiento
  FROM lotes_peces l
  JOIN productos   p  ON p.id_producto  = l.id_producto
  JOIN proveedores pr ON pr.id_proveedor = l.id_proveedor;

-- ============================================================
-- 7. DATOS INICIALES DE PRUEBA
--    Los códigos se generan solos (se envía '' en `codigo`).
-- ============================================================

-- Usuarios de prueba (cambiar las contraseñas al instalar):
--   admin    / Admin2026*
--   vendedor / Venta2026*
INSERT INTO usuarios (codigo, ci, nombre_completo, usuario, password_hash, rol) VALUES
  ('', '1234567', 'Administrador del sistema', 'admin',
   '$2y$10$dfEeeDM26jyi8ZXOMSQtiuz9EcxE15G5ceVV87j.qPmKPOv4XxEAC', 'administrador'),
  ('', '7654321', 'Vendedor de mostrador', 'vendedor',
   '$2y$10$o2kwtYAoRr2uBiIMrqpL8O9wAszYYnR/s.QMkvEqzxybmWdSswTeW', 'vendedor');

INSERT INTO categorias (codigo, nombre, descripcion, maneja_lotes) VALUES
  ('', 'Peces',                 'Peces ornamentales de agua dulce y marina', 1),
  ('', 'Accesorios',            'Equipos y accesorios para armar acuarios',  0),
  ('', 'Alimentos',             'Alimentos balanceados para peces',          0),
  ('', 'Medicamentos',          'Tratamientos y medicamentos para peces',    0),
  ('', 'Reactivos y Medidores', 'Reactivos y medidores de parámetros del agua', 0);

INSERT INTO proveedores (codigo, nit, nombre, telefono, email, tipo) VALUES
  ('', '1020304050', 'Importadora Aqua Bolivia', '77712345', 'contacto@aquabolivia.com', 'fijo'),
  ('', '2030405060', 'Distribuidora Pet Sur',    '70098765', NULL,                       'fijo'),
  ('', NULL,         'Proveedor Eventual 1',     '60011223', NULL,                       'eventual');

-- Peces con stock 0: su stock ingresa a través de los lotes.
INSERT INTO productos (codigo, id_categoria, id_proveedor, nombre, precio_compra, precio_venta,
                       stock_actual, stock_minimo, unidad, control_especial, nota_control) VALUES
  ('PEZ-001', 1, 1, 'Guppy (Poecilia reticulata)',       2.50,   8.00,  0, 10, 'unidad', 0, NULL),
  ('PEZ-002', 1, 1, 'Pez Ángel (Pterophyllum scalare)', 12.00,  35.00,  0,  5, 'unidad', 0, NULL),
  ('PEZ-003', 1, 3, 'Betta (Betta splendens)',           8.00,  25.00,  0,  5, 'unidad', 0, NULL),
  ('ACC-001', 2, 2, 'Filtro interno 200L/h',            45.00, 110.00,  8,  2, 'unidad', 0, NULL),
  ('ACC-002', 2, 2, 'Termómetro digital',                6.00,  18.00, 12,  3, 'unidad', 0, NULL),
  ('ACC-003', 2, 2, 'Grava decorativa (1kg)',            5.00,  14.00, 20,  5, 'kg',     0, NULL),
  ('ALI-001', 3, 2, 'Tetra Min Flakes 100g',             9.00,  22.00, 30,  8, 'unidad', 0, NULL),
  ('ALI-002', 3, 2, 'Alimento liofilizado artemia',     12.00,  28.00, 15,  5, 'unidad', 0, NULL),
  ('MED-001', 4, 1, 'Antiparasitario líquido 50ml',     15.00,  38.00,  6,  3, 'unidad', 1,
             'Medicamento veterinario: verificar registro sanitario y vencimiento'),
  ('REA-001', 5, 1, 'Kit medidor pH',                   55.00, 130.00,  2,  2, 'unidad', 1,
             'Reactivo regulado: controlar ingreso y salida');

INSERT INTO clientes (codigo, ci_nit, nombre, telefono, email) VALUES
  ('', '8912345', 'Juan Pérez',  '70011234', 'juan@gmail.com'),
  ('', '6543210', 'María López', '77756789', NULL);

-- Entrada de mercadería (suma stock y total por disparador)
INSERT INTO entradas_mercaderia (codigo, id_proveedor, id_usuario, fecha_entrada, nro_documento, observaciones)
VALUES ('', 2, 1, '2026-09-01 10:00:00', 'NR-1050', 'Reposición mensual de alimentos');
INSERT INTO detalle_entradas (id_entrada, id_producto, cantidad, precio_compra) VALUES
  (1, 7, 10, 9.00),
  (1, 8,  5, 12.00);

-- Lotes de peces (código generado L-2026-001...; suman stock)
INSERT INTO lotes_peces (codigo_lote, id_producto, id_proveedor, id_usuario, fecha_recepcion,
                         cantidad_inicial, precio_compra, ph_agua, temperatura_c,
                         amoniaco_ppm, nitritos_ppm, dureza_gh, observaciones) VALUES
  ('', 1, 1, 1, '2026-08-15', 50,  2.50, 7.20, 25.0, 0.00, 0.00, 8.0, 'Lote en buen estado'),
  ('', 2, 1, 1, '2026-08-20', 25, 12.00, 7.00, 26.0, 0.00, 0.00, 7.5, 'Todos sanos a la recepción'),
  ('', 3, 3, 1, '2026-08-28', 18,  8.00, 6.80, 26.5, 0.25, 0.00, 6.0, 'Algunos ejemplares con aletas dañadas');

INSERT INTO tratamientos (codigo, id_lote, id_producto, id_usuario, fecha_inicio, fecha_fin,
                          sintomas, dosis, observaciones) VALUES
  ('', 3, 9, 1, '2026-08-29', '2026-09-03', 'Aletas deshilachadas', '5 gotas por cada 10 L',
   'Tratamiento aplicado en acuario de cuarentena');

INSERT INTO retiros_lote (codigo, id_lote, id_usuario, fecha_retiro, cantidad, observaciones) VALUES
  ('', 1, 1, '2026-08-17 09:00:00', 5, NULL),
  ('', 3, 1, '2026-08-30 09:30:00', 3, 'Separados del acuario de exhibición');

-- Ventas (código VEN-00001...; total y stock por disparador)
INSERT INTO ventas (codigo, id_cliente, id_usuario, fecha_venta, forma_pago, canal) VALUES
  ('', NULL, 2, '2026-09-02 11:15:00', 'efectivo', 'presencial'),
  ('', 1,    2, '2026-09-02 16:40:00', 'qr',       'presencial'),
  ('', 2,    1, '2026-09-03 10:05:00', 'qr',       'whatsapp');

INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario) VALUES
  (1, 1, 3,   8.00),
  (1, 7, 1,  22.00),
  (2, 4, 1, 110.00),
  (3, 3, 1,  25.00),
  (3, 5, 1,  18.00),
  (3, 7, 1,  22.00),
  (3, 6, 1,  14.00);

-- ============================================================
-- 8. EJEMPLOS DE OPERACIONES CRUD (referencia para los modelos PHP)
-- ============================================================
-- Eliminación lógica de catálogos:
--   UPDATE clientes    SET activo = 0 WHERE id_cliente   = ?;
--   UPDATE proveedores SET activo = 0 WHERE id_proveedor = ?;
-- Eliminación física (solo si no tiene dependencias; si las tiene,
-- MySQL responde con el error 1451 y se debe desactivar):
--   DELETE FROM categorias WHERE id_categoria = ?;
-- Anular una venta (devuelve el stock):
--   UPDATE ventas SET estado = 'anulada', motivo_anulacion = ?,
--          id_usuario_anula = ? WHERE id_venta = ?;
-- Anular una entrada (descuenta el stock):
--   UPDATE entradas_mercaderia SET estado = 'anulada', motivo_anulacion = ?,
--          id_usuario_anula = ? WHERE id_entrada = ?;
-- Corregir o eliminar un retiro (ajusta lote y stock):
--   UPDATE retiros_lote SET cantidad = ? WHERE id_retiro = ?;
--   DELETE FROM retiros_lote WHERE id_retiro = ?;
--
-- Consultas de verificación rápida
-- SELECT * FROM v_stock_critico;
-- SELECT * FROM v_productos_mas_vendidos ORDER BY unidades_vendidas DESC;
-- SELECT * FROM v_historial_ventas WHERE dia = '2026-09-02';
-- SELECT * FROM v_retiros_por_lote;
-- SELECT * FROM v_lotes;
