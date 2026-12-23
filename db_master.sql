CREATE TABLE IF NOT EXISTS plans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  cpu_label VARCHAR(50) NOT NULL,
  ram_label VARCHAR(50) NOT NULL,
  storage_limit_mb INT NOT NULL,
  azure_tier_note VARCHAR(150) NOT NULL,
  price_monthly INT NOT NULL
);

INSERT INTO plans (name, cpu_label, ram_label, storage_limit_mb, azure_tier_note, price_monthly) VALUES
('Basic',      '1 vCore', '1.75–2 GB RAM', 50,   'App Service B1 + MySQL B1ms (20 GiB)', 300000),
('Pro',        '2 vCore', '3.5–4 GB RAM',  500,  'App Service B2 + MySQL B2s (32 GiB)',  800000),
('Enterprise', '4 vCore', '7–8 GB RAM',    2000, 'App Service B3 + MySQL D2ds (64 GiB)', 1800000);

CREATE TABLE IF NOT EXISTS tenants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(50) UNIQUE NOT NULL,
  company_name VARCHAR(150) NOT NULL,
  app_url VARCHAR(255) NOT NULL,
  api_token VARCHAR(100) NOT NULL,
  db_server_name VARCHAR(150) NOT NULL,
  plan_id INT NOT NULL,
  status VARCHAR(30) DEFAULT 'ACTIVE',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (plan_id) REFERENCES plans(id)
);

CREATE TABLE IF NOT EXISTS billing_orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT NOT NULL,
  from_plan_id INT NOT NULL,
  to_plan_id INT NOT NULL,
  amount INT NOT NULL,
  payment_status VARCHAR(20) DEFAULT 'PAID',
  payment_ref VARCHAR(100),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id),
  FOREIGN KEY (from_plan_id) REFERENCES plans(id),
  FOREIGN KEY (to_plan_id) REFERENCES plans(id)
);

CREATE TABLE IF NOT EXISTS update_logs (
  id INT AUTO_INCREMENT PRIMARY KEY,
  tenant_id INT NOT NULL,
  action VARCHAR(50) NOT NULL,
  result_text TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (tenant_id) REFERENCES tenants(id)
);