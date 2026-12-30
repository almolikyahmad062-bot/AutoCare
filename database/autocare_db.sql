-- AutoCare database schema; import this file with phpMyAdmin.
CREATE DATABASE IF NOT EXISTS autocare_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE autocare_db;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  email VARCHAR(150) NULL,
  address VARCHAR(500) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_customers_name (full_name), INDEX idx_customers_phone (phone)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS technicians (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(150) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  specialty VARCHAR(100) NOT NULL DEFAULT '',
  address VARCHAR(500) NULL,
  employment_status ENUM('active','inactive') NOT NULL DEFAULT 'active',
  hired_at DATE NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL UNIQUE,
  full_name VARCHAR(150) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','receptionist','technician','accountant') NOT NULL,
  technician_id BIGINT UNSIGNED NULL,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_users_technician FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE SET NULL,
  UNIQUE KEY uq_users_technician (technician_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS vehicles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  customer_id BIGINT UNSIGNED NOT NULL,
  plate_number VARCHAR(30) NOT NULL UNIQUE,
  vehicle_type VARCHAR(100) NOT NULL DEFAULT '',
  make VARCHAR(100) NOT NULL,
  model VARCHAR(100) NOT NULL,
  year SMALLINT UNSIGNED NOT NULL,
  color VARCHAR(50) NOT NULL DEFAULT '',
  vin VARCHAR(80) NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_vehicles_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY uq_vehicles_owner_id (id, customer_id),
  INDEX idx_vehicles_customer (customer_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS spare_parts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  description VARCHAR(1000) NULL,
  quantity INT UNSIGNED NOT NULL DEFAULT 0,
  purchase_price DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  selling_price DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  minimum_stock INT UNSIGNED NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_spare_parts_name (name)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maintenance_requests (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  request_code VARCHAR(32) NOT NULL UNIQUE,
  customer_id BIGINT UNSIGNED NOT NULL,
  vehicle_id BIGINT UNSIGNED NOT NULL,
  technician_id BIGINT UNSIGNED NULL,
  maintenance_type VARCHAR(150) NOT NULL,
  problem_description TEXT NOT NULL,
  technician_notes TEXT NULL,
  labor_cost DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  status ENUM('pending','in_progress','completed','delivered') NOT NULL DEFAULT 'pending',
  received_at DATE NOT NULL,
  completed_at DATETIME NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_maintenance_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_maintenance_vehicle_owner FOREIGN KEY (vehicle_id, customer_id) REFERENCES vehicles(id, customer_id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_maintenance_technician FOREIGN KEY (technician_id) REFERENCES technicians(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_maintenance_status (status), INDEX idx_maintenance_tech (technician_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS maintenance_parts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  maintenance_id BIGINT UNSIGNED NOT NULL,
  spare_part_id BIGINT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mp_maintenance FOREIGN KEY (maintenance_id) REFERENCES maintenance_requests(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT fk_mp_spare_part FOREIGN KEY (spare_part_id) REFERENCES spare_parts(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  UNIQUE KEY uq_maintenance_part (maintenance_id, spare_part_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS invoices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_number VARCHAR(32) NOT NULL UNIQUE,
  maintenance_id BIGINT UNSIGNED NOT NULL UNIQUE,
  issued_at DATE NOT NULL,
  labor_cost DECIMAL(12,2) UNSIGNED NOT NULL,
  parts_cost DECIMAL(12,2) UNSIGNED NOT NULL,
  total DECIMAL(12,2) UNSIGNED NOT NULL,
  amount_paid DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0,
  balance DECIMAL(12,2) UNSIGNED NOT NULL,
  payment_status ENUM('unpaid','partial','paid') NOT NULL DEFAULT 'unpaid',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_invoices_maintenance FOREIGN KEY (maintenance_id) REFERENCES maintenance_requests(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_invoices_payment_status (payment_status)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS payments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  invoice_id BIGINT UNSIGNED NOT NULL,
  amount DECIMAL(12,2) UNSIGNED NOT NULL,
  payment_method ENUM('cash','card','bank_transfer','other') NOT NULL DEFAULT 'cash',
  notes VARCHAR(500) NULL,
  paid_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_payments_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE RESTRICT ON UPDATE CASCADE,
  INDEX idx_payments_invoice (invoice_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS settings (
  id TINYINT UNSIGNED PRIMARY KEY,
  center_name VARCHAR(150) NOT NULL DEFAULT 'AutoCare Center',
  phone VARCHAR(30) NOT NULL DEFAULT '',
  address VARCHAR(500) NOT NULL DEFAULT '',
  email VARCHAR(150) NOT NULL DEFAULT '',
  logo_path VARCHAR(255) NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT IGNORE INTO technicians(id,full_name,phone,specialty,address,employment_status,hired_at) VALUES
(1,'أحمد محمد','7701234567','ميكانيكا','صنعاء','active','2023-02-01'),
(2,'خالد يوسف','7719876543','كهرباء','صنعاء','active','2022-09-15'),
(3,'عمر علي','7721112233','مكيفات','تعز','active','2024-01-10');
-- Demo password for all accounts: password (change it after first login).
INSERT IGNORE INTO users(id,username,full_name,password,role,technician_id) VALUES
(1,'admin','مدير النظام','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin',NULL),
(2,'reception','موظف الاستقبال','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','receptionist',NULL),
(3,'tech','أحمد محمد','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','technician',1),
(4,'accountant','المحاسب','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','accountant',NULL);
INSERT IGNORE INTO customers(id,full_name,phone,email,address) VALUES
(1,'أحمد علي','7701234567','ahmed@example.test','صنعاء - حدة'),
(2,'محمد خالد','7719876543','m.khaled@example.test','صنعاء - التحرير'),
(3,'علي حسن','7721112233',NULL,'تعز');
INSERT IGNORE INTO vehicles(id,customer_id,plate_number,vehicle_type,make,model,year,color,vin) VALUES
(1,1,'1234 ص ن','سيدان','تويوتا','كورولا',2020,'أبيض','JTDBR32E720000001'),
(2,2,'5678 ص ن','سيدان','هيونداي','سوناتا',2019,'فضي','KMHE341DBKA000002'),
(3,3,'9012 ت ع','SUV','كيا','سبورتاج',2021,'أسود',NULL);
INSERT IGNORE INTO spare_parts(id,name,description,quantity,purchase_price,selling_price,minimum_stock) VALUES
(1,'فلتر زيت','فلتر زيت المحرك',18,25.00,40.00,5),
(2,'بطارية 70 أمبير','بطارية سيارة 12 فولت',9,230.00,300.00,3),
(3,'زيت محرك 5W-30','عبوة لتر واحد',25,22.00,35.00,8),
(4,'شمعات إشعال','طقم أربع قطع',3,45.00,70.00,4);
INSERT IGNORE INTO maintenance_requests(id,request_code,customer_id,vehicle_id,technician_id,maintenance_type,problem_description,technician_notes,labor_cost,status,received_at,completed_at) VALUES
(1,'SR-000001',1,1,1,'تغيير زيت وفلاتر','موعد صيانة دورية وتغيير زيت المحرك','تم الفحص والتغيير',80.00,'completed',CURDATE(),NOW()),
(2,'SR-000002',2,2,2,'فحص كهرباء','صوت عند تشغيل المحرك ومشكلة في البطارية','الفحص جارٍ',120.00,'in_progress',CURDATE(),NULL),
(3,'SR-000003',3,3,3,'فحص عام','فحص دوري قبل السفر',NULL,100.00,'pending',CURDATE(),NULL);
INSERT IGNORE INTO maintenance_parts(maintenance_id,spare_part_id,quantity,unit_price) VALUES(1,1,1,40.00),(1,3,4,35.00);
INSERT IGNORE INTO invoices(id,invoice_number,maintenance_id,issued_at,labor_cost,parts_cost,total,amount_paid,balance,payment_status) VALUES
(1,'INV-000001',1,CURDATE(),80.00,180.00,260.00,200.00,60.00,'partial');
INSERT IGNORE INTO payments(invoice_id,amount,payment_method,notes) VALUES(1,200.00,'cash','دفعة أولى');
INSERT IGNORE INTO settings(id,center_name,phone,address,email) VALUES(1,'AutoCare Center','7700000000','صنعاء - الجمهورية اليمنية','service@example.test');
