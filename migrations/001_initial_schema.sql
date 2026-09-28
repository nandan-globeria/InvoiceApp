-- =====================================================================
-- Invoice Management System — Initial Schema
-- Engine: InnoDB (required for FK + transaction support), utf8mb4
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name                VARCHAR(150) NOT NULL,
    email               VARCHAR(190) NOT NULL,
    password_hash       VARCHAR(255) NOT NULL,
    role                ENUM('super_admin','admin','accountant') NOT NULL DEFAULT 'accountant',
    is_active           TINYINT(1) NOT NULL DEFAULT 1,
    failed_login_count  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until        DATETIME NULL,
    last_login_at        DATETIME NULL,
    created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- company_settings  (single-row table; id is always 1)
-- ---------------------------------------------------------------------
CREATE TABLE company_settings (
    id                  TINYINT UNSIGNED PRIMARY KEY DEFAULT 1,
    company_name        VARCHAR(190) NOT NULL DEFAULT '',
    address              TEXT NULL,
    phone                VARCHAR(30) NULL,
    email                VARCHAR(190) NULL,
    website              VARCHAR(190) NULL,
    gstin                VARCHAR(20) NULL,
    pan                  VARCHAR(15) NULL,
    state                VARCHAR(100) NULL,
    state_code           VARCHAR(5) NULL,
    logo_path            VARCHAR(255) NULL,
    bank_name            VARCHAR(150) NULL,
    bank_account_name    VARCHAR(150) NULL,
    bank_account_no      VARCHAR(50) NULL,
    bank_ifsc            VARCHAR(20) NULL,
    upi_id                VARCHAR(100) NULL,
    invoice_prefix        VARCHAR(15) NOT NULL DEFAULT 'INV',
    default_terms         TEXT NULL,
    updated_by            INT UNSIGNED NULL,
    updated_at             DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT chk_company_settings_single_row CHECK (id = 1),
    CONSTRAINT fk_company_settings_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

INSERT INTO company_settings (id, company_name) VALUES (1, 'Your Company Name');

-- ---------------------------------------------------------------------
-- gst_rates
-- ---------------------------------------------------------------------
CREATE TABLE gst_rates (
    id          SMALLINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    rate        DECIMAL(5,2) NOT NULL,
    label       VARCHAR(50) NOT NULL,
    is_active   TINYINT(1) NOT NULL DEFAULT 1,
    UNIQUE KEY uq_gst_rates_rate (rate)
) ENGINE=InnoDB;

INSERT INTO gst_rates (rate, label) VALUES
    (0.00,  'GST 0%'),
    (5.00,  'GST 5%'),
    (12.00, 'GST 12%'),
    (18.00, 'GST 18%'),
    (28.00, 'GST 28%');

-- ---------------------------------------------------------------------
-- customers
-- ---------------------------------------------------------------------
CREATE TABLE customers (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name         VARCHAR(190) NOT NULL,
    address      TEXT NULL,
    phone        VARCHAR(30) NULL,
    email        VARCHAR(190) NULL,
    gstin        VARCHAR(20) NULL,
    pan          VARCHAR(15) NULL,
    state        VARCHAR(100) NULL,
    state_code   VARCHAR(5) NULL,
    pincode      VARCHAR(10) NULL,
    is_active    TINYINT(1) NOT NULL DEFAULT 1,
    created_by   INT UNSIGNED NULL,
    updated_by   INT UNSIGNED NULL,
    created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_customers_name (name),
    KEY idx_customers_gstin (gstin),
    CONSTRAINT fk_customers_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_customers_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- items
-- ---------------------------------------------------------------------
CREATE TABLE items (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    item_code     VARCHAR(50) NOT NULL,
    name          VARCHAR(190) NOT NULL,
    description   TEXT NULL,
    hsn_sac       VARCHAR(15) NULL,
    unit          VARCHAR(20) NOT NULL DEFAULT 'NOS',
    price         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    gst_rate_id   SMALLINT UNSIGNED NOT NULL,
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_by    INT UNSIGNED NULL,
    updated_by    INT UNSIGNED NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_items_item_code (item_code),
    KEY idx_items_name (name),
    FULLTEXT KEY ftx_items_search (item_code, name, hsn_sac),
    CONSTRAINT fk_items_gst_rate FOREIGN KEY (gst_rate_id) REFERENCES gst_rates(id),
    CONSTRAINT fk_items_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_items_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- invoice_sequences  (race-safe per prefix + financial year numbering)
-- ---------------------------------------------------------------------
CREATE TABLE invoice_sequences (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    prefix          VARCHAR(15) NOT NULL,
    financial_year  VARCHAR(9) NOT NULL,   -- e.g. '2026-2027'
    last_number     INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uq_invoice_sequences (prefix, financial_year)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- invoices
-- ---------------------------------------------------------------------
CREATE TABLE invoices (
    id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_number     VARCHAR(40) NULL,           -- NULL while status='draft' and not yet assigned
    customer_id        INT UNSIGNED NOT NULL,
    invoice_date       DATE NOT NULL,
    due_date           DATE NULL,
    status             ENUM('draft','issued','partially_paid','paid','overdue','cancelled') NOT NULL DEFAULT 'draft',

    subtotal           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    discount_total      DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    taxable_total       DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    cgst_total          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    sgst_total           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    igst_total           DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    grand_total          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    amount_paid           DECIMAL(14,2) NOT NULL DEFAULT 0.00,

    notes                TEXT NULL,
    terms                 TEXT NULL,
    billing_snapshot       JSON NULL,   -- customer name/address/GSTIN/state frozen at issue time

    created_by             INT UNSIGNED NULL,
    updated_by             INT UNSIGNED NULL,
    created_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    issued_at                DATETIME NULL,
    cancelled_at              DATETIME NULL,
    cancelled_by              INT UNSIGNED NULL,

    UNIQUE KEY uq_invoices_invoice_number (invoice_number),
    KEY idx_invoices_customer (customer_id),
    KEY idx_invoices_status (status),
    KEY idx_invoices_date (invoice_date),
    CONSTRAINT fk_invoices_customer FOREIGN KEY (customer_id) REFERENCES customers(id),
    CONSTRAINT fk_invoices_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_invoices_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_invoices_cancelled_by FOREIGN KEY (cancelled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- invoice_items  (SNAPSHOT of item data at time of adding to invoice)
-- ---------------------------------------------------------------------
CREATE TABLE invoice_items (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id       INT UNSIGNED NOT NULL,
    item_id          INT UNSIGNED NULL,       -- soft reference only; nullable if item later deleted

    item_code        VARCHAR(50) NOT NULL,
    item_name        VARCHAR(190) NOT NULL,
    hsn_sac          VARCHAR(15) NULL,
    unit             VARCHAR(20) NOT NULL,

    rate             DECIMAL(12,2) NOT NULL,
    quantity         DECIMAL(12,3) NOT NULL,
    discount_amount  DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    taxable_amount   DECIMAL(14,2) NOT NULL,

    gst_rate         DECIMAL(5,2) NOT NULL,
    cgst_amount       DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    sgst_amount        DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    igst_amount         DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    line_total           DECIMAL(14,2) NOT NULL,

    sort_order            SMALLINT UNSIGNED NOT NULL DEFAULT 0,

    KEY idx_invoice_items_invoice (invoice_id),
    KEY idx_invoice_items_item (item_id),
    CONSTRAINT fk_invoice_items_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_items_item FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- invoice_payments
-- ---------------------------------------------------------------------
CREATE TABLE invoice_payments (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    invoice_id        INT UNSIGNED NOT NULL,
    amount             DECIMAL(14,2) NOT NULL,
    payment_date         DATE NOT NULL,
    payment_method        VARCHAR(30) NOT NULL DEFAULT 'bank_transfer',
    reference_no           VARCHAR(100) NULL,
    notes                    TEXT NULL,
    created_by                INT UNSIGNED NULL,
    created_at                 DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_invoice_payments_invoice (invoice_id),
    CONSTRAINT fk_invoice_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
    CONSTRAINT fk_invoice_payments_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- audit_logs
-- ---------------------------------------------------------------------
CREATE TABLE audit_logs (
    id            BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id       INT UNSIGNED NULL,
    action        VARCHAR(100) NOT NULL,       -- e.g. 'invoice.issue', 'item.update'
    entity_type   VARCHAR(50) NOT NULL,
    entity_id     INT UNSIGNED NULL,
    old_values    JSON NULL,
    new_values    JSON NULL,
    ip_address    VARCHAR(45) NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    KEY idx_audit_logs_entity (entity_type, entity_id),
    KEY idx_audit_logs_user (user_id),
    KEY idx_audit_logs_created (created_at),
    CONSTRAINT fk_audit_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

SET FOREIGN_KEY_CHECKS = 1;
