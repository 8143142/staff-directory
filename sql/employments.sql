-- Миграция: несколько ТОО на одного сотрудника
-- Выполните в phpMyAdmin (база staff_directory) ОДИН РАЗ

CREATE TABLE IF NOT EXISTS employee_employments (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  employee_id INT UNSIGNED NOT NULL,
  employer_too VARCHAR(200) NOT NULL DEFAULT '',
  status ENUM('active','dismissed','on_leave','probation') NOT NULL DEFAULT 'active',
  position VARCHAR(200) DEFAULT NULL,
  department VARCHAR(200) DEFAULT NULL,
  work_schedule VARCHAR(200) DEFAULT NULL,
  hire_date DATE DEFAULT NULL,
  dismissal_date DATE DEFAULT NULL,
  vacation_from DATE DEFAULT NULL,
  vacation_to DATE DEFAULT NULL,
  vacation_pay DECIMAL(12,2) DEFAULT NULL,
  salary_tranche_1 DECIMAL(12,2) DEFAULT NULL,
  salary_tranche_2 DECIMAL(12,2) DEFAULT NULL,
  salary_tranche_3 DECIMAL(12,2) DEFAULT NULL,
  salary_tranche_4 DECIMAL(12,2) DEFAULT NULL,
  salary_extra DECIMAL(12,2) DEFAULT NULL,
  salary_bonus_orders TEXT DEFAULT NULL,
  salary_total DECIMAL(12,2) DEFAULT NULL,
  salary_card_bank VARCHAR(100) DEFAULT NULL,
  accountable_assets TEXT DEFAULT NULL,
  advances_balance TEXT DEFAULT NULL,
  contract_number VARCHAR(50) DEFAULT NULL,
  contract_date DATE DEFAULT NULL,
  material_resp_number VARCHAR(50) DEFAULT NULL,
  material_resp_date DATE DEFAULT NULL,
  nda_number VARCHAR(50) DEFAULT NULL,
  nda_date DATE DEFAULT NULL,
  hire_order_number VARCHAR(50) DEFAULT NULL,
  hire_order_date DATE DEFAULT NULL,
  dismissal_order_number VARCHAR(50) DEFAULT NULL,
  dismissal_order_date DATE DEFAULT NULL,
  sort_order SMALLINT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_emp (employee_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Колонка для привязки документов к ТОО (если ещё нет)
ALTER TABLE employee_documents
  ADD COLUMN IF NOT EXISTS employment_id INT UNSIGNED NULL AFTER employee_id;

-- MySQL < 8.0 не поддерживает IF NOT EXISTS для колонки — если ошибка, выполните вручную:
-- ALTER TABLE employee_documents ADD COLUMN employment_id INT UNSIGNED NULL AFTER employee_id;
