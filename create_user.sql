-- Create user account for Rohit Bista
INSERT INTO users (
    username,
    password,  -- Password will be: rohit123
    role_id,
    employee_id
) VALUES (
    'rohitb',
    '$2y$10$shjS1eZz3tVf4y5cSOSjhOh3L2bj59Y3I.pyeJ4MH7Zn0IEIXnuaW',
    2,  -- Role ID for Employee
    5   -- Employee ID from the query above
);

-- Update the employee record with the new user ID
UPDATE employees 
SET user_id = LAST_INSERT_ID()
WHERE id = 5; 