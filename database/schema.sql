SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS=0;

DROP TABLE IF EXISTS audit_logs;
DROP TABLE IF EXISTS website_messages;
DROP TABLE IF EXISTS website_stories;
DROP TABLE IF EXISTS website_order_items;
DROP TABLE IF EXISTS website_orders;
DROP TABLE IF EXISTS notification_templates;
DROP TABLE IF EXISTS user_stock_locations;
DROP TABLE IF EXISTS currencies;
DROP TABLE IF EXISTS customer_payment_tokens;
DROP TABLE IF EXISTS role_permissions;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS tasks;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS payrolls;
DROP TABLE IF EXISTS employee_leaves;
DROP TABLE IF EXISTS leave_types;
DROP TABLE IF EXISTS holidays;
DROP TABLE IF EXISTS attendances;
DROP TABLE IF EXISTS office_shifts;
DROP TABLE IF EXISTS employees;
DROP TABLE IF EXISTS designations;
DROP TABLE IF EXISTS departments;
DROP TABLE IF EXISTS companies;
DROP TABLE IF EXISTS purchase_return_items;
DROP TABLE IF EXISTS purchase_payments;
DROP TABLE IF EXISTS purchase_returns;
DROP TABLE IF EXISTS shipments;
DROP TABLE IF EXISTS quotation_items;
DROP TABLE IF EXISTS quotations;
DROP TABLE IF EXISTS money_transfers;
DROP TABLE IF EXISTS deposits;
DROP TABLE IF EXISTS deposit_categories;
DROP TABLE IF EXISTS expense_categories;
DROP TABLE IF EXISTS product_serials;
DROP TABLE IF EXISTS combo_items;
DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS units;
DROP TABLE IF EXISTS brands;
DROP TABLE IF EXISTS payment_batches;
DROP TABLE IF EXISTS account_transactions;
DROP TABLE IF EXISTS accounts;
DROP TABLE IF EXISTS campaigns;
DROP TABLE IF EXISTS order_refund_payments;
DROP TABLE IF EXISTS refund_request_payments;
DROP TABLE IF EXISTS refund_request_items;
DROP TABLE IF EXISTS refund_requests;
DROP TABLE IF EXISTS order_refund_items;
DROP TABLE IF EXISTS order_refunds;
DROP TABLE IF EXISTS customer_care_tasks;
DROP TABLE IF EXISTS wastage;
DROP TABLE IF EXISTS stock_counts;
DROP TABLE IF EXISTS recipe_items;
DROP TABLE IF EXISTS stock_movements;
DROP TABLE IF EXISTS purchase_items;
DROP TABLE IF EXISTS purchases;
DROP TABLE IF EXISTS expenses;
DROP TABLE IF EXISTS debt_payments;
DROP TABLE IF EXISTS debts;
DROP TABLE IF EXISTS vouchers;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS pos_tables;
DROP TABLE IF EXISTS sale_return_payments;
DROP TABLE IF EXISTS layaway_plans;
DROP TABLE IF EXISTS sale_return_items;
DROP TABLE IF EXISTS sale_returns;
DROP TABLE IF EXISTS sale_items;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS shift_stock_openings;
DROP TABLE IF EXISTS shifts;
DROP TABLE IF EXISTS product_stock;
DROP TABLE IF EXISTS stock_locations;
DROP TABLE IF EXISTS product_images;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS settings;

CREATE TABLE settings (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  setting_key VARCHAR(120) NOT NULL,
  setting_value TEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_settings_key (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','accountant','cashier','storekeeper','customer_care','waiter','bartender','chef','hookah') NOT NULL DEFAULT 'cashier',
  phone VARCHAR(50) NULL,
  language ENUM('en','fr') NOT NULL DEFAULT 'en',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id), UNIQUE KEY uq_users_email (email), KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE accounts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  payment_method ENUM('cash','momo','orange','card','bank','other') NOT NULL DEFAULT 'cash',
  opening_balance DECIMAL(14,2) NOT NULL DEFAULT 0,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_account_method(payment_method), KEY idx_account_active(is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE account_transactions (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  account_id INT UNSIGNED NOT NULL,
  direction ENUM('in','out') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reference_type VARCHAR(50) NULL,
  reference_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_at_account(account_id), KEY idx_at_created(created_at),
  CONSTRAINT fk_at_account FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_at_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(140) NOT NULL,
  phone VARCHAR(60) NULL,
  email VARCHAR(190) NULL,
  tax_number VARCHAR(80) NULL,
  town VARCHAR(120) NULL,
  quarter VARCHAR(120) NULL,
  address TEXT NULL,
  birthday DATE NULL,
  loyalty_points INT NOT NULL DEFAULT 0,
  loyalty_level VARCHAR(50) NULL,
  preferred_item VARCHAR(160) NULL,
  notes TEXT NULL,
  total_spent DECIMAL(14,2) NOT NULL DEFAULT 0,
  last_visit_at DATETIME NULL,
  referral_code VARCHAR(60) NULL,
  vip_tier VARCHAR(20) NULL DEFAULT 'bronze',
  loyalty_points_balance INT NOT NULL DEFAULT 0,
  referred_by INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_customer_phone(phone), KEY idx_customer_active(is_active), KEY idx_customer_town(town), KEY idx_customer_quarter(quarter),
  KEY idx_customer_referred_by(referred_by),
  CONSTRAINT fk_customer_referred_by FOREIGN KEY(referred_by) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE campaigns (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  audience ENUM('all','inactive','loyal','birthday') NOT NULL DEFAULT 'all',
  message TEXT NOT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  status ENUM('draft','active','completed','cancelled') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_campaign_status(status),
  CONSTRAINT fk_campaign_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE whatsapp_broadcasts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  broadcast_code VARCHAR(60) NOT NULL,
  name VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  audience ENUM('all','town','quarter','selected') NOT NULL DEFAULT 'all',
  town VARCHAR(120) NULL,
  quarter VARCHAR(120) NULL,
  status ENUM('draft','active','completed','cancelled') NOT NULL DEFAULT 'draft',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_whatsapp_broadcast_code(broadcast_code), KEY idx_whatsapp_broadcast_status(status),
  CONSTRAINT fk_whatsapp_broadcast_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE whatsapp_broadcast_recipients (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  broadcast_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  phone_normalized VARCHAR(40) NOT NULL,
  status ENUM('pending','opened','sent','skipped') NOT NULL DEFAULT 'pending',
  opened_at DATETIME NULL,
  sent_at DATETIME NULL,
  note VARCHAR(255) NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_whatsapp_recipient(broadcast_id,customer_id), KEY idx_whatsapp_recipient_status(broadcast_id,status),
  CONSTRAINT fk_whatsapp_recipient_broadcast FOREIGN KEY(broadcast_id) REFERENCES whatsapp_broadcasts(id) ON DELETE CASCADE,
  CONSTRAINT fk_whatsapp_recipient_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE suppliers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  phone VARCHAR(60) NULL,
  email VARCHAR(190) NULL,
  tax_number VARCHAR(80) NULL,
  address TEXT NULL,
  notes TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  name_fr VARCHAR(120) NULL,
  business_scope ENUM('retail','hospitality','both') NOT NULL DEFAULT 'both',
  destination ENUM('none','bar','kitchen','hookah') NOT NULL DEFAULT 'none',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), KEY idx_categories_scope(business_scope), KEY idx_categories_destination(destination)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE products (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  category_id INT UNSIGNED NULL,
  sku VARCHAR(80) NULL,
  barcode VARCHAR(120) NULL,
  name VARCHAR(160) NOT NULL,
  name_fr VARCHAR(160) NULL,
  image_path VARCHAR(255) NULL,
  website_visible TINYINT(1) NOT NULL DEFAULT 1,
  website_featured TINYINT(1) NOT NULL DEFAULT 0,
  website_description TEXT NULL,
  website_specs TEXT NULL,
  website_sort_order INT NOT NULL DEFAULT 0,
  brand VARCHAR(120) NULL,
  tax_rate DECIMAL(8,3) NOT NULL DEFAULT 0,
  tax_method ENUM('inclusive','exclusive') NOT NULL DEFAULT 'inclusive',
  barcode_type VARCHAR(30) NOT NULL DEFAULT 'CODE128',
  not_for_sale TINYINT(1) NOT NULL DEFAULT 0,
  warranty_days INT UNSIGNED NOT NULL DEFAULT 0,
  track_serial TINYINT(1) NOT NULL DEFAULT 0,
  item_type ENUM('retail','menu','ingredient','service') NOT NULL DEFAULT 'retail',
  unit VARCHAR(40) NOT NULL DEFAULT 'unit',
  sale_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  track_stock TINYINT(1) NOT NULL DEFAULT 1,
  low_stock_threshold DECIMAL(14,3) NOT NULL DEFAULT 10,
  expiry_tracking TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_product_sku(sku), UNIQUE KEY uq_product_barcode(barcode), KEY idx_product_name(name), KEY idx_product_category(category_id),
  CONSTRAINT fk_product_category FOREIGN KEY(category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_images (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  image_path VARCHAR(255) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_product_images_product(product_id), KEY idx_product_images_sort(product_id,sort_order,id),
  CONSTRAINT fk_product_images_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_locations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  location_type ENUM('warehouse','store','bar','kitchen','shop') NOT NULL DEFAULT 'store',
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_stock (
  product_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL DEFAULT 0,
  expiry_date DATE NULL,
  PRIMARY KEY(product_id,location_id),
  CONSTRAINT fk_ps_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_ps_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shifts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shift_code VARCHAR(60) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  opening_cash DECIMAL(14,2) NOT NULL DEFAULT 0,
  opening_momo DECIMAL(14,2) NOT NULL DEFAULT 0,
  opening_orange DECIMAL(14,2) NOT NULL DEFAULT 0,
  opening_card DECIMAL(14,2) NOT NULL DEFAULT 0,
  opening_bank DECIMAL(14,2) NOT NULL DEFAULT 0,
  counted_cash DECIMAL(14,2) NULL,
  counted_momo DECIMAL(14,2) NULL,
  counted_orange DECIMAL(14,2) NULL,
  counted_card DECIMAL(14,2) NULL,
  counted_bank DECIMAL(14,2) NULL,
  expected_cash DECIMAL(14,2) NULL,
  expected_momo DECIMAL(14,2) NULL,
  expected_orange DECIMAL(14,2) NULL,
  expected_card DECIMAL(14,2) NULL,
  expected_bank DECIMAL(14,2) NULL,
  difference_cash DECIMAL(14,2) NULL,
  difference_momo DECIMAL(14,2) NULL,
  difference_orange DECIMAL(14,2) NULL,
  difference_card DECIMAL(14,2) NULL,
  difference_bank DECIMAL(14,2) NULL,
  status ENUM('open','closed','reconciled') NOT NULL DEFAULT 'open',
  note TEXT NULL,
  reconciliation_note TEXT NULL,
  reconciliation_result ENUM('balanced','shortage','overage') NULL,
  variance_reason TEXT NULL,
  reconciled_by INT UNSIGNED NULL,
  opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  reconciled_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_shift_code(shift_code), KEY idx_shift_user(user_id), KEY idx_shift_status(status),
  CONSTRAINT fk_shift_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_shift_reconciled_by FOREIGN KEY(reconciled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shift_stock_openings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  shift_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  opening_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
  PRIMARY KEY(id), UNIQUE KEY uq_shift_stock_opening(shift_id,product_id,location_id), KEY idx_shift_stock_product(product_id),
  CONSTRAINT fk_shift_stock_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE CASCADE,
  CONSTRAINT fk_shift_stock_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_shift_stock_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_shifts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  stock_shift_code VARCHAR(60) NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  opening_movement_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
  closing_movement_id BIGINT UNSIGNED NULL,
  status ENUM('open','closed','reconciled') NOT NULL DEFAULT 'open',
  note TEXT NULL,
  reconciliation_result ENUM('balanced','shortage','overage') NULL,
  variance_reason TEXT NULL,
  reconciliation_note TEXT NULL,
  reconciled_by INT UNSIGNED NULL,
  opened_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  closed_at DATETIME NULL,
  reconciled_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_stock_shift_code(stock_shift_code), KEY idx_stock_shift_user(user_id), KEY idx_stock_shift_location(location_id), KEY idx_stock_shift_status(status),
  CONSTRAINT fk_stock_shift_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_stock_shift_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_stock_shift_reconciled_by FOREIGN KEY(reconciled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_shift_openings (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  stock_shift_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  opening_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
  PRIMARY KEY(id), UNIQUE KEY uq_stock_shift_open_product(stock_shift_id,product_id), KEY idx_stock_shift_open_product(product_id),
  CONSTRAINT fk_stock_shift_open_shift FOREIGN KEY(stock_shift_id) REFERENCES stock_shifts(id) ON DELETE CASCADE,
  CONSTRAINT fk_stock_shift_open_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_shift_counts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  stock_shift_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  counted_qty DECIMAL(14,3) NOT NULL DEFAULT 0,
  PRIMARY KEY(id), UNIQUE KEY uq_stock_shift_count_product(stock_shift_id,product_id), KEY idx_stock_shift_count_product(product_id),
  CONSTRAINT fk_stock_shift_count_shift FOREIGN KEY(stock_shift_id) REFERENCES stock_shifts(id) ON DELETE CASCADE,
  CONSTRAINT fk_stock_shift_count_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sales (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_code VARCHAR(60) NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  cashier_id INT UNSIGNED NOT NULL,
  shift_id INT UNSIGNED NULL,
  stock_location_id INT UNSIGNED NULL,
  status ENUM('held','layaway','layaway_ready','paid','cancelled','partially_refunded','refunded') NOT NULL DEFAULT 'paid',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax DECIMAL(14,2) NOT NULL DEFAULT 0,
  shipping_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  amount_received DECIMAL(14,2) NOT NULL DEFAULT 0,
  change_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_sale_code(sale_code), KEY idx_sale_customer(customer_id), KEY idx_sale_cashier(cashier_id), KEY idx_sale_created(created_at),
  CONSTRAINT fk_sale_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sale_cashier FOREIGN KEY(cashier_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sale_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
  CONSTRAINT fk_sale_stock_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sale_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(160) NOT NULL,
  qty DECIMAL(14,3) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL,
  PRIMARY KEY(id), KEY idx_sale_item_sale(sale_id),
  CONSTRAINT fk_sale_item_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_sale_item_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE layaway_plans (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  plan_code VARCHAR(60) NOT NULL,
  sale_id INT UNSIGNED NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  stock_location_id INT UNSIGNED NOT NULL,
  status ENUM('active','ready','collected','cancelled') NOT NULL DEFAULT 'active',
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  deposit_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  balance_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  planned_installment_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  frequency ENUM('weekly','biweekly','monthly','custom') NOT NULL DEFAULT 'monthly',
  next_due_date DATE NULL,
  target_date DATE NULL,
  note TEXT NULL,
  created_by INT UNSIGNED NOT NULL,
  collected_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  fully_paid_at DATETIME NULL,
  collected_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_layaway_plan_code(plan_code), UNIQUE KEY uq_layaway_sale(sale_id),
  KEY idx_layaway_customer(customer_id), KEY idx_layaway_status(status), KEY idx_layaway_due(next_due_date),
  CONSTRAINT fk_layaway_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE CASCADE,
  CONSTRAINT fk_layaway_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_layaway_stock_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_layaway_created_by FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_layaway_collected_by FOREIGN KEY(collected_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_returns (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  return_code VARCHAR(60) NOT NULL,
  sale_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  shift_id INT UNSIGNED NULL,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  method ENUM('cash','momo','orange','card','bank','other') NOT NULL DEFAULT 'cash',
  reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_return_code(return_code),
  CONSTRAINT fk_return_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE RESTRICT,
  CONSTRAINT fk_return_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_return_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_return_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  return_id INT UNSIGNED NOT NULL,
  sale_item_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_return_item_return FOREIGN KEY(return_id) REFERENCES sale_returns(id) ON DELETE CASCADE,
  CONSTRAINT fk_return_item_sale_item FOREIGN KEY(sale_item_id) REFERENCES sale_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_return_item_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sale_return_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  return_id INT UNSIGNED NOT NULL,
  method ENUM('cash','momo','orange','card','bank') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reference VARCHAR(160) NULL,
  PRIMARY KEY(id), KEY idx_sale_return_pay_return(return_id), KEY idx_sale_return_pay_method(method),
  CONSTRAINT fk_sale_return_pay_return FOREIGN KEY(return_id) REFERENCES sale_returns(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE pos_tables (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(60) NOT NULL,
  area VARCHAR(100) NOT NULL DEFAULT 'Main Bar',
  seats INT UNSIGNED NOT NULL DEFAULT 4,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_table_name(name), KEY idx_table_area(area)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reservations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NULL,
  customer_name VARCHAR(140) NOT NULL,
  phone VARCHAR(60) NULL,
  reservation_date DATE NOT NULL,
  reservation_time TIME NOT NULL,
  guests INT UNSIGNED NOT NULL DEFAULT 2,
  area VARCHAR(100) NULL,
  table_id INT UNSIGNED NULL,
  note TEXT NULL,
  status ENUM('booked','seated','completed','cancelled') NOT NULL DEFAULT 'booked',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_reservation_date(reservation_date), KEY idx_reservation_status(status),
  CONSTRAINT fk_res_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_res_table FOREIGN KEY(table_id) REFERENCES pos_tables(id) ON DELETE SET NULL,
  CONSTRAINT fk_res_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_code VARCHAR(60) NOT NULL,
  order_type ENUM('table','counter','takeaway','delivery') NOT NULL DEFAULT 'table',
  table_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  waiter_id INT UNSIGNED NOT NULL,
  cashier_id INT UNSIGNED NULL,
  shift_id INT UNSIGNED NULL,
  guests INT UNSIGNED NOT NULL DEFAULT 1,
  status ENUM('open','sent','preparing','ready','served','wants_bill','waiting_payment','paid','cancelled') NOT NULL DEFAULT 'open',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax DECIMAL(14,2) NOT NULL DEFAULT 0,
  shipping_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_order_code(order_code), KEY idx_order_table(table_id), KEY idx_order_status(status), KEY idx_order_created(created_at),
  CONSTRAINT fk_order_table FOREIGN KEY(table_id) REFERENCES pos_tables(id) ON DELETE SET NULL,
  CONSTRAINT fk_order_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_order_waiter FOREIGN KEY(waiter_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_cashier FOREIGN KEY(cashier_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_order_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(160) NOT NULL,
  qty DECIMAL(14,3) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL,
  destination ENUM('none','bar','kitchen','hookah') NOT NULL DEFAULT 'none',
  status ENUM('draft','pending','preparing','ready','served','cancelled') NOT NULL DEFAULT 'draft',
  round_no INT UNSIGNED NOT NULL DEFAULT 0,
  note VARCHAR(255) NULL,
  sent_at DATETIME NULL,
  started_at DATETIME NULL,
  ready_at DATETIME NULL,
  served_at DATETIME NULL,
  prepared_by INT UNSIGNED NULL,
  PRIMARY KEY(id), KEY idx_oi_order(order_id), KEY idx_oi_destination(destination), KEY idx_oi_status(status),
  CONSTRAINT fk_oi_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_oi_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_oi_prepared_by FOREIGN KEY(prepared_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payment_batches (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_code VARCHAR(60) NOT NULL,
  source_type ENUM('sale','order','debt','voucher') NOT NULL,
  source_id INT UNSIGNED NOT NULL,
  shift_id INT UNSIGNED NULL,
  total_due DECIMAL(14,2) NOT NULL DEFAULT 0,
  tendered_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  applied_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  change_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  change_method ENUM('cash','momo','orange','card','bank') NULL,
  shortfall_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  debt_id INT UNSIGNED NULL,
  received_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_payment_batch_code(batch_code), KEY idx_payment_batch_source(source_type,source_id), KEY idx_payment_batch_shift(shift_id),
  CONSTRAINT fk_payment_batch_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
  CONSTRAINT fk_payment_batch_user FOREIGN KEY(received_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  batch_id INT UNSIGNED NULL,
  source_type ENUM('sale','order','debt','voucher') NOT NULL,
  source_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  tendered_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  change_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  method ENUM('cash','momo','orange','card','bank','credit','voucher') NOT NULL DEFAULT 'cash',
  reference VARCHAR(160) NULL,
  shift_id INT UNSIGNED NULL,
  received_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_payment_source(source_type,source_id), KEY idx_payment_method(method), KEY idx_payment_created(created_at), KEY idx_payment_batch(batch_id),
  CONSTRAINT fk_payment_batch FOREIGN KEY(batch_id) REFERENCES payment_batches(id) ON DELETE SET NULL,
  CONSTRAINT fk_payment_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
  CONSTRAINT fk_payment_user FOREIGN KEY(received_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refund_requests (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_code VARCHAR(60) NOT NULL,
  source_type ENUM('sale','order') NOT NULL DEFAULT 'order',
  sale_id INT UNSIGNED NULL,
  order_id INT UNSIGNED NULL,
  requested_by INT UNSIGNED NOT NULL,
  approved_by INT UNSIGNED NULL,
  status ENUM('pending','approved','rejected','processed') NOT NULL DEFAULT 'pending',
  total_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  reason TEXT NULL,
  requested_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  reviewed_at DATETIME NULL,
  processed_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_refund_request_code(request_code),
  KEY idx_refund_request_sale(sale_id), KEY idx_refund_request_order(order_id), KEY idx_refund_request_status(status),
  CONSTRAINT fk_refreq_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE RESTRICT,
  CONSTRAINT fk_refreq_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE RESTRICT,
  CONSTRAINT fk_refreq_requester FOREIGN KEY(requested_by) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_refreq_approver FOREIGN KEY(approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refund_request_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT UNSIGNED NOT NULL,
  sale_item_id INT UNSIGNED NULL,
  order_item_id INT UNSIGNED NULL,
  product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  restock TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY(id), KEY idx_refreq_item_request(request_id), KEY idx_refreq_item_saleitem(sale_item_id), KEY idx_refreq_item_orderitem(order_item_id),
  CONSTRAINT fk_refreq_item_request FOREIGN KEY(request_id) REFERENCES refund_requests(id) ON DELETE CASCADE,
  CONSTRAINT fk_refreq_item_saleitem FOREIGN KEY(sale_item_id) REFERENCES sale_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_refreq_item_orderitem FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_refreq_item_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE refund_request_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  request_id INT UNSIGNED NOT NULL,
  method ENUM('cash','momo','orange','card','bank') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reference VARCHAR(160) NULL,
  PRIMARY KEY(id), KEY idx_refreq_pay_request(request_id), KEY idx_refreq_pay_method(method),
  CONSTRAINT fk_refreq_pay_request FOREIGN KEY(request_id) REFERENCES refund_requests(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_refunds (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  refund_code VARCHAR(60) NOT NULL,
  order_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  shift_id INT UNSIGNED NULL,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  method ENUM('cash','momo','orange','card','bank','other') NOT NULL DEFAULT 'cash',
  reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_order_refund_code(refund_code), KEY idx_order_refund_order(order_id),
  CONSTRAINT fk_order_refund_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_refund_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT,
  CONSTRAINT fk_order_refund_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_refund_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  refund_id INT UNSIGNED NOT NULL,
  order_item_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  restocked TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY(id),
  CONSTRAINT fk_ori_refund FOREIGN KEY(refund_id) REFERENCES order_refunds(id) ON DELETE CASCADE,
  CONSTRAINT fk_ori_order_item FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ori_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE vouchers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  voucher_code VARCHAR(40) NOT NULL,
  customer_id INT UNSIGNED NULL,
  initial_value DECIMAL(14,2) NOT NULL,
  remaining_value DECIMAL(14,2) NOT NULL,
  expiry_date DATE NULL,
  status ENUM('active','partial','redeemed','expired','cancelled') NOT NULL DEFAULT 'active',
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_voucher_code(voucher_code),
  CONSTRAINT fk_voucher_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_voucher_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE order_refund_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  refund_id INT UNSIGNED NOT NULL,
  method ENUM('cash','momo','orange','card','bank') NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  reference VARCHAR(160) NULL,
  PRIMARY KEY(id), KEY idx_order_refund_pay_refund(refund_id), KEY idx_order_refund_pay_method(method),
  CONSTRAINT fk_order_refund_pay_refund FOREIGN KEY(refund_id) REFERENCES order_refunds(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE debts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  debt_code VARCHAR(60) NOT NULL,
  customer_id INT UNSIGNED NOT NULL,
  source_type ENUM('sale','order') NOT NULL,
  source_id INT UNSIGNED NOT NULL,
  original_amount DECIMAL(14,2) NOT NULL,
  remaining_amount DECIMAL(14,2) NOT NULL,
  due_date DATE NULL,
  status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  note TEXT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  paid_at DATETIME NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_debt_code(debt_code), KEY idx_debt_customer(customer_id), KEY idx_debt_status(status),
  CONSTRAINT fk_debt_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_debt_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE debt_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  debt_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  tendered_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  change_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  method ENUM('cash','momo','orange','card','bank') NOT NULL DEFAULT 'cash',
  received_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  CONSTRAINT fk_dp_debt FOREIGN KEY(debt_id) REFERENCES debts(id) ON DELETE CASCADE,
  CONSTRAINT fk_dp_user FOREIGN KEY(received_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expenses (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expense_code VARCHAR(60) NOT NULL,
  category VARCHAR(100) NOT NULL,
  description VARCHAR(255) NULL,
  amount DECIMAL(14,2) NOT NULL,
  payment_method ENUM('cash','momo','orange','card','bank') NOT NULL DEFAULT 'cash',
  expense_date DATE NOT NULL,
  shift_id INT UNSIGNED NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_expense_code(expense_code), KEY idx_expense_date(expense_date), KEY idx_expense_shift(shift_id),
  CONSTRAINT fk_expense_shift FOREIGN KEY(shift_id) REFERENCES shifts(id) ON DELETE SET NULL,
  CONSTRAINT fk_expense_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchases (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_code VARCHAR(60) NOT NULL,
  supplier_id INT UNSIGNED NULL,
  location_id INT UNSIGNED NOT NULL,
  status ENUM('received','cancelled') NOT NULL DEFAULT 'received',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  paid_amount DECIMAL(14,2) NOT NULL DEFAULT 0,
  payment_method ENUM('cash','momo','orange','card','bank','credit') NOT NULL DEFAULT 'cash',
  notes TEXT NULL,
  purchase_date DATE NOT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_purchase_code(purchase_code),
  CONSTRAINT fk_purchase_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  CONSTRAINT fk_purchase_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_purchase_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  unit_cost DECIMAL(14,2) NOT NULL,
  line_total DECIMAL(14,2) NOT NULL,
  expiry_date DATE NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_pi_purchase FOREIGN KEY(purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  CONSTRAINT fk_pi_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_movements (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  quantity DECIMAL(14,3) NOT NULL,
  movement_type ENUM('opening','purchase','sale','return','adjustment','transfer_in','transfer_out','wastage','breakage','complimentary','count') NOT NULL,
  reference_type VARCHAR(40) NULL,
  reference_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  user_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_sm_product(product_id), KEY idx_sm_location(location_id), KEY idx_sm_created(created_at),
  CONSTRAINT fk_sm_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sm_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sm_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recipe_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  menu_product_id INT UNSIGNED NOT NULL,
  ingredient_product_id INT UNSIGNED NOT NULL,
  quantity_required DECIMAL(14,3) NOT NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_recipe_component(menu_product_id,ingredient_product_id),
  CONSTRAINT fk_recipe_menu FOREIGN KEY(menu_product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_recipe_ingredient FOREIGN KEY(ingredient_product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stock_counts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  location_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  expected_qty DECIMAL(14,3) NOT NULL,
  counted_qty DECIMAL(14,3) NOT NULL,
  difference_qty DECIMAL(14,3) NOT NULL,
  note VARCHAR(255) NULL,
  counted_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_sc_created(created_at),
  CONSTRAINT fk_sc_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sc_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_sc_user FOREIGN KEY(counted_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE wastage (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  loss_type ENUM('wastage','breakage','complimentary') NOT NULL,
  reason VARCHAR(255) NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  CONSTRAINT fk_waste_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_waste_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_waste_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customer_care_tasks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NULL,
  task_type ENUM('birthday','back_in_stock','inactive','loyalty','debt','complaint','reservation','campaign','follow_up') NOT NULL DEFAULT 'follow_up',
  title VARCHAR(180) NOT NULL,
  details TEXT NULL,
  due_date DATE NULL,
  status ENUM('open','done','dismissed') NOT NULL DEFAULT 'open',
  result_note TEXT NULL,
  created_by INT UNSIGNED NULL,
  completed_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  completed_at DATETIME NULL,
  PRIMARY KEY(id), KEY idx_cct_status(status), KEY idx_cct_due(due_date),
  CONSTRAINT fk_cct_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_cct_created FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_cct_completed FOREIGN KEY(completed_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE brands (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_brand_name(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE units (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(80) NOT NULL,
  short_name VARCHAR(20) NOT NULL,
  base_unit VARCHAR(20) NULL,
  operator ENUM('multiply','divide') NULL,
  operator_value DECIMAL(14,4) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_unit_short(short_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_variants (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  name VARCHAR(120) NOT NULL,
  sku VARCHAR(80) NULL,
  barcode VARCHAR(120) NULL,
  sale_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_variant_sku(sku), UNIQUE KEY uq_variant_barcode(barcode),
  CONSTRAINT fk_variant_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE product_serials (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  variant_id INT UNSIGNED NULL,
  serial_number VARCHAR(160) NULL,
  imei VARCHAR(160) NULL,
  status ENUM('in_stock','sold','returned','damaged') NOT NULL DEFAULT 'in_stock',
  sale_id INT UNSIGNED NULL,
  order_id INT UNSIGNED NULL,
  warranty_expires DATE NULL,
  note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_serial(serial_number), UNIQUE KEY uq_imei(imei),
  CONSTRAINT fk_serial_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_serial_variant FOREIGN KEY(variant_id) REFERENCES product_variants(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE combo_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  combo_product_id INT UNSIGNED NOT NULL,
  component_product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_combo_component(combo_product_id,component_product_id),
  CONSTRAINT fk_combo_product FOREIGN KEY(combo_product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_combo_component FOREIGN KEY(component_product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE expense_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_expense_category(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE deposit_categories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_deposit_category(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE deposits (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  deposit_code VARCHAR(60) NOT NULL,
  category_id INT UNSIGNED NULL,
  account_id INT UNSIGNED NULL,
  amount DECIMAL(14,2) NOT NULL,
  deposit_date DATE NOT NULL,
  description VARCHAR(255) NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_deposit_code(deposit_code),
  CONSTRAINT fk_deposit_category FOREIGN KEY(category_id) REFERENCES deposit_categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_deposit_account FOREIGN KEY(account_id) REFERENCES accounts(id) ON DELETE SET NULL,
  CONSTRAINT fk_deposit_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE money_transfers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  transfer_code VARCHAR(60) NOT NULL,
  from_account_id INT UNSIGNED NOT NULL,
  to_account_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  transfer_date DATE NOT NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_money_transfer_code(transfer_code),
  CONSTRAINT fk_money_transfer_from FOREIGN KEY(from_account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_money_transfer_to FOREIGN KEY(to_account_id) REFERENCES accounts(id) ON DELETE RESTRICT,
  CONSTRAINT fk_money_transfer_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quote_code VARCHAR(60) NOT NULL,
  customer_id INT UNSIGNED NULL,
  quote_date DATE NOT NULL,
  expiry_date DATE NULL,
  status ENUM('draft','sent','accepted','rejected','converted') NOT NULL DEFAULT 'draft',
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  discount DECIMAL(14,2) NOT NULL DEFAULT 0,
  tax DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  notes TEXT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_quote_code(quote_code),
  CONSTRAINT fk_quote_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_quote_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE quotation_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  quotation_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL DEFAULT 1,
  unit_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL DEFAULT 0,
  PRIMARY KEY(id),
  CONSTRAINT fk_quote_item_quote FOREIGN KEY(quotation_id) REFERENCES quotations(id) ON DELETE CASCADE,
  CONSTRAINT fk_quote_item_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE shipments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  shipment_code VARCHAR(60) NOT NULL,
  sale_id INT UNSIGNED NULL,
  order_id INT UNSIGNED NULL,
  customer_id INT UNSIGNED NULL,
  status ENUM('pending','packed','shipped','out_for_delivery','delivered','cancelled') NOT NULL DEFAULT 'pending',
  address TEXT NULL,
  shipping_fee DECIMAL(14,2) NOT NULL DEFAULT 0,
  tracking_reference VARCHAR(120) NULL,
  note TEXT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_shipment_code(shipment_code),
  CONSTRAINT fk_shipment_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE SET NULL,
  CONSTRAINT fk_shipment_order FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT fk_shipment_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_shipment_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_returns (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  return_code VARCHAR(60) NOT NULL,
  purchase_id INT UNSIGNED NOT NULL,
  supplier_id INT UNSIGNED NULL,
  location_id INT UNSIGNED NOT NULL,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  payment_method ENUM('cash','momo','orange','card','bank','credit') NOT NULL DEFAULT 'cash',
  reason TEXT NULL,
  created_by INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_purchase_return_code(return_code),
  CONSTRAINT fk_purchase_return_purchase FOREIGN KEY(purchase_id) REFERENCES purchases(id) ON DELETE RESTRICT,
  CONSTRAINT fk_purchase_return_supplier FOREIGN KEY(supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
  CONSTRAINT fk_purchase_return_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_purchase_return_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_return_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_return_id INT UNSIGNED NOT NULL,
  purchase_item_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  unit_cost DECIMAL(14,2) NOT NULL,
  line_total DECIMAL(14,2) NOT NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_pri_return FOREIGN KEY(purchase_return_id) REFERENCES purchase_returns(id) ON DELETE CASCADE,
  CONSTRAINT fk_pri_purchase_item FOREIGN KEY(purchase_item_id) REFERENCES purchase_items(id) ON DELETE RESTRICT,
  CONSTRAINT fk_pri_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE purchase_payments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  purchase_id INT UNSIGNED NOT NULL,
  amount DECIMAL(14,2) NOT NULL,
  method ENUM('cash','momo','orange','card','bank') NOT NULL DEFAULT 'cash',
  reference VARCHAR(160) NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  user_id INT UNSIGNED NOT NULL,
  PRIMARY KEY(id), KEY idx_pp_purchase(purchase_id),
  CONSTRAINT fk_pp_purchase FOREIGN KEY(purchase_id) REFERENCES purchases(id) ON DELETE CASCADE,
  CONSTRAINT fk_pp_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE companies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  phone VARCHAR(60) NULL,
  email VARCHAR(190) NULL,
  address TEXT NULL,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE departments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  company_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_department_company FOREIGN KEY(company_id) REFERENCES companies(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE designations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  department_id INT UNSIGNED NULL,
  name VARCHAR(120) NOT NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_designation_department FOREIGN KEY(department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employees (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_code VARCHAR(60) NOT NULL,
  user_id INT UNSIGNED NULL,
  department_id INT UNSIGNED NULL,
  designation_id INT UNSIGNED NULL,
  name VARCHAR(160) NOT NULL,
  phone VARCHAR(60) NULL,
  email VARCHAR(190) NULL,
  hire_date DATE NULL,
  basic_salary DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  notes TEXT NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_employee_code(employee_code),
  CONSTRAINT fk_employee_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_employee_department FOREIGN KEY(department_id) REFERENCES departments(id) ON DELETE SET NULL,
  CONSTRAINT fk_employee_designation FOREIGN KEY(designation_id) REFERENCES designations(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE office_shifts (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(120) NOT NULL,
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE attendances (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id INT UNSIGNED NOT NULL,
  attendance_date DATE NOT NULL,
  clock_in TIME NULL,
  clock_out TIME NULL,
  status ENUM('present','absent','late','leave') NOT NULL DEFAULT 'present',
  note VARCHAR(255) NULL,
  PRIMARY KEY(id), UNIQUE KEY uq_attendance(employee_id,attendance_date),
  CONSTRAINT fk_attendance_employee FOREIGN KEY(employee_id) REFERENCES employees(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE holidays (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  holiday_date DATE NOT NULL,
  description VARCHAR(255) NULL,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE leave_types (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  days_allowed INT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE employee_leaves (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id INT UNSIGNED NOT NULL,
  leave_type_id INT UNSIGNED NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reason TEXT NULL,
  approved_by INT UNSIGNED NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_leave_employee FOREIGN KEY(employee_id) REFERENCES employees(id) ON DELETE CASCADE,
  CONSTRAINT fk_leave_type FOREIGN KEY(leave_type_id) REFERENCES leave_types(id) ON DELETE SET NULL,
  CONSTRAINT fk_leave_approver FOREIGN KEY(approved_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE payrolls (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  employee_id INT UNSIGNED NOT NULL,
  period_start DATE NOT NULL,
  period_end DATE NOT NULL,
  basic_salary DECIMAL(14,2) NOT NULL DEFAULT 0,
  allowances DECIMAL(14,2) NOT NULL DEFAULT 0,
  deductions DECIMAL(14,2) NOT NULL DEFAULT 0,
  net_salary DECIMAL(14,2) NOT NULL DEFAULT 0,
  status ENUM('draft','paid') NOT NULL DEFAULT 'draft',
  paid_at DATETIME NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_payroll_employee FOREIGN KEY(employee_id) REFERENCES employees(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(160) NOT NULL,
  description TEXT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  status ENUM('planned','active','completed','cancelled') NOT NULL DEFAULT 'planned',
  created_by INT UNSIGNED NOT NULL,
  PRIMARY KEY(id), CONSTRAINT fk_project_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tasks (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  project_id INT UNSIGNED NULL,
  title VARCHAR(180) NOT NULL,
  assigned_user_id INT UNSIGNED NULL,
  due_date DATE NULL,
  status ENUM('todo','doing','done','cancelled') NOT NULL DEFAULT 'todo',
  notes TEXT NULL,
  PRIMARY KEY(id),
  CONSTRAINT fk_task_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE SET NULL,
  CONSTRAINT fk_task_user FOREIGN KEY(assigned_user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  sender_id INT UNSIGNED NOT NULL,
  recipient_id INT UNSIGNED NOT NULL,
  body TEXT NOT NULL,
  read_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_message_recipient(recipient_id,read_at),
  CONSTRAINT fk_message_sender FOREIGN KEY(sender_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_message_recipient FOREIGN KEY(recipient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE role_permissions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  role_name VARCHAR(60) NOT NULL,
  permission_key VARCHAR(120) NOT NULL,
  allowed TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_role_permission(role_name,permission_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE currencies (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code VARCHAR(10) NOT NULL,
  name VARCHAR(80) NOT NULL,
  symbol VARCHAR(12) NOT NULL,
  rate DECIMAL(18,6) NOT NULL DEFAULT 1,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY(id), UNIQUE KEY uq_currency_code(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE user_stock_locations (
  user_id INT UNSIGNED NOT NULL,
  location_id INT UNSIGNED NOT NULL,
  PRIMARY KEY(user_id,location_id),
  CONSTRAINT fk_usl_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_usl_location FOREIGN KEY(location_id) REFERENCES stock_locations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notification_templates (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  channel ENUM('sms','email','whatsapp') NOT NULL,
  template_key VARCHAR(100) NOT NULL,
  subject VARCHAR(190) NULL,
  body TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY(id), UNIQUE KEY uq_notification_template(channel,template_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customer_payment_tokens (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  provider VARCHAR(60) NOT NULL,
  token_reference VARCHAR(255) NOT NULL,
  card_brand VARCHAR(40) NULL,
  last4 VARCHAR(4) NULL,
  is_default TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  CONSTRAINT fk_cpt_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE audit_logs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id INT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL,
  entity_type VARCHAR(80) NOT NULL,
  entity_id INT UNSIGNED NULL,
  details_json LONGTEXT NULL,
  ip_address VARCHAR(45) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_audit_user(user_id), KEY idx_audit_created(created_at),
  CONSTRAINT fk_audit_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


CREATE TABLE website_stories (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title VARCHAR(180) NOT NULL,
  title_fr VARCHAR(180) NULL,
  description TEXT NULL,
  description_fr TEXT NULL,
  video_path VARCHAR(255) NOT NULL,
  poster_path VARCHAR(255) NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_website_stories_active(is_active,sort_order,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_orders (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  order_code VARCHAR(60) NOT NULL,
  public_token VARCHAR(80) NULL,
  channel ENUM('retail','hospitality') NOT NULL DEFAULT 'retail',
  customer_id INT UNSIGNED NOT NULL,
  stock_location_id INT UNSIGNED NOT NULL,
  sale_id INT UNSIGNED NULL,
  hospitality_order_id INT UNSIGNED NULL,
  table_id INT UNSIGNED NULL,
  waiter_id INT UNSIGNED NULL,
  status ENUM('pending','confirmed','assigned','awaiting_payment','completed','cancelled') NOT NULL DEFAULT 'pending',
  fulfillment ENUM('pickup','delivery') NOT NULL DEFAULT 'pickup',
  service_mode ENUM('dine_in','counter','takeaway','delivery','pickup') NOT NULL DEFAULT 'pickup',
  guest_count INT UNSIGNED NOT NULL DEFAULT 1,
  payment_preference VARCHAR(60) NULL,
  delivery_address TEXT NULL,
  notes TEXT NULL,
  subtotal DECIMAL(14,2) NOT NULL DEFAULT 0,
  total DECIMAL(14,2) NOT NULL DEFAULT 0,
  confirmed_by INT UNSIGNED NULL,
  confirmed_at DATETIME NULL,
  allocated_at DATETIME NULL,
  payment_requested_at DATETIME NULL,
  completed_by INT UNSIGNED NULL,
  completed_at DATETIME NULL,
  cancelled_by INT UNSIGNED NULL,
  cancelled_at DATETIME NULL,
  cancellation_reason TEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id), UNIQUE KEY uq_website_order_code(order_code), UNIQUE KEY uq_website_public_token(public_token), KEY idx_web_order_status(status), KEY idx_web_order_channel(channel), KEY idx_web_order_customer(customer_id), KEY idx_web_order_hospitality(hospitality_order_id),
  CONSTRAINT fk_web_order_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
  CONSTRAINT fk_web_order_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE RESTRICT,
  CONSTRAINT fk_web_order_sale FOREIGN KEY(sale_id) REFERENCES sales(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_hospitality FOREIGN KEY(hospitality_order_id) REFERENCES orders(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_table FOREIGN KEY(table_id) REFERENCES pos_tables(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_waiter FOREIGN KEY(waiter_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_confirmed FOREIGN KEY(confirmed_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_completed FOREIGN KEY(completed_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_cancelled FOREIGN KEY(cancelled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_order_items (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  website_order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  product_name VARCHAR(160) NOT NULL,
  qty DECIMAL(14,3) NOT NULL,
  unit_price DECIMAL(14,2) NOT NULL,
  cost_price DECIMAL(14,2) NOT NULL DEFAULT 0,
  line_total DECIMAL(14,2) NOT NULL,
  stock_location_id INT UNSIGNED NULL,
  destination ENUM('none','bar','kitchen','hookah') NOT NULL DEFAULT 'none',
  order_item_id INT UNSIGNED NULL,
  reservation_active TINYINT(1) NOT NULL DEFAULT 1,
  client_note VARCHAR(255) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_web_order_item_order(website_order_id), KEY idx_web_order_item_product(product_id), KEY idx_web_order_item_active(reservation_active), KEY idx_web_order_item_order_item(order_item_id),
  CONSTRAINT fk_web_order_item_order FOREIGN KEY(website_order_id) REFERENCES website_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_web_order_item_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE RESTRICT,
  CONSTRAINT fk_web_order_item_location FOREIGN KEY(stock_location_id) REFERENCES stock_locations(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_order_item_hospitality_item FOREIGN KEY(order_item_id) REFERENCES order_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE website_messages (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NULL,
  name VARCHAR(140) NOT NULL,
  phone VARCHAR(60) NULL,
  email VARCHAR(190) NULL,
  message TEXT NOT NULL,
  status ENUM('new','read','resolved') NOT NULL DEFAULT 'new',
  handled_by INT UNSIGNED NULL,
  handled_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id), KEY idx_web_message_status(status), KEY idx_web_message_created(created_at),
  CONSTRAINT fk_web_message_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE SET NULL,
  CONSTRAINT fk_web_message_user FOREIGN KEY(handled_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLES POUR RÉFÉRENTIEL ATTRIBUTS ET NUANCIER (Cheveux)
-- ============================================================

CREATE TABLE IF NOT EXISTS product_attributes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  name_fr VARCHAR(100) NOT NULL,
  attribute_type ENUM('color_swatch','select','text','number') NOT NULL DEFAULT 'select',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  UNIQUE KEY uk_product_attributes_name(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_attribute_values (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  attribute_id INT UNSIGNED NOT NULL,
  value VARCHAR(100) NOT NULL,
  value_fr VARCHAR(100) NOT NULL,
  color_code VARCHAR(7) NULL,
  css_swatch TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  KEY idx_attribute_values_attribute(attribute_id),
  CONSTRAINT fk_attribute_values_attribute FOREIGN KEY(attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS product_attribute_assignments (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  product_id INT UNSIGNED NOT NULL,
  attribute_id INT UNSIGNED NOT NULL,
  attribute_value_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  UNIQUE KEY uk_product_attribute_assignment(product_id, attribute_id),
  KEY idx_assignments_product(product_id),
  KEY idx_assignments_attribute(attribute_id),
  KEY idx_assignments_value(attribute_value_id),
  CONSTRAINT fk_assignments_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignments_attribute FOREIGN KEY(attribute_id) REFERENCES product_attributes(id) ON DELETE CASCADE,
  CONSTRAINT fk_assignments_value FOREIGN KEY(attribute_value_id) REFERENCES product_attribute_values(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLES POUR HIÉRARCHIE DE CATÉGORISATION (4 niveaux)
-- ============================================================

CREATE TABLE IF NOT EXISTS category_hierarchy (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id INT UNSIGNED NULL,
  name VARCHAR(100) NOT NULL,
  name_fr VARCHAR(100) NOT NULL,
  slug VARCHAR(120) NOT NULL,
  level TINYINT UNSIGNED NOT NULL DEFAULT 1,
  business_scope ENUM('retail','hospitality','both') NOT NULL DEFAULT 'retail',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  KEY idx_hierarchy_parent(parent_id),
  KEY idx_hierarchy_slug(slug),
  CONSTRAINT fk_hierarchy_parent FOREIGN KEY(parent_id) REFERENCES category_hierarchy(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLES POUR SYSTÈME DE FIDÉLISATION CLIENT
-- ============================================================

CREATE TABLE IF NOT EXISTS loyalty_tiers (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(50) NOT NULL,
  name_fr VARCHAR(50) NOT NULL,
  min_points INT UNSIGNED NOT NULL DEFAULT 0,
  min_spent DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  min_purchases INT UNSIGNED NOT NULL DEFAULT 0,
  discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  benefits TEXT NULL,
  color_code VARCHAR(7) NULL DEFAULT '#CCCCCC',
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort_order INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_rules (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  name_fr VARCHAR(100) NOT NULL,
  action_type ENUM('purchase','referral','birthday','review','signup') NOT NULL DEFAULT 'purchase',
  points_amount INT UNSIGNED NOT NULL DEFAULT 0,
  conditions JSON NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS loyalty_rewards (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  name_fr VARCHAR(100) NOT NULL,
  points_cost INT UNSIGNED NOT NULL DEFAULT 0,
  reward_type ENUM('discount','free_product','voucher','service') NOT NULL DEFAULT 'discount',
  value DECIMAL(12,2) NULL,
  product_id INT UNSIGNED NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  KEY idx_rewards_product(product_id),
  CONSTRAINT fk_rewards_product FOREIGN KEY(product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_loyalty_history (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  points_change INT NOT NULL DEFAULT 0,
  reason VARCHAR(255) NOT NULL,
  reference_type ENUM('purchase','referral','birthday','review','adjustment','reward_redeemed') NOT NULL DEFAULT 'purchase',
  reference_id INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  KEY idx_loyalty_history_customer(customer_id),
  KEY idx_loyalty_history_created(created_at),
  CONSTRAINT fk_loyalty_history_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- COLONNES SUPPLÉMENTAIRES POUR FIDÉLISATION (clients existants)
-- ============================================================

ALTER TABLE customers ADD COLUMN IF NOT EXISTS loyalty_points_balance INT NOT NULL DEFAULT 0 AFTER loyalty_points;
ALTER TABLE customers ADD COLUMN IF NOT EXISTS vip_tier VARCHAR(20) NULL DEFAULT 'bronze' AFTER loyalty_level;
ALTER TABLE customers ADD COLUMN IF NOT EXISTS referral_code VARCHAR(40) NULL AFTER phone;

-- ============================================================
-- TABLE DES TRANSACTIONS DE FIDÉLITÉ
-- ============================================================

CREATE TABLE IF NOT EXISTS loyalty_transactions (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  customer_id INT UNSIGNED NOT NULL,
  type ENUM('earn','redeem','adjustment') NOT NULL DEFAULT 'earn',
  points INT NOT NULL DEFAULT 0,
  reference_type ENUM('purchase','referral','birthday','review','adjustment','reward_redeemed') NOT NULL DEFAULT 'purchase',
  reference_id INT UNSIGNED NULL,
  note VARCHAR(255) NULL,
  created_by INT UNSIGNED NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  KEY idx_loyalty_transactions_customer(customer_id),
  KEY idx_loyalty_transactions_created(created_at),
  CONSTRAINT fk_loyalty_transactions_customer FOREIGN KEY(customer_id) REFERENCES customers(id) ON DELETE CASCADE,
  CONSTRAINT fk_loyalty_transactions_user FOREIGN KEY(created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLES RÉFÉRENTIEL CHEVEUX (qualities, lengths, lace_types, colors)
-- ============================================================

CREATE TABLE IF NOT EXISTS qualities (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  code VARCHAR(20) NOT NULL,
  description TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  UNIQUE KEY uk_qualities_code(code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lengths (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(20) NOT NULL,
  value_inches INT NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  UNIQUE KEY uk_lengths_value(value_inches)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS lace_types (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  category ENUM('closure','frontal','full_lace','no_lace','bundles') NOT NULL DEFAULT 'closure',
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS colors (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name_pos VARCHAR(100) NOT NULL,
  name_fr VARCHAR(100) NOT NULL,
  usinier_code VARCHAR(20) NULL,
  category ENUM('solid','ombre','piano') NOT NULL DEFAULT 'solid',
  color_code VARCHAR(7) NULL,
  css_swatch TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(id),
  KEY idx_colors_category(category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- COLONNES ATTRIBUTS CHEVEUX sur produits
-- ============================================================

ALTER TABLE products ADD COLUMN IF NOT EXISTS quality_id INT UNSIGNED NULL AFTER category_id;
ALTER TABLE products ADD COLUMN IF NOT EXISTS length_id INT UNSIGNED NULL AFTER quality_id;
ALTER TABLE products ADD COLUMN IF NOT EXISTS lace_type_id INT UNSIGNED NULL AFTER length_id;
ALTER TABLE products ADD COLUMN IF NOT EXISTS color_id INT UNSIGNED NULL AFTER lace_type_id;

-- ============================================================
-- DONNÉES DE RÉFÉRENCE — QUALITÉS CHEVEUX
-- ============================================================

INSERT IGNORE INTO qualities (name, code, description, sort_order, is_active) VALUES
('Raw Hair', 'RAW', 'Cheveux 100 % bruts, non traités chimiquement, provenant d\'un seul donneur.', 1, 1),
('Virgin Hair', 'VIR', 'Cheveux vierges à cuticules intactes, jamais colorés ni décolorés avant usine.', 2, 1),
('Remy Hair', 'REM', 'Cheveux naturels dont les cuticules sont alignées dans le même sens.', 3, 1),
('Double Drawn', 'DBL', 'Épaisseur uniforme de la racine jusqu\'aux pointes (sans cheveux courts).', 4, 1),
('Single Drawn', 'SGL', 'Épaisseur naturelle, plus fine vers les pointes.', 5, 1),
('Human Hair Blend', 'HHB', 'Mélange de cheveux naturels et de fibres thermorésistantes haut de gamme.', 6, 1),
('Synthetic / Fibre', 'SYN', 'Cheveux 100 % synthétiques.', 7, 1),
('Grade 8A', 'G8A', 'Grade commercial 8A.', 8, 1),
('Grade 10A', 'G10A', 'Grade commercial 10A.', 9, 1),
('Grade 12A', 'G12A', 'Grade commercial 12A.', 10, 1),
('Grade 13A', 'G13A', 'Grade commercial 13A.', 11, 1),
('Grade 15A', 'G15A', 'Grade commercial 15A.', 12, 1);

-- ============================================================
-- DONNÉES DE RÉFÉRENCE — TAILLES / LONGUEURS (pouces)
-- ============================================================

INSERT IGNORE INTO lengths (name, value_inches, sort_order, is_active) VALUES
('06"', 6, 1, 1),
('08"', 8, 2, 1),
('10"', 10, 3, 1),
('12"', 12, 4, 1),
('14"', 14, 5, 1),
('16"', 16, 6, 1),
('18"', 18, 7, 1),
('20"', 20, 8, 1),
('22"', 22, 9, 1),
('24"', 24, 10, 1),
('26"', 26, 11, 1),
('28"', 28, 12, 1),
('30"', 30, 13, 1),
('32"', 32, 14, 1),
('34"', 34, 15, 1),
('36"', 36, 16, 1),
('38"', 38, 17, 1),
('40"', 40, 18, 1);

-- ============================================================
-- DONNÉES DE RÉFÉRENCE — TYPES DE LACE (Doc 4)
-- ============================================================

INSERT IGNORE INTO lace_types (name, category, sort_order, is_active) VALUES
('Closure 2x6', 'closure', 1, 1),
('Closure 4x4', 'closure', 2, 1),
('Closure 5x5', 'closure', 3, 1),
('Closure 6x6', 'closure', 4, 1),
('Closure 7x7', 'closure', 5, 1),
('Frontal 13x4', 'frontal', 6, 1),
('Frontal 13x6', 'frontal', 7, 1),
('Frontal 360', 'frontal', 8, 1),
('Full Lace', 'full_lace', 9, 1),
('Lace Standard', 'full_lace', 10, 1),
('Bandeau (Headband)', 'no_lace', 11, 1),
('U-Part', 'no_lace', 12, 1),
('V-Part', 'no_lace', 13, 1),
('Half Wig', 'no_lace', 14, 1),
('Bundles (Mèches)', 'bundles', 15, 1);

-- ============================================================
-- DONNÉES DE RÉFÉRENCE — NUANCIER COULEURS (Doc 4)
-- Catégorie A : Couleurs Unies (solids)
-- Catégorie B : Ombrés & Racines Foncées (ombre)
-- Catégorie C : Mélanges, Balayages & Pianos (piano)
-- ============================================================

INSERT IGNORE INTO colors (name_pos, name_fr, usinier_code, category, color_code, css_swatch, sort_order, is_active) VALUES
('Noir Corbeau #1', 'Noir Corbeau', '#1', 'solid', '#0B0B0C', NULL, 1, 1),
('Noir Naturel #1B', 'Noir Naturel', '#1B', 'solid', '#1C1917', NULL, 2, 1),
('Marron Foncé #2', 'Marron Foncé', '#2', 'solid', '#2C1E16', NULL, 3, 1),
('Chocolat #4', 'Chocolat', '#4', 'solid', '#4A2E1B', NULL, 4, 1),
('Marron Clair #6/#8', 'Marron Clair', '#6/#8', 'solid', '#6F472B', NULL, 5, 1),
('Miel / Blond Doré #27', 'Miel / Blond Doré', '#27', 'solid', '#B8864B', NULL, 6, 1),
('Auburn / Cuivré #30', 'Auburn / Cuivré', '#30', 'solid', '#8C4626', NULL, 7, 1),
('Cajun / Roux Intense #33/#35', 'Cajun / Roux Intense', '#33/#35', 'solid', '#9E331E', NULL, 8, 1),
('Orange / Carotte', 'Orange / Carotte', 'Ginger / #350', 'solid', '#D95B26', NULL, 9, 1),
('Bordeaux / Rouge #99J', 'Bordeaux / Rouge', '#99J', 'solid', '#591522', NULL, 10, 1),
('Blond Platine #613', 'Blond Platine', '#613', 'solid', '#F2E2BA', NULL, 11, 1),
('Gris / Argent', 'Gris / Argent', 'Grey / Silver', 'solid', '#9EA3A8', NULL, 12, 1),
('Bleu Nuit', 'Bleu Nuit', 'Midnight Blue', 'solid', '#131E3A', NULL, 13, 1),
('Vert Emerald', 'Vert Emerald', 'Green', 'solid', '#14452F', NULL, 14, 1),
('Violet Deep Purple', 'Violet Deep Purple', '', 'solid', '#431C53', NULL, 15, 1),
('Noir Marron 1B/4', 'Noir Marron', '1B/4', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 40%, #4A2E1B 100%)', 16, 1),
('Brown Tips 1B/27 / 1B/30', 'Brown Tips', '1B/27 / 1B/30', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 50%, #9E5830 100%)', 17, 1),
('Brown Tips Clair 1B/27', 'Brown Tips Clair', '1B/27', 'ombre', '#2C1E16', 'linear-gradient(180deg, #2C1E16 45%, #C9965B 100%)', 18, 1),
('Noir Carotte 1B/350', 'Noir Carotte', '1B/350', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 45%, #D95B26 100%)', 19, 1),
('Noir Miel 1B/27', 'Noir Miel', '1B/27', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 45%, #B8864B 100%)', 20, 1),
('Noir Or 1B/Gold', 'Noir Or', '1B/Gold', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 45%, #D4AF37 100%)', 21, 1),
('Noir Gris 1B/Grey', 'Noir Gris', '1B/Grey', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 45%, #9EA3A8 100%)', 22, 1),
('Bordeaux Sombre 1B/99J', 'Bordeaux Sombre', '1B/99J', 'ombre', '#1C1917', 'linear-gradient(180deg, #1C1917 40%, #591522 100%)', 23, 1),
('Piano Marron P4/27', 'Piano Marron', 'P4/27', 'piano', '#4A2E1B', 'repeating-linear-gradient(90deg, #4A2E1B 0px, #4A2E1B 6px, #B8864B 6px, #B8864B 12px)', 24, 1),
('Piano Or P1B/Gold', 'Piano Or', 'P1B/Gold', 'piano', '#1C1917', 'repeating-linear-gradient(90deg, #1C1917 0px, #1C1917 6px, #D4AF37 6px, #D4AF37 12px)', 25, 1),
('Piano Carotte P1B/350', 'Piano Carotte', 'P1B/350', 'piano', '#1C1917', 'repeating-linear-gradient(90deg, #1C1917 0px, #1C1917 6px, #D95B26 6px, #D95B26 12px)', 26, 1),
('Marron avec Blond Devant 4 + 613', 'Marron avec Blond Devant', '4 + 613', 'piano', '#4A2E1B', 'linear-gradient(90deg, #F2E2BA 0%, #4A2E1B 25%, #4A2E1B 75%, #F2E2BA 100%)', 27, 1),
('Brown Orange 4/350', 'Brown Orange', '4/350', 'piano', '#4A2E1B', 'linear-gradient(135deg, #4A2E1B 20%, #D95B26 80%)', 28, 1),
('Brown Orange Clair 8/350', 'Brown Orange Clair', '8/350', 'piano', '#6F472B', 'linear-gradient(135deg, #6F472B 20%, #E87A3E 80%)', 29, 1),
('Orange Lumière 350/27', 'Orange Lumière', '350/27', 'piano', '#D95B26', 'linear-gradient(135deg, #D95B26 30%, #E09F5A 80%)', 30, 1),
('Trois Tons 1B/4/27', 'Trois Tons', '1B/4/27', 'piano', '#1C1917', 'linear-gradient(180deg, #1C1917 25%, #4A2E1B 60%, #B8864B 100%)', 31, 1);

SET FOREIGN_KEY_CHECKS=1;
