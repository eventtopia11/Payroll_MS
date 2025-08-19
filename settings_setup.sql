-- Create settings table
CREATE TABLE IF NOT EXISTS settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert default settings
INSERT INTO settings (setting_key, setting_value) VALUES
('company_name', 'PayrollMS'),
('company_address', '123 Business Street'),
('company_phone', '+1234567890'),
('company_email', 'info@payrollms.com'),
('tax_rate', '10'),
('leave_days', '20')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value); 