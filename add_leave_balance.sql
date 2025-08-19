-- Add leave balance columns to employees table
ALTER TABLE employees
ADD COLUMN annual_leave_balance INT NOT NULL DEFAULT 20,
ADD COLUMN sick_leave_balance INT NOT NULL DEFAULT 14,
ADD COLUMN unpaid_leave_balance INT NOT NULL DEFAULT 60; 