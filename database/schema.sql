-- ============================================================
-- Signa — Esquema de base de datos (MySQL)
-- ============================================================
-- Tablas del dominio:
--   administrador, usuario, certificado, solicitud_empleo,
--   solicitud_certificado (flujo por folio)
--
-- Fuente de verdad para el contenedor `db` de docker-compose:
-- se carga en /docker-entrypoint-initdb.d y se ejecuta una sola
-- vez al crear el volumen.
--
-- REGLA DEL PROYECTO: NUNCA se almacena una llave privada. Por eso
-- ninguna tabla guarda la llave privada (ni del admin ni del usuario);
-- solo se guardan los certificados y las llaves públicas (información
-- pública). La llave privada se genera, se descarga y se descarta.
--
-- MANTENER EN SÍNCRONO con las migraciones de Laravel
-- (backend/database/migrations/). Los cambios de esquema se controlan
-- con las migraciones; este archivo refleja el esquema resultante.
-- ============================================================

-- ------------------------------------------------------------
-- Administrador (autoridad certificadora)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS administrador (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    organizacion VARCHAR(255) NOT NULL,
    correo VARCHAR(255) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Usuario (titular de un certificado firmado por el admin)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuario (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre VARCHAR(255) NOT NULL,
    organizacion VARCHAR(255) NOT NULL,
    correo VARCHAR(255) NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Certificado (información pública: PEM, llave pública y huella)
--   tipo  = 'admin' | 'usuario'
--   emisor_id -> administrador.id (quién lo emitió; el admin emite el suyo)
--   usuario_id -> usuario.id (solo cuando tipo = 'usuario')
--   vigente -> 0 cuando se regenera y queda invalidado
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS certificado (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    tipo ENUM('admin', 'usuario') NOT NULL,
    emisor_id BIGINT UNSIGNED NOT NULL,
    usuario_id BIGINT UNSIGNED NULL,
    certificado_pem TEXT NOT NULL,
    llave_publica_pem TEXT NOT NULL,
    huella VARCHAR(128) NOT NULL,
    vigente TINYINT(1) NOT NULL DEFAULT 1,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY certificado_emisor_id_index (emisor_id),
    KEY certificado_usuario_id_index (usuario_id),
    CONSTRAINT certificado_emisor_id_foreign
        FOREIGN KEY (emisor_id) REFERENCES administrador (id) ON DELETE CASCADE,
    CONSTRAINT certificado_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Solicitud de empleo (datos, firma y certificado adjunto)
--   datos -> JSON del formulario
--   firma -> firma de los datos en hexadecimal (SHA-512)
--   certificado_id -> certificado adjunto en el momento de firmar
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS solicitud_empleo (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id BIGINT UNSIGNED NOT NULL,
    datos JSON NOT NULL,
    firma TEXT NOT NULL,
    certificado_id BIGINT UNSIGNED NOT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY solicitud_empleo_usuario_id_index (usuario_id),
    KEY solicitud_empleo_certificado_id_index (certificado_id),
    CONSTRAINT solicitud_empleo_usuario_id_foreign
        FOREIGN KEY (usuario_id) REFERENCES usuario (id) ON DELETE CASCADE,
    CONSTRAINT solicitud_empleo_certificado_id_foreign
        FOREIGN KEY (certificado_id) REFERENCES certificado (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Solicitud de certificado (flujo por folio, dos pasos)
--   folio -> identificador público que recibe el usuario
--   csr_pem -> CSR con la llave pública y datos del titular
--   estado  -> 'pendiente' (sin firmar) | 'firmado'
--   certificado_id -> certificado generado al firmar (nullable)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS solicitud_certificado (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    folio VARCHAR(64) NOT NULL,
    nombre VARCHAR(255) NOT NULL,
    organizacion VARCHAR(255) NOT NULL,
    correo VARCHAR(255) NOT NULL,
    csr_pem TEXT NOT NULL,
    estado ENUM('pendiente', 'firmado') NOT NULL DEFAULT 'pendiente',
    certificado_id BIGINT UNSIGNED NULL,
    descargado_en TIMESTAMP NULL DEFAULT NULL,
    fecha TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY solicitud_certificado_folio_unique (folio),
    KEY solicitud_certificado_certificado_id_index (certificado_id),
    CONSTRAINT solicitud_certificado_certificado_id_foreign
        FOREIGN KEY (certificado_id) REFERENCES certificado (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
