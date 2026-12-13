-- ========================================================
-- CLOUD-TALLY: Smart Accounting. Simple Business.
-- Production-Ready Full-Stack Accounting SaaS Schema
-- Database Name: cloud_tally
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci
-- ========================================================

CREATE DATABASE IF NOT EXISTS `cloud_tally` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `cloud_tally`;

SET FOREIGN_KEY_CHECKS = 0;

-- --------------------------------------------------------
-- 1. Table `users`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `role` ENUM('admin', 'accountant', 'staff', 'viewer') NOT NULL DEFAULT 'admin',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Table `companies` (Multi-Company Support)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `companies`;
CREATE TABLE `companies` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `user_id` INT(11) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `legal_name` VARCHAR(150) DEFAULT NULL,
  `tagline` VARCHAR(255) DEFAULT 'Smart Accounting. Simple Business.',
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(50) DEFAULT NULL,
  `gstin` VARCHAR(50) DEFAULT NULL,
  `pan` VARCHAR(20) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT 'Bengaluru',
  `state` VARCHAR(100) DEFAULT 'Karnataka',
  `state_code` VARCHAR(10) DEFAULT '29',
  `pincode` VARCHAR(20) DEFAULT '560001',
  `country` VARCHAR(100) DEFAULT 'India',
  `currency_symbol` VARCHAR(10) NOT NULL DEFAULT '₹',
  `currency_code` VARCHAR(10) NOT NULL DEFAULT 'INR',
  `financial_year_start` DATE NOT NULL DEFAULT '2026-04-01',
  `invoice_prefix` VARCHAR(20) NOT NULL DEFAULT 'INV',
  `purchase_prefix` VARCHAR(20) NOT NULL DEFAULT 'BILL',
  `bank_name` VARCHAR(100) DEFAULT 'HDFC Bank Ltd',
  `bank_account_no` VARCHAR(50) DEFAULT '50200012345678',
  `bank_ifsc` VARCHAR(50) DEFAULT 'HDFC0001234',
  `bank_branch` VARCHAR(100) DEFAULT 'Koramangala Branch',
  `terms` TEXT DEFAULT 'Payment due within 15 days of invoice date. Thank you for your business!',
  `is_default` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comp_user` (`user_id`),
  CONSTRAINT `fk_comp_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Table `account_groups` (Standard Chart of Accounts Groups)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `account_groups`;
CREATE TABLE `account_groups` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) DEFAULT NULL,
  `name` VARCHAR(100) NOT NULL,
  `nature` ENUM('asset', 'liability', 'equity', 'income', 'expense') NOT NULL,
  `parent_id` INT(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_grp_comp` (`company_id`),
  KEY `idx_grp_parent` (`parent_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Table `ledgers` (Chart of Accounts Ledgers)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `ledgers`;
CREATE TABLE `ledgers` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `group_id` INT(11) NOT NULL,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(50) DEFAULT NULL,
  `opening_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `opening_balance_type` ENUM('dr', 'cr') NOT NULL DEFAULT 'dr',
  `current_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `is_bank` TINYINT(1) NOT NULL DEFAULT 0,
  `is_cash` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_led_comp` (`company_id`),
  KEY `idx_led_group` (`group_id`),
  CONSTRAINT `fk_led_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_led_group` FOREIGN KEY (`group_id`) REFERENCES `account_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Table `parties` (Customers & Suppliers)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `parties`;
CREATE TABLE `parties` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `ledger_id` INT(11) DEFAULT NULL,
  `name` VARCHAR(150) NOT NULL,
  `company_name` VARCHAR(150) DEFAULT NULL,
  `party_type` ENUM('customer', 'supplier', 'both') NOT NULL DEFAULT 'customer',
  `email` VARCHAR(150) DEFAULT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `gstin` VARCHAR(50) DEFAULT NULL,
  `pan` VARCHAR(30) DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `city` VARCHAR(100) DEFAULT NULL,
  `state` VARCHAR(100) DEFAULT 'Karnataka',
  `state_code` VARCHAR(10) DEFAULT '29',
  `pincode` VARCHAR(20) DEFAULT NULL,
  `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_type` ENUM('dr', 'cr') NOT NULL DEFAULT 'dr',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_party_comp` (`company_id`),
  KEY `idx_party_ledger` (`ledger_id`),
  CONSTRAINT `fk_party_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_party_ledger` FOREIGN KEY (`ledger_id`) REFERENCES `ledgers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Table `categories` (Product & Expense Categories)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('product', 'expense') NOT NULL DEFAULT 'product',
  PRIMARY KEY (`id`),
  KEY `idx_cat_comp` (`company_id`),
  CONSTRAINT `fk_cat_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 7. Table `products` (Inventory & Services)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `category_id` INT(11) DEFAULT NULL,
  `name` VARCHAR(180) NOT NULL,
  `sku` VARCHAR(50) DEFAULT NULL,
  `hsn_code` VARCHAR(30) DEFAULT '998311',
  `unit` VARCHAR(20) NOT NULL DEFAULT 'PCS',
  `sale_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `purchase_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  `current_stock` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `min_stock_alert` DECIMAL(12,2) NOT NULL DEFAULT 5.00,
  `item_type` ENUM('product', 'service') NOT NULL DEFAULT 'product',
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_prod_comp` (`company_id`),
  KEY `idx_prod_cat` (`category_id`),
  CONSTRAINT `fk_prod_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_prod_cat` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 8. Table `invoices` (Sales Invoices)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `invoices`;
CREATE TABLE `invoices` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `party_id` INT(11) NOT NULL,
  `invoice_number` VARCHAR(50) NOT NULL,
  `invoice_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 18.00,
  `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_due` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('paid', 'partial', 'unpaid', 'overdue', 'cancelled') NOT NULL DEFAULT 'unpaid',
  `payment_mode` VARCHAR(50) DEFAULT 'Bank Transfer',
  `notes` TEXT DEFAULT NULL,
  `terms` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_inv_num` (`company_id`, `invoice_number`),
  KEY `idx_inv_party` (`party_id`),
  CONSTRAINT `fk_inv_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_inv_party` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 9. Table `invoice_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `invoice_items`;
CREATE TABLE `invoice_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` INT(11) NOT NULL,
  `product_id` INT(11) DEFAULT NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `hsn_code` VARCHAR(30) DEFAULT NULL,
  `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_percent` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_item_inv` (`invoice_id`),
  CONSTRAINT `fk_item_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 10. Table `purchases` (Purchase Bills)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `purchases`;
CREATE TABLE `purchases` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `party_id` INT(11) NOT NULL,
  `bill_number` VARCHAR(50) NOT NULL,
  `purchase_date` DATE NOT NULL,
  `due_date` DATE NOT NULL,
  `subtotal` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `discount_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `paid_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `balance_due` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('paid', 'partial', 'unpaid') NOT NULL DEFAULT 'unpaid',
  `payment_mode` VARCHAR(50) DEFAULT 'Bank Transfer',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `idx_pur_bill` (`company_id`, `bill_number`),
  KEY `idx_pur_party` (`party_id`),
  CONSTRAINT `fk_pur_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pur_party` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 11. Table `purchase_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `purchase_items`;
CREATE TABLE `purchase_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `purchase_id` INT(11) NOT NULL,
  `product_id` INT(11) DEFAULT NULL,
  `item_description` VARCHAR(255) NOT NULL,
  `hsn_code` VARCHAR(30) DEFAULT NULL,
  `quantity` DECIMAL(10,2) NOT NULL DEFAULT 1.00,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
  `cgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sgst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `igst_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `total` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pitem_pur` (`purchase_id`),
  CONSTRAINT `fk_pitem_pur` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pitem_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 12. Table `bank_accounts` (Banking & Cash)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `bank_accounts`;
CREATE TABLE `bank_accounts` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `ledger_id` INT(11) DEFAULT NULL,
  `bank_name` VARCHAR(100) NOT NULL,
  `account_holder` VARCHAR(150) NOT NULL,
  `account_number` VARCHAR(50) NOT NULL,
  `ifsc_code` VARCHAR(30) DEFAULT NULL,
  `branch` VARCHAR(100) DEFAULT NULL,
  `account_type` ENUM('current', 'savings', 'overdraft', 'cash') NOT NULL DEFAULT 'current',
  `opening_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `current_balance` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_bank_comp` (`company_id`),
  CONSTRAINT `fk_bank_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 13. Table `journal_entries` (Double-entry Vouchers)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `journal_entries`;
CREATE TABLE `journal_entries` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `voucher_type` ENUM('journal', 'payment', 'receipt', 'contra', 'sales', 'purchase') NOT NULL,
  `voucher_number` VARCHAR(50) NOT NULL,
  `entry_date` DATE NOT NULL,
  `reference_no` VARCHAR(100) DEFAULT NULL,
  `narration` TEXT DEFAULT NULL,
  `total_debit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `total_credit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_je_comp` (`company_id`),
  KEY `idx_je_type` (`voucher_type`),
  CONSTRAINT `fk_je_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 14. Table `journal_items`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `journal_items`;
CREATE TABLE `journal_items` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `journal_entry_id` INT(11) NOT NULL,
  `ledger_id` INT(11) NOT NULL,
  `debit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `credit` DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  `description` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ji_entry` (`journal_entry_id`),
  KEY `idx_ji_ledger` (`ledger_id`),
  CONSTRAINT `fk_ji_entry` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ji_ledger` FOREIGN KEY (`ledger_id`) REFERENCES `ledgers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 15. Table `payments` (Payment & Receipt Logs)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `type` ENUM('receipt', 'payment') NOT NULL DEFAULT 'receipt',
  `invoice_id` INT(11) DEFAULT NULL,
  `purchase_id` INT(11) DEFAULT NULL,
  `party_id` INT(11) DEFAULT NULL,
  `bank_account_id` INT(11) DEFAULT NULL,
  `payment_date` DATE NOT NULL,
  `amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `payment_mode` VARCHAR(50) NOT NULL DEFAULT 'Bank Transfer',
  `reference_number` VARCHAR(100) DEFAULT NULL,
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_pay_comp` (`company_id`),
  KEY `idx_pay_inv` (`invoice_id`),
  KEY `idx_pay_pur` (`purchase_id`),
  KEY `idx_pay_party` (`party_id`),
  CONSTRAINT `fk_pay_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_pay_inv` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pay_pur` FOREIGN KEY (`purchase_id`) REFERENCES `purchases` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_pay_party` FOREIGN KEY (`party_id`) REFERENCES `parties` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 16. Table `stock_transactions` (Inventory Movement)
-- --------------------------------------------------------
DROP TABLE IF EXISTS `stock_transactions`;
CREATE TABLE `stock_transactions` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `company_id` INT(11) NOT NULL,
  `product_id` INT(11) NOT NULL,
  `transaction_type` ENUM('in', 'out', 'adjustment') NOT NULL,
  `quantity` DECIMAL(12,2) NOT NULL,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `reference_type` ENUM('invoice', 'purchase', 'adjustment', 'opening') NOT NULL,
  `reference_id` INT(11) DEFAULT NULL,
  `transaction_date` DATE NOT NULL,
  `notes` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_stk_comp` (`company_id`),
  KEY `idx_stk_prod` (`product_id`),
  CONSTRAINT `fk_stk_comp` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_stk_prod` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ========================================================
-- SEED DATA: Chart of Accounts Groups, Demo Company & Users
-- ========================================================

-- Master Account Groups (Universal)
INSERT INTO `account_groups` (`id`, `company_id`, `name`, `nature`, `parent_id`) VALUES
(1, NULL, 'Current Assets', 'asset', NULL),
(2, NULL, 'Bank Accounts', 'asset', 1),
(3, NULL, 'Cash-in-Hand', 'asset', 1),
(4, NULL, 'Sundry Debtors (Receivables)', 'asset', 1),
(5, NULL, 'Stock-in-Hand (Inventory)', 'asset', 1),
(6, NULL, 'Fixed Assets', 'asset', NULL),
(7, NULL, 'Current Liabilities', 'liability', NULL),
(8, NULL, 'Sundry Creditors (Payables)', 'liability', 7),
(9, NULL, 'Duties & Taxes (GST)', 'liability', 7),
(10, NULL, 'Capital Account (Equity)', 'equity', NULL),
(11, NULL, 'Direct Incomes (Sales)', 'income', NULL),
(12, NULL, 'Indirect Incomes', 'income', NULL),
(13, NULL, 'Direct Expenses (Cost of Sales / Purchases)', 'expense', NULL),
(14, NULL, 'Indirect Expenses (Operating Expenses)', 'expense', NULL);

-- Default Demo Users (Password: Admin@123)
-- BCrypt hash: $2y$10$wTz6v07Bv4P4Nl.y5rKq9.6D4O2rN2O2ZgWp5qXFzJ/Nf4BkWkYtS
INSERT INTO `users` (`id`, `full_name`, `email`, `password`, `phone`, `role`, `status`, `created_at`) VALUES
(1, 'Aditya Sharma', 'demo@cloudtally.com', '$2y$10$wTz6v07Bv4P4Nl.y5rKq9.6D4O2rN2O2ZgWp5qXFzJ/Nf4BkWkYtS', '+91 9123456789', 'admin', 'active', NOW()),
(2, 'Priya Nair', 'accountant@cloudtally.com', '$2y$10$wTz6v07Bv4P4Nl.y5rKq9.6D4O2rN2O2ZgWp5qXFzJ/Nf4BkWkYtS', '+91 9876543210', 'accountant', 'active', NOW());

-- Default Demo Companies
INSERT INTO `companies` (`id`, `user_id`, `name`, `legal_name`, `tagline`, `email`, `phone`, `gstin`, `pan`, `address`, `city`, `state`, `state_code`, `pincode`, `country`, `currency_symbol`, `currency_code`, `financial_year_start`, `invoice_prefix`, `purchase_prefix`, `bank_name`, `bank_account_no`, `bank_ifsc`, `bank_branch`, `is_default`, `created_at`) VALUES
(1, 1, 'Apex Infotech Solutions', 'Apex Infotech Solutions Pvt Ltd', 'Smart Accounting. Simple Business.', 'accounts@apexinfotech.in', '+91 9123456789', '29AAGCA8812B1Z8', 'AAGCA8812B', 'Level 4, Cyber Towers, Electronic City Phase 1', 'Bengaluru', 'Karnataka', '29', '560100', 'India', '₹', 'INR', '2026-04-01', 'INV', 'BILL', 'HDFC Bank Ltd', '50200088129381', 'HDFC0004123', 'Electronic City Phase 1', 1, NOW()),
(2, 1, 'Kaveri Logistics & Retail', 'Kaveri Logistics & Retail LLP', 'Supply Chain & Modern Retail Solutions', 'billing@kaverilogistics.com', '+91 9822334455', '36AACCK4451M1ZT', 'AACCK4451M', 'Plot 12, Industrial Logistics Hub', 'Hyderabad', 'Telangana', '36', '500081', 'India', '₹', 'INR', '2026-04-01', 'KL-INV', 'KL-BILL', 'State Bank of India', '3910002938192', 'SBIN0001928', 'Hi-Tech City Branch', 0, NOW());

-- Seed Ledgers for Apex Infotech (Company ID = 1)
INSERT INTO `ledgers` (`id`, `company_id`, `group_id`, `name`, `code`, `opening_balance`, `opening_balance_type`, `current_balance`, `is_bank`, `is_cash`) VALUES
(1, 1, 2, 'HDFC Bank - Current Account', 'LED-HDFC', 250000.00, 'dr', 489900.00, 1, 0),
(2, 1, 3, 'Main Cash Office', 'LED-CASH', 25000.00, 'dr', 21430.00, 0, 1),
(3, 1, 9, 'Output CGST (Central Tax)', 'LED-CGST-OUT', 0.00, 'cr', 22500.00, 0, 0),
(4, 1, 9, 'Output SGST (State Tax)', 'LED-SGST-OUT', 0.00, 'cr', 22500.00, 0, 0),
(5, 1, 9, 'Input CGST (Credit)', 'LED-CGST-IN', 0.00, 'dr', 12150.00, 0, 0),
(6, 1, 9, 'Input SGST (Credit)', 'LED-SGST-IN', 0.00, 'dr', 12150.00, 0, 0),
(7, 1, 11, 'Sales of Software & Cloud Services', 'LED-SALES', 0.00, 'cr', 250000.00, 0, 0),
(8, 1, 13, 'Hardware & Cloud Infrastructure Purchases', 'LED-PURCHASE', 0.00, 'dr', 135000.00, 0, 0),
(9, 1, 14, 'Office Rent Expenses', 'LED-RENT', 0.00, 'dr', 42000.00, 0, 0),
(10, 1, 14, 'Internet & Utilities', 'LED-INTERNET', 0.00, 'dr', 5310.00, 0, 0),
(11, 1, 14, 'Staff Remuneration & Salaries', 'LED-SALARY', 0.00, 'dr', 75000.00, 0, 0),
(12, 1, 10, 'Owner Equity & Retained Capital', 'LED-CAPITAL', 275000.00, 'cr', 275000.00, 0, 0);

-- Seed Bank Accounts
INSERT INTO `bank_accounts` (`id`, `company_id`, `ledger_id`, `bank_name`, `account_holder`, `account_number`, `ifsc_code`, `branch`, `account_type`, `opening_balance`, `current_balance`, `status`) VALUES
(1, 1, 1, 'HDFC Bank Ltd', 'Apex Infotech Solutions Pvt Ltd', '50200088129381', 'HDFC0004123', 'Electronic City Phase 1', 'current', 250000.00, 489900.00, 'active'),
(2, 1, 2, 'Petty Cash Register', 'Apex Infotech Cashier', 'CASH-MAIN-01', 'N/A', 'HQ Front Office', 'cash', 25000.00, 21430.00, 'active');

-- Seed Parties (Customers & Suppliers)
INSERT INTO `parties` (`id`, `company_id`, `name`, `company_name`, `party_type`, `email`, `phone`, `gstin`, `pan`, `address`, `city`, `state`, `state_code`, `pincode`, `opening_balance`, `balance_type`, `status`) VALUES
(1, 1, 'Vikram Mehta', 'BlueStar Logistics Pvt Ltd', 'customer', 'vikram@bluestar.com', '+91 9811223344', '27AABCB9912A1Z3', 'AABCB9912A', '120 Ring Road Industrial Area', 'Mumbai', 'Maharashtra', '27', '400018', 0.00, 'dr', 'active'),
(2, 1, 'Sunita Rao', 'Kaveri Softwares Ltd', 'customer', 'sunita@kaverisoft.in', '+91 9822334455', '36AACCK4451M1ZT', 'AACCK4451M', 'Plot 45, IT Corridor', 'Hyderabad', 'Telangana', '36', '500081', 0.00, 'dr', 'active'),
(3, 1, 'Rajesh Kannan', 'GreenLeaf Retail Chains', 'customer', 'billing@greenleaf.co.in', '+91 9833445566', '29AADCG3312P1ZV', 'AADCG3312P', '88 Commercial Street', 'Bengaluru', 'Karnataka', '29', '560025', 0.00, 'dr', 'active'),
(4, 1, 'Deepak Chawla', 'Dell Enterprise Technologies India', 'supplier', 'orders@dellindia.com', '+91 9844556677', '29AABCD1122E1Z4', 'AABCD1122E', 'Dell Campus, Inner Ring Road', 'Bengaluru', 'Karnataka', '29', '560071', 0.00, 'cr', 'active'),
(5, 1, 'Anil Ambani', 'Airtel Broadband Enterprise Ltd', 'supplier', 'enterprise@airtel.in', '+91 9855667788', '29AABCA9910D1Z9', 'AABCA9910D', 'Brigade Tech Park', 'Bengaluru', 'Karnataka', '29', '560066', 0.00, 'cr', 'active');

-- Seed Categories
INSERT INTO `categories` (`id`, `company_id`, `name`, `type`) VALUES
(1, 1, 'Cloud & SaaS Services', 'product'),
(2, 1, 'Consulting & Implementation', 'product'),
(3, 1, 'Hardware & Servers', 'product'),
(4, 1, 'Office & Facilities', 'expense'),
(5, 1, 'Utilities & Telecom', 'expense');

-- Seed Products / Inventory
INSERT INTO `products` (`id`, `company_id`, `category_id`, `name`, `sku`, `hsn_code`, `unit`, `sale_price`, `purchase_price`, `tax_rate`, `current_stock`, `min_stock_alert`, `item_type`, `status`) VALUES
(1, 1, 1, 'Cloud-Tally Business Pro Subscription (Annual)', 'SKU-SFT-001', '998313', 'YEAR', 14999.00, 4500.00, 18.00, 999.00, 10.00, 'service', 'active'),
(2, 1, 2, 'Enterprise Cloud Accounting Migration Service', 'SKU-CON-002', '998311', 'HOURS', 4500.00, 1200.00, 18.00, 250.00, 20.00, 'service', 'active'),
(3, 1, 3, 'Dell PowerEdge Rack Server Node 32GB', 'SKU-SRV-003', '847150', 'PCS', 85000.00, 68000.00, 18.00, 8.00, 2.00, 'product', 'active'),
(4, 1, 3, 'Cisco Catalyst 24-Port Gigabit Managed Switch', 'SKU-NET-004', '851762', 'PCS', 24500.00, 18500.00, 18.00, 14.00, 3.00, 'product', 'active'),
(5, 1, 1, 'Multi-Branch Database Synchronization Module', 'SKU-MOD-005', '998314', 'PCS', 18000.00, 5000.00, 18.00, 100.00, 5.00, 'service', 'active');

-- Seed Invoices
INSERT INTO `invoices` (`id`, `company_id`, `party_id`, `invoice_number`, `invoice_date`, `due_date`, `subtotal`, `discount_amount`, `tax_rate`, `cgst_amount`, `sgst_amount`, `igst_amount`, `tax_amount`, `total_amount`, `paid_amount`, `balance_due`, `status`, `payment_mode`, `notes`, `terms`) VALUES
(1, 1, 1, 'INV-2026-001', DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 5 DAY), 85000.00, 0.00, 18.00, 0.00, 0.00, 15300.00, 15300.00, 100300.00, 100300.00, 0.00, 'paid', 'Bank Transfer', 'Interstate Sales to Maharashtra', 'Payment received in full.'),
(2, 1, 2, 'INV-2026-002', DATE_SUB(CURDATE(), INTERVAL 12 DAY), DATE_ADD(CURDATE(), INTERVAL 3 DAY), 120000.00, 2000.00, 18.00, 0.00, 0.00, 21240.00, 21240.00, 139240.00, 139240.00, 0.00, 'paid', 'UPI / IMPS', 'Cloud Architecture Setup', 'Full payment credited to HDFC Bank.'),
(3, 1, 3, 'INV-2026-003', DATE_SUB(CURDATE(), INTERVAL 4 DAY), DATE_ADD(CURDATE(), INTERVAL 11 DAY), 45000.00, 0.00, 18.00, 4050.00, 4050.00, 0.00, 8100.00, 53100.00, 0.00, 53100.00, 'unpaid', 'Bank Transfer', 'Intrastate Sales in Karnataka (CGST + SGST)', '15 days credit period.');

-- Seed Invoice Items
INSERT INTO `invoice_items` (`id`, `invoice_id`, `product_id`, `item_description`, `hsn_code`, `quantity`, `unit_price`, `discount_percent`, `tax_rate`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total`) VALUES
(1, 1, 3, 'Dell PowerEdge Rack Server Node 32GB', '847150', 1.00, 85000.00, 0.00, 18.00, 0.00, 0.00, 15300.00, 100300.00),
(2, 2, 2, 'Enterprise Cloud Accounting Migration Service', '998311', 20.00, 4500.00, 0.00, 18.00, 0.00, 0.00, 16200.00, 106200.00),
(3, 2, 1, 'Cloud-Tally Business Pro Subscription (Annual)', '998313', 2.00, 14999.00, 0.00, 18.00, 0.00, 0.00, 5399.64, 35397.64),
(4, 3, 4, 'Cisco Catalyst 24-Port Gigabit Managed Switch', '851762', 1.00, 24500.00, 0.00, 18.00, 2205.00, 2205.00, 0.00, 28910.00),
(5, 3, 5, 'Multi-Branch Database Synchronization Module', '998314', 1.00, 18000.00, 0.00, 18.00, 1620.00, 1620.00, 0.00, 21240.00);

-- Seed Purchases
INSERT INTO `purchases` (`id`, `company_id`, `party_id`, `bill_number`, `purchase_date`, `due_date`, `subtotal`, `discount_amount`, `tax_amount`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total_amount`, `paid_amount`, `balance_due`, `status`, `payment_mode`, `notes`) VALUES
(1, 1, 4, 'BILL-DEL-9912', DATE_SUB(CURDATE(), INTERVAL 25 DAY), DATE_SUB(CURDATE(), INTERVAL 10 DAY), 135000.00, 0.00, 24300.00, 12150.00, 12150.00, 0.00, 159300.00, 159300.00, 0.00, 'paid', 'Bank Transfer', 'Server hardware stocking for projects');

-- Seed Purchase Items
INSERT INTO `purchase_items` (`id`, `purchase_id`, `product_id`, `item_description`, `hsn_code`, `quantity`, `unit_price`, `tax_rate`, `cgst_amount`, `sgst_amount`, `igst_amount`, `total`) VALUES
(1, 1, 3, 'Dell PowerEdge Rack Server Node 32GB', '847150', 2.00, 67500.00, 18.00, 12150.00, 12150.00, 0.00, 159300.00);

-- Seed Payments
INSERT INTO `payments` (`id`, `company_id`, `type`, `invoice_id`, `purchase_id`, `party_id`, `bank_account_id`, `payment_date`, `amount`, `payment_mode`, `reference_number`, `notes`) VALUES
(1, 1, 'receipt', 1, NULL, 1, 1, DATE_SUB(CURDATE(), INTERVAL 6 DAY), 100300.00, 'Bank Transfer', 'NEFT-BLU-9921', 'Cleared in HDFC Bank'),
(2, 1, 'receipt', 2, NULL, 2, 1, DATE_SUB(CURDATE(), INTERVAL 2 DAY), 139240.00, 'UPI / IMPS', 'UPI-KAV-7781', 'Received via QR/UPI payment'),
(3, 1, 'payment', NULL, 1, 4, 1, DATE_SUB(CURDATE(), INTERVAL 12 DAY), 159300.00, 'Bank Transfer', 'RTGS-DEL-3312', 'Payment cleared to Dell India');

-- Seed Journal Entries (Double-Entry Log)
INSERT INTO `journal_entries` (`id`, `company_id`, `voucher_type`, `voucher_number`, `entry_date`, `reference_no`, `narration`, `total_debit`, `total_credit`) VALUES
(1, 1, 'sales', 'SAL-2026-001', DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'INV-2026-001', 'Sales invoice INV-2026-001 to BlueStar Logistics', 100300.00, 100300.00),
(2, 1, 'purchase', 'PUR-2026-001', DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'BILL-DEL-9912', 'Purchase bill BILL-DEL-9912 from Dell Enterprise', 159300.00, 159300.00),
(3, 1, 'payment', 'PMT-2026-001', DATE_SUB(CURDATE(), INTERVAL 15 DAY), 'RENT-CHQ-01', 'Office rent payment for Current Month', 42000.00, 42000.00);

INSERT INTO `journal_items` (`id`, `journal_entry_id`, `ledger_id`, `debit`, `credit`, `description`) VALUES
-- Entry 1 (Sales)
(1, 1, 1, 100300.00, 0.00, 'HDFC Bank debited upon receipt'),
(2, 1, 7, 0.00, 85000.00, 'Sales Account credited'),
(3, 1, 3, 0.00, 15300.00, 'Output IGST credited'),
-- Entry 2 (Purchase)
(4, 2, 8, 135000.00, 0.00, 'Purchase Account debited'),
(5, 2, 5, 12150.00, 0.00, 'Input CGST debited'),
(6, 2, 6, 12150.00, 0.00, 'Input SGST debited'),
(7, 2, 1, 0.00, 159300.00, 'HDFC Bank credited on payment'),
-- Entry 3 (Rent)
(8, 3, 9, 42000.00, 0.00, 'Office Rent expense debited'),
(9, 3, 1, 0.00, 42000.00, 'HDFC Bank credited');

-- Seed Stock Transactions
INSERT INTO `stock_transactions` (`id`, `company_id`, `product_id`, `transaction_type`, `quantity`, `unit_price`, `reference_type`, `reference_id`, `transaction_date`, `notes`) VALUES
(1, 1, 3, 'in', 2.00, 67500.00, 'purchase', 1, DATE_SUB(CURDATE(), INTERVAL 25 DAY), 'Received from Dell'),
(2, 1, 3, 'out', 1.00, 85000.00, 'invoice', 1, DATE_SUB(CURDATE(), INTERVAL 20 DAY), 'Dispatched on INV-2026-001'),
(3, 1, 4, 'in', 15.00, 18500.00, 'opening', NULL, DATE_SUB(CURDATE(), INTERVAL 30 DAY), 'Opening inventory batch'),
(4, 1, 4, 'out', 1.00, 24500.00, 'invoice', 3, DATE_SUB(CURDATE(), INTERVAL 4 DAY), 'Dispatched on INV-2026-003');
