-- ============================================================
-- Car Service ERP - Schema
-- MySQL 8+ / MariaDB 10.4+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE users (
    id              CHAR(36)        NOT NULL,
    role            ENUM('customer','provider','admin') NOT NULL DEFAULT 'customer',
    phone           VARCHAR(30)     NOT NULL,
    email           VARCHAR(190)    NULL,
    name            VARCHAR(120)    NOT NULL,
    password_hash   VARCHAR(255)    NOT NULL,
    status          ENUM('active','suspended') NOT NULL DEFAULT 'active',
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_phone (phone),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_status (role, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE provider_profiles (
    id                      CHAR(36)        NOT NULL,
    user_id                 CHAR(36)        NOT NULL,
    business_name           VARCHAR(190)    NOT NULL,
    qualification_status    ENUM('pending','approved','suspended') NOT NULL DEFAULT 'pending',
    service_radius_km       DECIMAL(6,2)    NOT NULL DEFAULT 20.00,
    base_lat                DECIMAL(10,7)   NOT NULL,
    base_lng                DECIMAL(10,7)   NOT NULL,
    rating_avg              DECIMAL(3,2)    NOT NULL DEFAULT 0.00,
    completed_orders        INT UNSIGNED    NOT NULL DEFAULT 0,
    balance_pending         DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    balance_settled         DECIMAL(12,2)   NOT NULL DEFAULT 0.00,
    online_status           TINYINT(1)      NOT NULL DEFAULT 0,
    created_at              TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_provider_user (user_id),
    KEY idx_provider_available (online_status, qualification_status),
    CONSTRAINT fk_provider_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE service_catalog (
    id                  CHAR(36)        NOT NULL,
    name                VARCHAR(120)    NOT NULL,
    category            VARCHAR(80)     NOT NULL,
    base_price          DECIMAL(10,2)   NOT NULL,
    estimated_minutes   INT UNSIGNED    NOT NULL DEFAULT 60,
    active              TINYINT(1)      NOT NULL DEFAULT 1,
    created_at          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_service_active (active, category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE provider_services (
    provider_id     CHAR(36)        NOT NULL,
    service_id      CHAR(36)        NOT NULL,
    PRIMARY KEY (provider_id, service_id),
    CONSTRAINT fk_ps_provider FOREIGN KEY (provider_id) REFERENCES provider_profiles(id) ON DELETE CASCADE,
    CONSTRAINT fk_ps_service  FOREIGN KEY (service_id)  REFERENCES service_catalog(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vehicles (
    id              CHAR(36)        NOT NULL,
    user_id         CHAR(36)        NOT NULL,
    plate_number    VARCHAR(30)     NOT NULL,
    brand           VARCHAR(80)     NULL,
    model           VARCHAR(80)     NULL,
    year            SMALLINT        NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_vehicles_user (user_id),
    CONSTRAINT fk_vehicles_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id              CHAR(36)        NOT NULL,
    order_no        VARCHAR(30)     NOT NULL,
    customer_id     CHAR(36)        NOT NULL,
    provider_id     CHAR(36)        NULL,
    vehicle_id      CHAR(36)        NULL,
    service_id      CHAR(36)        NOT NULL,
    status          ENUM('pending','accepted','en_route','arrived','in_progress',
                         'completed','paid','settled','cancelled') NOT NULL DEFAULT 'pending',
    amount          DECIMAL(12,2)   NOT NULL,
    currency        CHAR(3)         NOT NULL DEFAULT 'USD',
    location_lat    DECIMAL(10,7)   NOT NULL,
    location_lng    DECIMAL(10,7)   NOT NULL,
    address_text    VARCHAR(255)    NULL,
    scheduled_at    DATETIME        NULL,
    accepted_at     DATETIME        NULL,
    completed_at    DATETIME        NULL,
    paid_at         DATETIME        NULL,
    settled_at      DATETIME        NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_orders_no (order_no),
    KEY idx_orders_customer (customer_id),
    KEY idx_orders_provider (provider_id),
    KEY idx_orders_status_created (status, created_at),
    KEY idx_orders_service (service_id),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES users(id),
    CONSTRAINT fk_orders_provider FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
    CONSTRAINT fk_orders_vehicle  FOREIGN KEY (vehicle_id)  REFERENCES vehicles(id) ON DELETE SET NULL,
    CONSTRAINT fk_orders_service  FOREIGN KEY (service_id)  REFERENCES service_catalog(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_status_log (
    id              CHAR(36)        NOT NULL,
    order_id        CHAR(36)        NOT NULL,
    from_status     VARCHAR(20)     NULL,
    to_status       VARCHAR(20)     NOT NULL,
    operator_id     CHAR(36)        NULL,
    note            VARCHAR(255)    NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_osl_order (order_id, created_at),
    CONSTRAINT fk_osl_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
    id              CHAR(36)        NOT NULL,
    order_id        CHAR(36)        NOT NULL,
    amount          DECIMAL(12,2)   NOT NULL,
    currency        CHAR(3)         NOT NULL DEFAULT 'USD',
    channel         VARCHAR(40)     NOT NULL DEFAULT 'stripe',
    external_ref    VARCHAR(190)    NULL,
    status          ENUM('pending','authorized','captured','refunded','failed') NOT NULL DEFAULT 'pending',
    paid_at         DATETIME        NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_payments_order (order_id),
    KEY idx_payments_external (external_ref),
    CONSTRAINT fk_payments_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE commission_ledger (
    id                  CHAR(36)        NOT NULL,
    order_id            CHAR(36)        NOT NULL,
    provider_id         CHAR(36)        NOT NULL,
    commission_rate     DECIMAL(5,4)    NOT NULL,
    commission_amount   DECIMAL(12,2)   NOT NULL,
    settlement_status   ENUM('pending','settled','waived','disputed') NOT NULL DEFAULT 'pending',
    settlement_id       CHAR(36)        NULL,
    note                VARCHAR(255)    NULL,
    created_at          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ledger_order (order_id),
    KEY idx_ledger_provider_status (provider_id, settlement_status),
    KEY idx_ledger_settlement (settlement_id),
    CONSTRAINT fk_ledger_order    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_ledger_provider FOREIGN KEY (provider_id) REFERENCES provider_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settlements (
    id                  CHAR(36)        NOT NULL,
    provider_id         CHAR(36)        NOT NULL,
    period_start        DATE            NOT NULL,
    period_end          DATE            NOT NULL,
    gross_amount        DECIMAL(12,2)   NOT NULL,
    commission_deducted DECIMAL(12,2)   NOT NULL,
    net_payout          DECIMAL(12,2)   NOT NULL,
    status              ENUM('draft','confirmed','paid') NOT NULL DEFAULT 'draft',
    paid_at             DATETIME        NULL,
    created_at          TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_settlements_provider (provider_id, period_start),
    KEY idx_settlements_status (status),
    CONSTRAINT fk_settlements_provider FOREIGN KEY (provider_id) REFERENCES provider_profiles(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reviews (
    id              CHAR(36)        NOT NULL,
    order_id        CHAR(36)        NOT NULL,
    customer_id     CHAR(36)        NOT NULL,
    provider_id     CHAR(36)        NOT NULL,
    rating          TINYINT UNSIGNED NOT NULL,
    comment         TEXT            NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_reviews_order (order_id),
    KEY idx_reviews_provider (provider_id),
    CONSTRAINT fk_reviews_order    FOREIGN KEY (order_id)    REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_reviews_provider FOREIGN KEY (provider_id) REFERENCES provider_profiles(id),
    CONSTRAINT chk_reviews_rating  CHECK (rating BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE admin_audit_log (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_id        CHAR(36)        NOT NULL,
    action          VARCHAR(80)     NOT NULL,
    target_type     VARCHAR(40)     NULL,
    target_id       CHAR(36)        NULL,
    detail          JSON            NULL,
    ip_address      VARCHAR(45)     NULL,
    created_at      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_audit_actor (actor_id, created_at),
    KEY idx_audit_target (target_type, target_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;