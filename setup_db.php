<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "Starting database setup...\n";

$conn = new mysqli('localhost', 'root', '');

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error . "\n");
}

echo "Connected successfully to MySQL\n";

// Create database
$sql = "CREATE DATABASE IF NOT EXISTS payroll_db";

if ($conn->query($sql)) {
    echo "Database created or already exists\n";
} else {
    echo "Error creating database: " . $conn->error . "\n";
    exit(1);
}

// Select database
if ($conn->select_db('payroll_db')) {
    echo "Selected payroll_db database\n";
} else {
    echo "Error selecting database: " . $conn->error . "\n";
    exit(1);
}

// Create roles table
$sql = "CREATE TABLE IF NOT EXISTS roles (
    id INT(11) NOT NULL AUTO_INCREMENT,
    role_name VARCHAR(50) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY role_name (role_name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    echo "Roles table created or already exists\n";
} else {
    echo "Error creating roles table: " . $conn->error . "\n";
    exit(1);
}

// Create users table
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT(11) NOT NULL AUTO_INCREMENT,
    username VARCHAR(50) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role_id INT(11) NOT NULL,
    employee_id INT(11) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (id),
    UNIQUE KEY username (username),
    KEY role_id (role_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    echo "Users table created or already exists\n";
} else {
    echo "Error creating users table: " . $conn->error . "\n";
    exit(1);
}

// Insert roles if not exists
$sql = "INSERT IGNORE INTO roles (id, role_name) VALUES (1, 'Admin'), (2, 'Employee')";
if ($conn->query($sql)) {
    echo "Roles inserted or already exist\n";
} else {
    echo "Error inserting roles: " . $conn->error . "\n";
    exit(1);
}

// Clear existing admin user
$conn->query("DELETE FROM users WHERE username = 'admin'");
echo "Cleared existing admin user\n";

// Create settings table
$sql = "CREATE TABLE IF NOT EXISTS settings (
    setting_key   VARCHAR(50)  NOT NULL PRIMARY KEY,
    setting_value TEXT         NOT NULL,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    echo "Settings table created or already exists\n";
} else {
    echo "Error creating settings table: " . $conn->error . "\n";
    exit(1);
}

//  Insert default settings 
// debugging
$sql = "INSERT INTO settings (setting_key, setting_value) VALUES
    ('company_name', 'PayrollMS'),
    ('company_address', '123 Business Street'),
    ('company_phone', '+1234567890'),
    ('company_email', 'info@payrollms.com'),
    ('tax_rate', '10'),
    ('leave_days', '20')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)";

if ($conn->query($sql)) {
    echo "Default settings inserted or already up to date\n";
} else {
    echo "Error inserting default settings: " . $conn->error . "\n";
    exit(1);
}


// Insert admin user
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);
$sql = "INSERT INTO users (username, password, role_id) VALUES ('admin', '$admin_password', 1)";
if ($conn->query($sql)) {
    echo "Admin user created successfully\n";
    echo "\nAdmin credentials:\n";
    echo "Username: admin\n";
    echo "Password: admin123\n";
} else {
    echo "Error creating admin user: " . $conn->error . "\n";
    exit(1);
}

// Show current users
$result = $conn->query("SELECT u.*, r.role_name FROM users u JOIN roles r ON u.role_id = r.id");
if ($result) {
    echo "\nCurrent users in database:\n";
    while ($row = $result->fetch_assoc()) {
        echo "Username: " . $row['username'] . ", Role: " . $row['role_name'] . "\n";
    }
} else {
    echo "Error querying users: " . $conn->error . "\n";
}

$conn->close();
echo "\nDatabase setup completed!\n";
?> 