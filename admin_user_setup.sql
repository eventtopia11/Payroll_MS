-- First ensure roles table exists and has admin role
INSERT INTO roles (role_name) VALUES ('Admin')
ON DUPLICATE KEY UPDATE id = id;

-- Get the admin role ID
SET @admin_role_id = (SELECT id FROM roles WHERE role_name = 'Admin');

-- Insert default admin user
-- Default credentials:
-- Username: admin
-- Password: admin123
-- IMPORTANT: Change these credentials after first login!
INSERT INTO users (username, password, role_id, created_at) VALUES 
('admin', '$2y$10$Ea.F.ImtG.pM.3g4.s3j3O4zJ3p9qJ/L6w8cKz.O0tA5uC9e.w8m6', @admin_role_id, CURRENT_TIMESTAMP)
ON DUPLICATE KEY UPDATE id = id; 