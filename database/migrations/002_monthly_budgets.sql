CREATE TABLE IF NOT EXISTS monthly_budgets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  month_key CHAR(7) NOT NULL,
  category_id INT NULL,
  budget_amount DECIMAL(12,2) NOT NULL,
  warning_threshold TINYINT NOT NULL DEFAULT 80,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_month_category (month_key, category_id)
);
