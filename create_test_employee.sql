-- First, create the employee record
INSERT INTO employees (
    first_name,
    last_name,
    email,
    phone_number,
    hire_date,
    job_title,
    department,
    basic_salary
) VALUES (
    'John',
    'Doe',
    'john.doe2@example.com',
    '1234567890',
    CURRENT_DATE,
    'Software Developer',
    'IT',
    50000.00
);

-- Create user account with password: employee123
INSERT INTO users (
    username,
    password,
    role_id,
    employee_id
) VALUES (
    'johndoe2',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
    2, -- Role ID for Employee
    (SELECT id FROM employees WHERE email = 'john.doe2@example.com')
);

-- Update the employee record with the user ID
UPDATE employees 
SET user_id = (SELECT id FROM users WHERE username = 'johndoe2')
WHERE email = 'john.doe2@example.com'; 