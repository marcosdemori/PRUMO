-- PRUMO 2.7.33 - snapshot de referencia MariaDB (migrations sao a fonte de verdade)
-- Preferencialmente aplique as migrations com: php artisan migrate --force
SET NAMES utf8mb4;
SET time_zone = '-03:00';

CREATE TABLE IF NOT EXISTS companies (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  slug VARCHAR(255) NOT NULL UNIQUE,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mobile_access_codes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  subject_type VARCHAR(30) NOT NULL,
  subject_id BIGINT UNSIGNED NOT NULL,
  purpose VARCHAR(30) NOT NULL,
  code_hash VARCHAR(191) NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
  expires_at TIMESTAMP NOT NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY mobile_access_code_subject_unique(subject_type,subject_id,purpose),
  KEY mobile_access_code_expiry_idx(expires_at,purpose),
  KEY mobile_access_code_hash_idx(code_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mobile_devices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  client_app_account_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  push_token VARCHAR(255) NOT NULL UNIQUE,
  platform VARCHAR(20) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  last_seen_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  KEY mobile_device_company_active_idx(company_id,active),
  CONSTRAINT mobile_devices_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mobile_push_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  appointment_id BIGINT UNSIGNED NOT NULL,
  event VARCHAR(40) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY mobile_push_appointment_event_unique(appointment_id,event)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS branches (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  address VARCHAR(255) NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  CONSTRAINT branches_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NULL,
  branch_id BIGINT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  email VARCHAR(255) NOT NULL UNIQUE,
  email_verified_at TIMESTAMP NULL,
  google_id VARCHAR(191) NULL,
  google_avatar_url VARCHAR(500) NULL,
  google_linked_at TIMESTAMP NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('owner','admin','reception','barber') NOT NULL DEFAULT 'barber',
  active TINYINT(1) NOT NULL DEFAULT 1,
  remember_token VARCHAR(100) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY users_google_id_unique (google_id),
  CONSTRAINT users_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE SET NULL,
  CONSTRAINT users_branch_fk FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS professionals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NULL,
  commission_type ENUM('percentage','fixed') NOT NULL DEFAULT 'percentage',
  commission_value DECIMAL(10,2) NOT NULL DEFAULT 0,
  color VARCHAR(7) NOT NULL DEFAULT '#22C55E',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX professionals_company_active_idx(company_id, active),
  CONSTRAINT professionals_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT professionals_branch_fk FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT professionals_user_fk FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS clients (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(255) NULL,
  birth_date DATE NULL,
  notes TEXT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX clients_company_phone_idx(company_id, phone),
  CONSTRAINT clients_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS services (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(255) NOT NULL,
  duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  price DECIMAL(10,2) NOT NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX services_company_active_idx(company_id, active),
  CONSTRAINT services_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  client_id BIGINT UNSIGNED NOT NULL,
  professional_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL,
  scheduled_at DATETIME NOT NULL,
  end_at DATETIME NOT NULL,
  status ENUM('scheduled','confirmed','in_service','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled',
  price DECIMAL(10,2) NOT NULL,
  notes TEXT NULL,
  is_walk_in TINYINT(1) NOT NULL DEFAULT 0,
  booking_source VARCHAR(30) NOT NULL DEFAULT 'admin',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX appointments_company_date_idx(company_id, scheduled_at),
  INDEX appointments_professional_interval_idx(professional_id, scheduled_at, end_at),
  CONSTRAINT appointments_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT appointments_branch_fk FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT appointments_client_fk FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
  CONSTRAINT appointments_professional_fk FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE RESTRICT,
  CONSTRAINT appointments_service_fk FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE IF NOT EXISTS professional_schedules (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  professional_id BIGINT UNSIGNED NOT NULL,
  weekday TINYINT UNSIGNED NOT NULL,
  start_time TIME NULL,
  end_time TIME NULL,
  is_working TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  UNIQUE KEY professional_schedules_professional_weekday_unique(professional_id, weekday),
  INDEX professional_schedules_company_weekday_idx(company_id, weekday),
  CONSTRAINT professional_schedules_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT professional_schedules_professional_fk FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS schedule_blocks (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  professional_id BIGINT UNSIGNED NOT NULL,
  starts_at DATETIME NOT NULL,
  ends_at DATETIME NOT NULL,
  reason VARCHAR(255) NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX schedule_blocks_professional_interval_idx(professional_id, starts_at, ends_at),
  INDEX schedule_blocks_company_start_idx(company_id, starts_at),
  CONSTRAINT schedule_blocks_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT schedule_blocks_professional_fk FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS appointment_status_history (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  appointment_id BIGINT UNSIGNED NOT NULL,
  changed_by_user_id BIGINT UNSIGNED NULL,
  from_status VARCHAR(30) NULL,
  to_status VARCHAR(30) NOT NULL,
  source VARCHAR(30) NOT NULL DEFAULT 'manual',
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX appointment_status_history_appointment_created_idx(appointment_id, created_at),
  CONSTRAINT appointment_status_history_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT appointment_status_history_appointment_fk FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  CONSTRAINT appointment_status_history_user_fk FOREIGN KEY (changed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- v0.3.0 - atendimento, comandas, pagamentos, estoque e comissões
ALTER TABLE appointments
  ADD COLUMN checked_in_at TIMESTAMP NULL AFTER booking_source,
  ADD COLUMN service_started_at TIMESTAMP NULL AFTER checked_in_at,
  ADD COLUMN service_completed_at TIMESTAMP NULL AFTER service_started_at;

CREATE TABLE IF NOT EXISTS products (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  name VARCHAR(255) NOT NULL,
  sku VARCHAR(80) NULL,
  sale_price DECIMAL(10,2) NOT NULL,
  cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock_quantity DECIMAL(12,3) NOT NULL DEFAULT 0,
  minimum_stock DECIMAL(12,3) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY products_company_sku_unique(company_id, sku),
  INDEX products_company_active_idx(company_id, active),
  CONSTRAINT products_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT products_branch_fk FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL,
  appointment_id BIGINT UNSIGNED NULL UNIQUE,
  client_id BIGINT UNSIGNED NOT NULL,
  professional_id BIGINT UNSIGNED NOT NULL,
  status ENUM('open','closed','cancelled') NOT NULL DEFAULT 'open',
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  total DECIMAL(10,2) NOT NULL DEFAULT 0,
  opened_at TIMESTAMP NULL, closed_at TIMESTAMP NULL,
  closed_by_user_id BIGINT UNSIGNED NULL,
  notes TEXT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX orders_company_status_created_idx(company_id,status,created_at),
  CONSTRAINT orders_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT orders_branch_fk FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT orders_appointment_fk FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT orders_client_fk FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
  CONSTRAINT orders_professional_fk FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE RESTRICT,
  CONSTRAINT orders_closed_by_fk FOREIGN KEY (closed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
  item_type ENUM('service','product') NOT NULL,
  service_id BIGINT UNSIGNED NULL, product_id BIGINT UNSIGNED NULL,
  description VARCHAR(255) NOT NULL, quantity DECIMAL(10,3) NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL, total_price DECIMAL(10,2) NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT order_items_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT order_items_order_fk FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT order_items_service_fk FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE SET NULL,
  CONSTRAINT order_items_product_fk FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL,
  method ENUM('cash','pix','debit_card','credit_card','other') NOT NULL,
  amount DECIMAL(10,2) NOT NULL, reference VARCHAR(120) NULL, paid_at TIMESTAMP NOT NULL,
  received_by_user_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT payments_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT payments_order_fk FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT payments_user_fk FOREIGN KEY (received_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
  branch_id BIGINT UNSIGNED NULL, product_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NULL,
  type ENUM('initial','adjustment','sale','reversal') NOT NULL,
  quantity DECIMAL(12,3) NOT NULL, balance_after DECIMAL(12,3) NOT NULL,
  reason VARCHAR(180) NULL, created_by_user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT stock_movements_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT stock_movements_branch_fk FOREIGN KEY (branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT stock_movements_product_fk FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT stock_movements_order_fk FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT stock_movements_user_fk FOREIGN KEY (created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commissions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NOT NULL, order_item_id BIGINT UNSIGNED NULL, professional_id BIGINT UNSIGNED NOT NULL,
  calculation_type ENUM('percentage','fixed') NOT NULL, calculation_value DECIMAL(10,2) NOT NULL,
  base_amount DECIMAL(10,2) NOT NULL, amount DECIMAL(10,2) NOT NULL,
  status ENUM('pending','paid') NOT NULL DEFAULT 'pending', generated_at TIMESTAMP NOT NULL, paid_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT commissions_company_fk FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT commissions_order_fk FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT commissions_item_fk FOREIGN KEY (order_item_id) REFERENCES order_items(id) ON DELETE SET NULL,
  CONSTRAINT commissions_professional_fk FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.4.0 - financeiro, caixa e repasses
CREATE TABLE IF NOT EXISTS cash_registers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
  opened_by_user_id BIGINT UNSIGNED NOT NULL, closed_by_user_id BIGINT UNSIGNED NULL,
  status ENUM('open','closed') NOT NULL DEFAULT 'open',
  opening_balance DECIMAL(12,2) NOT NULL DEFAULT 0,
  expected_cash_balance DECIMAL(12,2) NULL, counted_cash_balance DECIMAL(12,2) NULL,
  difference_amount DECIMAL(12,2) NULL, opened_at TIMESTAMP NOT NULL, closed_at TIMESTAMP NULL,
  notes TEXT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX cash_registers_company_branch_status_idx(company_id,branch_id,status),
  CONSTRAINT cash_registers_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT cash_registers_branch_fk FOREIGN KEY(branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT cash_registers_opened_by_fk FOREIGN KEY(opened_by_user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT cash_registers_closed_by_fk FOREIGN KEY(closed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS financial_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
  type ENUM('receivable','payable') NOT NULL, category VARCHAR(80) NULL,
  description VARCHAR(180) NOT NULL, amount DECIMAL(12,2) NOT NULL, due_date DATE NOT NULL,
  status ENUM('pending','paid','cancelled') NOT NULL DEFAULT 'pending', paid_at TIMESTAMP NULL,
  payment_method ENUM('cash','pix','debit_card','credit_card','bank_transfer','other') NULL,
  order_id BIGINT UNSIGNED NULL, notes TEXT NULL, created_by_user_id BIGINT UNSIGNED NULL,
  paid_by_user_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX financial_entries_company_type_status_due_idx(company_id,type,status,due_date),
  CONSTRAINT financial_entries_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT financial_entries_branch_fk FOREIGN KEY(branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT financial_entries_order_fk FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT financial_entries_created_by_fk FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT financial_entries_paid_by_fk FOREIGN KEY(paid_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commission_payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL, professional_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) NOT NULL, payment_method ENUM('cash','pix','bank_transfer','other') NOT NULL,
  reference VARCHAR(120) NULL, paid_at TIMESTAMP NOT NULL, notes TEXT NULL, paid_by_user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT commission_payments_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT commission_payments_branch_fk FOREIGN KEY(branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT commission_payments_professional_fk FOREIGN KEY(professional_id) REFERENCES professionals(id) ON DELETE RESTRICT,
  CONSTRAINT commission_payments_user_fk FOREIGN KEY(paid_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS commission_payment_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  commission_payment_id BIGINT UNSIGNED NOT NULL, commission_id BIGINT UNSIGNED NOT NULL UNIQUE,
  amount DECIMAL(12,2) NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT commission_payment_items_payment_fk FOREIGN KEY(commission_payment_id) REFERENCES commission_payments(id) ON DELETE CASCADE,
  CONSTRAINT commission_payment_items_commission_fk FOREIGN KEY(commission_id) REFERENCES commissions(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE payments ADD COLUMN cash_register_id BIGINT UNSIGNED NULL AFTER order_id;
ALTER TABLE payments ADD CONSTRAINT payments_cash_register_fk FOREIGN KEY(cash_register_id) REFERENCES cash_registers(id) ON DELETE SET NULL;
ALTER TABLE commissions ADD COLUMN commission_payment_id BIGINT UNSIGNED NULL AFTER status;
ALTER TABLE commissions ADD CONSTRAINT commissions_payment_fk FOREIGN KEY(commission_payment_id) REFERENCES commission_payments(id) ON DELETE SET NULL;

CREATE TABLE IF NOT EXISTS cash_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL, cash_register_id BIGINT UNSIGNED NOT NULL,
  direction ENUM('in','out') NOT NULL,
  type ENUM('opening','sale','supply','withdrawal','expense','receivable','commission') NOT NULL,
  amount DECIMAL(12,2) NOT NULL, description VARCHAR(180) NOT NULL,
  payment_id BIGINT UNSIGNED NULL, financial_entry_id BIGINT UNSIGNED NULL, commission_payment_id BIGINT UNSIGNED NULL,
  created_by_user_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX cash_movements_register_created_idx(cash_register_id,created_at),
  CONSTRAINT cash_movements_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT cash_movements_branch_fk FOREIGN KEY(branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT cash_movements_register_fk FOREIGN KEY(cash_register_id) REFERENCES cash_registers(id) ON DELETE CASCADE,
  CONSTRAINT cash_movements_payment_fk FOREIGN KEY(payment_id) REFERENCES payments(id) ON DELETE SET NULL,
  CONSTRAINT cash_movements_financial_entry_fk FOREIGN KEY(financial_entry_id) REFERENCES financial_entries(id) ON DELETE SET NULL,
  CONSTRAINT cash_movements_commission_payment_fk FOREIGN KEY(commission_payment_id) REFERENCES commission_payments(id) ON DELETE SET NULL,
  CONSTRAINT cash_movements_user_fk FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.5.0 - CRM e ficha avançada do cliente
CREATE TABLE IF NOT EXISTS client_preferences (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL UNIQUE,
  preferred_professional_id BIGINT UNSIGNED NULL,
  return_cycle_days_override SMALLINT UNSIGNED NULL,
  haircut_style VARCHAR(180) NULL,
  sides_style VARCHAR(180) NULL,
  top_style VARCHAR(180) NULL,
  beard_style VARCHAR(180) NULL,
  finish_style VARCHAR(180) NULL,
  product_preferences TEXT NULL,
  service_notes TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX client_preferences_company_professional_idx(company_id, preferred_professional_id),
  CONSTRAINT client_preferences_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT client_preferences_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT client_preferences_professional_fk FOREIGN KEY(preferred_professional_id) REFERENCES professionals(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_photos (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
  disk VARCHAR(40) NOT NULL DEFAULT 'local', path VARCHAR(255) NOT NULL,
  caption VARCHAR(180) NULL, taken_at DATE NULL, uploaded_by_user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX client_photos_company_client_created_idx(company_id, client_id, created_at),
  CONSTRAINT client_photos_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT client_photos_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT client_photos_user_fk FOREIGN KEY(uploaded_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_notes (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
  note_type ENUM('general','service','contact') NOT NULL DEFAULT 'general', content TEXT NOT NULL,
  created_by_user_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX client_notes_company_client_created_idx(company_id, client_id, created_at),
  CONSTRAINT client_notes_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT client_notes_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT client_notes_user_fk FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_contact_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
  channel ENUM('whatsapp','phone','email','in_person','other') NOT NULL,
  direction ENUM('outbound','inbound') NOT NULL DEFAULT 'outbound',
  subject VARCHAR(180) NULL, notes TEXT NULL, contacted_at TIMESTAMP NOT NULL,
  created_by_user_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX client_contact_logs_company_client_contacted_idx(company_id, client_id, contacted_at),
  CONSTRAINT client_contact_logs_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT client_contact_logs_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT client_contact_logs_user_fk FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.6.0 - recorrência, fidelidade, pacotes, clube, cupons e indicações
CREATE TABLE IF NOT EXISTS loyalty_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL UNIQUE,
  enabled TINYINT(1) NOT NULL DEFAULT 1, points_per_currency DECIMAL(8,2) NOT NULL DEFAULT 1,
  currency_per_point DECIMAL(10,4) NOT NULL DEFAULT 0.1000, minimum_redeem_points INT UNSIGNED NOT NULL DEFAULT 50,
  referrer_reward_points INT UNSIGNED NOT NULL DEFAULT 50, referred_reward_points INT UNSIGNED NOT NULL DEFAULT 25,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT loyalty_settings_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_accounts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL UNIQUE,
  points_balance INT NOT NULL DEFAULT 0, lifetime_earned BIGINT UNSIGNED NOT NULL DEFAULT 0, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX loyalty_accounts_company_balance_idx(company_id, points_balance),
  CONSTRAINT loyalty_accounts_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT loyalty_accounts_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_packages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL,
  description TEXT NULL, price DECIMAL(12,2) NOT NULL, validity_days SMALLINT UNSIGNED NOT NULL DEFAULT 90, active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX service_packages_company_active_idx(company_id, active),
  CONSTRAINT service_packages_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS service_package_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, package_id BIGINT UNSIGNED NOT NULL, service_id BIGINT UNSIGNED NOT NULL,
  quantity SMALLINT UNSIGNED NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, UNIQUE KEY service_package_items_unique(package_id,service_id),
  CONSTRAINT service_package_items_package_fk FOREIGN KEY(package_id) REFERENCES service_packages(id) ON DELETE CASCADE,
  CONSTRAINT service_package_items_service_fk FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, name VARCHAR(120) NOT NULL, description TEXT NULL,
  price DECIMAL(12,2) NOT NULL, cycle_days SMALLINT UNSIGNED NOT NULL DEFAULT 30, active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX membership_plans_company_active_idx(company_id,active),
  CONSTRAINT membership_plans_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS membership_plan_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, membership_plan_id BIGINT UNSIGNED NOT NULL, service_id BIGINT UNSIGNED NOT NULL,
  quantity_per_cycle SMALLINT UNSIGNED NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY membership_plan_items_unique(membership_plan_id,service_id),
  CONSTRAINT membership_plan_items_plan_fk FOREIGN KEY(membership_plan_id) REFERENCES membership_plans(id) ON DELETE CASCADE,
  CONSTRAINT membership_plan_items_service_fk FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS recurrence_sales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL, client_id BIGINT UNSIGNED NOT NULL,
  sale_type ENUM('package','membership') NOT NULL, amount DECIMAL(12,2) NOT NULL,
  payment_method ENUM('cash','pix','debit_card','credit_card','bank_transfer','other') NOT NULL,
  cash_register_id BIGINT UNSIGNED NULL, paid_at TIMESTAMP NOT NULL, sold_by_user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX recurrence_sales_company_paid_idx(company_id,paid_at),
  CONSTRAINT recurrence_sales_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT recurrence_sales_branch_fk FOREIGN KEY(branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT recurrence_sales_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE RESTRICT,
  CONSTRAINT recurrence_sales_cash_fk FOREIGN KEY(cash_register_id) REFERENCES cash_registers(id) ON DELETE SET NULL,
  CONSTRAINT recurrence_sales_user_fk FOREIGN KEY(sold_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_packages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
  package_id BIGINT UNSIGNED NOT NULL, recurrence_sale_id BIGINT UNSIGNED NULL,
  status ENUM('active','exhausted','expired','cancelled') NOT NULL DEFAULT 'active', purchased_at TIMESTAMP NOT NULL, expires_at DATE NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX client_packages_company_client_status_idx(company_id,client_id,status),
  CONSTRAINT client_packages_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT client_packages_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT client_packages_package_fk FOREIGN KEY(package_id) REFERENCES service_packages(id) ON DELETE RESTRICT,
  CONSTRAINT client_packages_sale_fk FOREIGN KEY(recurrence_sale_id) REFERENCES recurrence_sales(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS client_memberships (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
  membership_plan_id BIGINT UNSIGNED NOT NULL, recurrence_sale_id BIGINT UNSIGNED NULL,
  status ENUM('active','paused','cancelled','expired') NOT NULL DEFAULT 'active', started_at DATE NOT NULL,
  current_period_start DATE NOT NULL, current_period_end DATE NOT NULL, auto_renew TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX client_memberships_company_client_status_idx(company_id,client_id,status),
  CONSTRAINT client_memberships_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT client_memberships_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT client_memberships_plan_fk FOREIGN KEY(membership_plan_id) REFERENCES membership_plans(id) ON DELETE RESTRICT,
  CONSTRAINT client_memberships_sale_fk FOREIGN KEY(recurrence_sale_id) REFERENCES recurrence_sales(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupons (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, code VARCHAR(40) NOT NULL, name VARCHAR(120) NOT NULL,
  discount_type ENUM('percentage','fixed') NOT NULL, discount_value DECIMAL(12,2) NOT NULL,
  minimum_order_value DECIMAL(12,2) NOT NULL DEFAULT 0, maximum_discount DECIMAL(12,2) NULL,
  starts_at TIMESTAMP NULL, ends_at TIMESTAMP NULL, max_redemptions INT UNSIGNED NULL, max_per_client INT UNSIGNED NOT NULL DEFAULT 1,
  active TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY coupons_company_code_unique(company_id,code), CONSTRAINT coupons_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE orders ADD COLUMN discount_amount DECIMAL(12,2) NOT NULL DEFAULT 0 AFTER subtotal;

CREATE TABLE IF NOT EXISTS order_adjustments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
  type ENUM('coupon','package','membership','loyalty') NOT NULL, amount DECIMAL(12,2) NOT NULL, description VARCHAR(180) NOT NULL,
  coupon_id BIGINT UNSIGNED NULL, client_package_id BIGINT UNSIGNED NULL, client_membership_id BIGINT UNSIGNED NULL, loyalty_points INT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX order_adjustments_order_type_idx(order_id,type),
  CONSTRAINT order_adjustments_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT order_adjustments_order_fk FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT order_adjustments_coupon_fk FOREIGN KEY(coupon_id) REFERENCES coupons(id) ON DELETE SET NULL,
  CONSTRAINT order_adjustments_package_fk FOREIGN KEY(client_package_id) REFERENCES client_packages(id) ON DELETE SET NULL,
  CONSTRAINT order_adjustments_membership_fk FOREIGN KEY(client_membership_id) REFERENCES client_memberships(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS benefit_usages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
  service_id BIGINT UNSIGNED NOT NULL, client_package_id BIGINT UNSIGNED NULL, client_membership_id BIGINT UNSIGNED NULL,
  quantity SMALLINT UNSIGNED NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT benefit_usages_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT benefit_usages_order_fk FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT benefit_usages_service_fk FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE RESTRICT,
  CONSTRAINT benefit_usages_package_fk FOREIGN KEY(client_package_id) REFERENCES client_packages(id) ON DELETE SET NULL,
  CONSTRAINT benefit_usages_membership_fk FOREIGN KEY(client_membership_id) REFERENCES client_memberships(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS coupon_redemptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, coupon_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NOT NULL UNIQUE, discount_amount DECIMAL(12,2) NOT NULL, redeemed_at TIMESTAMP NOT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX coupon_redemptions_coupon_client_idx(coupon_id,client_id),
  CONSTRAINT coupon_redemptions_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT coupon_redemptions_coupon_fk FOREIGN KEY(coupon_id) REFERENCES coupons(id) ON DELETE RESTRICT,
  CONSTRAINT coupon_redemptions_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT coupon_redemptions_order_fk FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NOT NULL,
  order_id BIGINT UNSIGNED NULL, points INT NOT NULL, balance_after INT NOT NULL,
  type ENUM('earn','redeem','referral','adjustment') NOT NULL, reason VARCHAR(180) NOT NULL, created_by_user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX loyalty_movements_company_client_created_idx(company_id,client_id,created_at),
  CONSTRAINT loyalty_movements_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT loyalty_movements_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT loyalty_movements_order_fk FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT loyalty_movements_user_fk FOREIGN KEY(created_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS referrals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, referrer_client_id BIGINT UNSIGNED NOT NULL,
  referred_client_id BIGINT UNSIGNED NOT NULL UNIQUE, code VARCHAR(24) NOT NULL,
  status ENUM('pending','rewarded','cancelled') NOT NULL DEFAULT 'pending', rewarded_order_id BIGINT UNSIGNED NULL, rewarded_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, INDEX referrals_company_code_idx(company_id,code),
  CONSTRAINT referrals_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT referrals_referrer_fk FOREIGN KEY(referrer_client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT referrals_referred_fk FOREIGN KEY(referred_client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT referrals_order_fk FOREIGN KEY(rewarded_order_id) REFERENCES orders(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PRUMO v0.7.0 - automation and relationship
ALTER TABLE clients
  ADD COLUMN marketing_opt_in TINYINT(1) NOT NULL DEFAULT 0 AFTER notes,
  ADD COLUMN marketing_opt_in_at TIMESTAMP NULL AFTER marketing_opt_in,
  ADD COLUMN marketing_opt_out_at TIMESTAMP NULL AFTER marketing_opt_in_at,
  ADD INDEX clients_company_marketing_idx(company_id,marketing_opt_in);

CREATE TABLE IF NOT EXISTS automation_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL,
  enabled TINYINT(1) NOT NULL DEFAULT 1, confirmation_enabled TINYINT(1) NOT NULL DEFAULT 1,
  reminder_24h_enabled TINYINT(1) NOT NULL DEFAULT 1, reminder_2h_enabled TINYINT(1) NOT NULL DEFAULT 1,
  recovery_enabled TINYINT(1) NOT NULL DEFAULT 1, birthday_enabled TINYINT(1) NOT NULL DEFAULT 1,
  waitlist_enabled TINYINT(1) NOT NULL DEFAULT 1, conversation_enabled TINYINT(1) NOT NULL DEFAULT 0, client_cancel_min_hours SMALLINT UNSIGNED NOT NULL DEFAULT 2,
  delivery_mode ENUM('manual','webhook') NOT NULL DEFAULT 'manual', connector_type VARCHAR(30) NOT NULL DEFAULT 'standard_webhook',
  webhook_url VARCHAR(500) NULL, webhook_token TEXT NULL, conversation_token TEXT NULL, api_auth_type VARCHAR(20) NOT NULL DEFAULT 'bearer', api_auth_header VARCHAR(80) NULL,
  api_instance_id VARCHAR(190) NULL, api_instance_field VARCHAR(80) NULL, api_send_path VARCHAR(255) NULL, api_status_path VARCHAR(255) NULL,
  api_phone_field VARCHAR(80) NOT NULL DEFAULT 'number', api_message_field VARCHAR(80) NOT NULL DEFAULT 'body',
  api_reference_field VARCHAR(80) NOT NULL DEFAULT 'externalKey', official_phone_number_id VARCHAR(190) NULL,
  official_api_version VARCHAR(20) NOT NULL DEFAULT 'v23.0', official_template_language VARCHAR(15) NOT NULL DEFAULT 'pt_BR', official_templates JSON NULL,
  confirmation_template TEXT NULL, reminder_template TEXT NULL, recovery_template TEXT NULL, birthday_template TEXT NULL, waitlist_template TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL, UNIQUE KEY automation_settings_company_unique(company_id),
  CONSTRAINT automation_settings_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS waitlist_entries (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, branch_id BIGINT UNSIGNED NULL,
  client_id BIGINT UNSIGNED NOT NULL, service_id BIGINT UNSIGNED NOT NULL, professional_id BIGINT UNSIGNED NULL,
  desired_from DATE NOT NULL, desired_until DATE NOT NULL, day_period ENUM('any','morning','afternoon','evening') NOT NULL DEFAULT 'any',
  status ENUM('waiting','contacted','booked','cancelled','expired') NOT NULL DEFAULT 'waiting', priority SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  notes TEXT NULL, last_contacted_at TIMESTAMP NULL, appointment_id BIGINT UNSIGNED NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX waitlist_company_status_dates_idx(company_id,status,desired_from,desired_until),
  CONSTRAINT waitlist_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT waitlist_branch_fk FOREIGN KEY(branch_id) REFERENCES branches(id) ON DELETE SET NULL,
  CONSTRAINT waitlist_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT waitlist_service_fk FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE RESTRICT,
  CONSTRAINT waitlist_professional_fk FOREIGN KEY(professional_id) REFERENCES professionals(id) ON DELETE SET NULL,
  CONSTRAINT waitlist_appointment_fk FOREIGN KEY(appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS message_outbox (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NULL,
  appointment_id BIGINT UNSIGNED NULL, waitlist_entry_id BIGINT UNSIGNED NULL,
  type ENUM('confirmation','reminder_24h','reminder_2h','recovery','birthday','waitlist','conversation') NOT NULL,
  channel ENUM('whatsapp') NOT NULL DEFAULT 'whatsapp', delivery_mode ENUM('manual','webhook') NOT NULL DEFAULT 'manual',
  status ENUM('pending','sending','sent','failed','cancelled') NOT NULL DEFAULT 'pending', recipient VARCHAR(40) NOT NULL,
  message TEXT NOT NULL, scheduled_for TIMESTAMP NOT NULL, attempted_at TIMESTAMP NULL, sent_at TIMESTAMP NULL,
  attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0, dedupe_key VARCHAR(190) NOT NULL, context JSON NULL,
  provider_response TEXT NULL, error_message TEXT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY message_outbox_dedupe_unique(dedupe_key), INDEX message_outbox_company_status_schedule_idx(company_id,status,scheduled_for),
  INDEX message_outbox_appointment_type_idx(appointment_id,type),
  CONSTRAINT message_outbox_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT message_outbox_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE SET NULL,
  CONSTRAINT message_outbox_appointment_fk FOREIGN KEY(appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,
  CONSTRAINT message_outbox_waitlist_fk FOREIGN KEY(waitlist_entry_id) REFERENCES waitlist_entries(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v2.7.0 - reputacao e atendimento conversacional
CREATE TABLE IF NOT EXISTS appointment_reviews (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, appointment_id BIGINT UNSIGNED NOT NULL UNIQUE,
  client_id BIGINT UNSIGNED NOT NULL, professional_id BIGINT UNSIGNED NOT NULL, service_id BIGINT UNSIGNED NULL,
  rating TINYINT UNSIGNED NOT NULL, comment VARCHAR(500) NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX appointment_reviews_company_professional_created_idx(company_id,professional_id,created_at),
  CONSTRAINT appointment_reviews_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT appointment_reviews_appointment_fk FOREIGN KEY(appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  CONSTRAINT appointment_reviews_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE CASCADE,
  CONSTRAINT appointment_reviews_professional_fk FOREIGN KEY(professional_id) REFERENCES professionals(id) ON DELETE CASCADE,
  CONSTRAINT appointment_reviews_service_fk FOREIGN KEY(service_id) REFERENCES services(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS whatsapp_conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, client_id BIGINT UNSIGNED NULL, phone VARCHAR(20) NOT NULL,
  state VARCHAR(40) NOT NULL DEFAULT 'idle', context JSON NULL, last_inbound_id VARCHAR(190) NULL, last_response TEXT NULL,
  last_inbound_at TIMESTAMP NULL, last_outbound_at TIMESTAMP NULL, expires_at TIMESTAMP NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY whatsapp_conversations_company_phone_unique(company_id,phone), INDEX whatsapp_conversations_company_expires_idx(company_id,expires_at),
  CONSTRAINT whatsapp_conversations_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT whatsapp_conversations_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS whatsapp_inbound_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, message_id VARCHAR(190) NOT NULL, phone VARCHAR(20) NOT NULL,
  response TEXT NULL, received_at TIMESTAMP NOT NULL, created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  UNIQUE KEY whatsapp_inbound_company_message_unique(company_id,message_id), INDEX whatsapp_inbound_company_received_idx(company_id,received_at),
  CONSTRAINT whatsapp_inbound_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_payment_settings (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL UNIQUE,
  mercadopago_pix_enabled TINYINT(1) NOT NULL DEFAULT 0, mercadopago_access_token TEXT NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT company_payment_settings_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS merchant_payment_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, company_id BIGINT UNSIGNED NOT NULL, order_id BIGINT UNSIGNED NOT NULL,
  provider VARCHAR(30) NOT NULL DEFAULT 'mercadopago', provider_payment_id VARCHAR(100) NULL UNIQUE, idempotency_key CHAR(36) NOT NULL UNIQUE,
  external_reference VARCHAR(190) NOT NULL UNIQUE, amount DECIMAL(10,2) NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'pending', provider_status VARCHAR(50) NULL,
  qr_code TEXT NULL, qr_code_base64 LONGTEXT NULL, ticket_url TEXT NULL, expires_at TIMESTAMP NULL, last_checked_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX merchant_pay_company_status_idx(company_id,status,created_at), INDEX merchant_pay_order_status_idx(order_id,status),
  CONSTRAINT merchant_payment_requests_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT merchant_payment_requests_order_fk FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.8.0 - SaaS, assinaturas e administracao da plataforma
CREATE TABLE IF NOT EXISTS saas_plans (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) NOT NULL UNIQUE,
  description TEXT NULL,
  monthly_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  trial_days SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  max_branches SMALLINT UNSIGNED NULL,
  max_users SMALLINT UNSIGNED NULL,
  max_professionals SMALLINT UNSIGNED NULL,
  max_monthly_appointments INT UNSIGNED NULL,
  features JSON NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS platform_admins (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL UNIQUE,
  super_admin TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  CONSTRAINT platform_admins_user_fk FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS company_subscriptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL UNIQUE,
  saas_plan_id BIGINT UNSIGNED NULL,
  status ENUM('trial','active','past_due','suspended','cancelled') NOT NULL DEFAULT 'trial',
  started_at TIMESTAMP NULL,
  trial_ends_at TIMESTAMP NULL,
  current_period_start TIMESTAMP NULL,
  current_period_end TIMESTAMP NULL,
  grace_until TIMESTAMP NULL,
  suspended_at TIMESTAMP NULL,
  cancelled_at TIMESTAMP NULL,
  manual_notes TEXT NULL,
  updated_by_platform_admin_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL, updated_at TIMESTAMP NULL,
  INDEX company_subscriptions_status_period_idx(status,current_period_end),
  CONSTRAINT company_subscriptions_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT company_subscriptions_plan_fk FOREIGN KEY(saas_plan_id) REFERENCES saas_plans(id) ON DELETE SET NULL,
  CONSTRAINT company_subscriptions_admin_fk FOREIGN KEY(updated_by_platform_admin_id) REFERENCES platform_admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS platform_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  platform_admin_id BIGINT UNSIGNED NULL,
  company_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(100) NULL,
  entity_id BIGINT UNSIGNED NULL,
  metadata JSON NULL,
  ip_address VARCHAR(45) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX platform_audit_company_created_idx(company_id,created_at),
  INDEX platform_audit_action_created_idx(action,created_at),
  CONSTRAINT platform_audit_admin_fk FOREIGN KEY(platform_admin_id) REFERENCES platform_admins(id) ON DELETE SET NULL,
  CONSTRAINT platform_audit_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v0.9.0 - seguranca, LGPD operacional, auditoria e prontidao de producao
ALTER TABLE users
  ADD COLUMN last_login_at TIMESTAMP NULL AFTER active,
  ADD COLUMN last_login_ip VARCHAR(45) NULL AFTER last_login_at,
  ADD INDEX users_company_role_active_idx(company_id,role,active);

CREATE TABLE IF NOT EXISTS tenant_audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NULL,
  route_name VARCHAR(150) NULL,
  method VARCHAR(10) NOT NULL,
  path VARCHAR(500) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX tenant_audit_company_created_idx(company_id,created_at),
  INDEX tenant_audit_user_created_idx(user_id,created_at),
  CONSTRAINT tenant_audit_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT tenant_audit_user_fk FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS security_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NULL,
  user_id BIGINT UNSIGNED NULL,
  email VARCHAR(190) NULL,
  event VARCHAR(80) NOT NULL,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(500) NULL,
  metadata JSON NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX security_events_company_created_idx(company_id,created_at),
  INDEX security_events_event_created_idx(event,created_at),
  INDEX security_events_email_created_idx(email,created_at),
  CONSTRAINT security_events_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE SET NULL,
  CONSTRAINT security_events_user_fk FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS data_privacy_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  company_id BIGINT UNSIGNED NOT NULL,
  client_id BIGINT UNSIGNED NULL,
  requested_by_user_id BIGINT UNSIGNED NULL,
  type ENUM('export','anonymize') NOT NULL,
  status ENUM('completed','blocked','cancelled') NOT NULL DEFAULT 'completed',
  notes TEXT NULL,
  completed_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX privacy_company_type_created_idx(company_id,type,created_at),
  CONSTRAINT privacy_company_fk FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT privacy_client_fk FOREIGN KEY(client_id) REFERENCES clients(id) ON DELETE SET NULL,
  CONSTRAINT privacy_requested_by_fk FOREIGN KEY(requested_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE clients ADD INDEX clients_company_active_created_idx(company_id,active,created_at);
ALTER TABLE appointments ADD INDEX appointments_company_status_scheduled_idx(company_id,status,scheduled_at);
ALTER TABLE orders ADD INDEX orders_company_closed_idx(company_id,closed_at);

-- v1.0.2 - schema inalterado; hotfix de credencial administrativa interativa no Windows
CREATE TABLE IF NOT EXISTS company_profiles (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  public_phone VARCHAR(30) NULL,
  public_whatsapp VARCHAR(30) NULL,
  public_email VARCHAR(150) NULL,
  city VARCHAR(100) NULL,
  state CHAR(2) NULL,
  tagline VARCHAR(160) NULL,
  booking_intro TEXT NULL,
  booking_enabled TINYINT(1) NOT NULL DEFAULT 1,
  onboarding_completed_at TIMESTAMP NULL,
  onboarding_completed_by_user_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  UNIQUE KEY company_profiles_company_id_unique (company_id),
  KEY company_profiles_booking_onboarding_idx (booking_enabled,onboarding_completed_at),
  CONSTRAINT company_profiles_company_id_foreign FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT company_profiles_onboarding_user_foreign FOREIGN KEY (onboarding_completed_by_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v1.0.7 - schema estrutural preservado; migration 008 agora retoma estado parcial e usa indice curto da lista de espera

-- v1.0.8 - sem alteração de schema; hotfix de views/contratos Blade e onboarding.


-- v1.2.0 - eventos de cobrança SaaS
CREATE TABLE IF NOT EXISTS saas_billing_events (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  type VARCHAR(40) NOT NULL,
  amount DECIMAL(12,2) NULL,
  status VARCHAR(40) NOT NULL DEFAULT 'pending',
  reference VARCHAR(255) NULL,
  metadata JSON NULL,
  occurred_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  KEY saas_billing_events_company_id_status_index (company_id,status),
  CONSTRAINT saas_billing_events_company_id_foreign FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- v1.2.3 - solicitações comerciais de alteração de plano
CREATE TABLE IF NOT EXISTS saas_plan_change_requests (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id BIGINT UNSIGNED NOT NULL,
  current_plan_id BIGINT UNSIGNED NULL,
  requested_plan_id BIGINT UNSIGNED NOT NULL,
  requested_by_user_id BIGINT UNSIGNED NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'pending',
  message TEXT NULL,
  reviewed_by_platform_admin_id BIGINT UNSIGNED NULL,
  reviewed_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id),
  KEY saas_plan_change_requests_company_id_status_index (company_id,status),
  KEY saas_plan_change_requests_requested_plan_id_status_index (requested_plan_id,status),
  CONSTRAINT saas_plan_change_requests_company_id_foreign FOREIGN KEY (company_id) REFERENCES companies(id) ON DELETE CASCADE,
  CONSTRAINT saas_plan_change_requests_current_plan_id_foreign FOREIGN KEY (current_plan_id) REFERENCES saas_plans(id) ON DELETE SET NULL,
  CONSTRAINT saas_plan_change_requests_requested_plan_id_foreign FOREIGN KEY (requested_plan_id) REFERENCES saas_plans(id) ON DELETE RESTRICT,
  CONSTRAINT saas_plan_change_requests_requested_by_user_id_foreign FOREIGN KEY (requested_by_user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT saas_plan_change_requests_reviewed_by_platform_admin_id_foreign FOREIGN KEY (reviewed_by_platform_admin_id) REFERENCES platform_admins(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v2.7.29 - configuração global do Financeiro SaaS (snapshot de referência; migrations são a fonte de verdade)
CREATE TABLE IF NOT EXISTS saas_billing_settings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  mercadopago_enabled TINYINT(1) NULL,
  recurring_enabled TINYINT(1) NULL,
  mercadopago_access_token TEXT NULL,
  mercadopago_webhook_secret TEXT NULL,
  webhook_tolerance_seconds INT UNSIGNED NULL,
  invoice_lead_days SMALLINT UNSIGNED NULL,
  grace_days SMALLINT UNSIGNED NULL,
  last_connection_test_at TIMESTAMP NULL,
  last_connection_test_status VARCHAR(20) NULL,
  last_connection_test_message VARCHAR(500) NULL,
  last_monitor_run_at TIMESTAMP NULL,
  last_monitor_status VARCHAR(20) NULL,
  last_monitor_summary JSON NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- v2.7.32 - hardening comercial de segurança
-- OTPs de baixa entropia passam a usar hash lento; code_hash ampliado para VARCHAR(191).
-- Demais alterações desta release são de aplicação/configuração; migrations são a fonte de verdade.
