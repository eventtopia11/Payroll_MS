# Payroll Management System - Administrator Manual

## 1. Introduction

Welcome to the Payroll Management System. This manual provides a comprehensive guide for Administrators and HR personnel on how to use the system's features to manage payroll efficiently.

**Default Login:**
- **Username:** `admin`
- **Password:** `admin123`

---

## 2. The Admin Dashboard

The Dashboard is the central hub for all administrative actions. It provides quick access to all modules and a summary of key metrics like total employees and pending leave requests.

---

## 3. Managing Employees

This module allows you to handle all employee records. Navigate to **Employees** from the sidebar.

### 3.1. Viewing Employees
The main page displays a list of all employees in the system.

### 3.2. Adding a New Employee
1. Click the **Add New Employee** button.
2. Fill in the **Employee Details** such as name, email, hire date, and salary.
3. Fill in the **Login Account Details**. This will create a new user account for the employee to log in to the system.
4. Click **Create Employee**. Both the employee record and their user account will be created.

### 3.3. Editing an Employee
1. On the employee list, click the **Edit** button next to an employee's name.
2. Modify the details in the form.
3. Click **Update Employee**. 
*(Note: You cannot change an employee's username or password from this screen.)*

### 3.4. Deleting an Employee
1. Click the **Delete** button next to an employee's name.
2. Confirm the action. This will permanently remove the employee, their login account, and all associated records (payroll, attendance, leaves). This action cannot be undone.

---

## 4. Managing Salary Components

This is where you define individual allowances and deductions for each employee.
1. From the **Employees** list, click the **Salary** button next to an employee's name.
2. Their **Basic Salary** is displayed (this is changed via the 'Edit' employee screen).
3. Use the **Add New Salary Component** form to add allowances (e.g., House Rent, Travel) or deductions (e.g., Tax, Insurance).
4. Added components will appear in the lists below and can be deleted at any time. These will be automatically included when running payroll.

---

## 5. Managing Leave Requests

Navigate to **Leave Requests** from the sidebar to manage all employee leave applications.

1. The page defaults to showing **Pending** requests. You can filter the view by clicking the status buttons (Approved, Rejected, All).
2. For each pending request, review the details.
3. Click **Approve** or **Reject**.
   - **Approving** a request automatically updates the employee's attendance record for the specified dates to "On Leave".
   - **Rejecting** a request simply updates its status.

---

## 6. Managing Attendance

Navigate to **Attendance** from the sidebar. This module is for manually managing daily attendance records.

1. Select a date using the date picker and click **View Attendance**.
2. The system will display a list of all employees and their status for that day.
   - If a leave request was approved for that day, the status will be "On Leave" and locked.
   - Otherwise, you can set the status to **Present** or **Absent**.
3. You can optionally add **Check In** and **Check Out** times.
4. Click **Save Attendance** to record the changes for that day.

---

## 7. Running Payroll

Navigate to **Payroll** from the sidebar. This is the core function for processing salaries.

1. Use the **Generate New Payroll** form to select the month and year you wish to process.
2. Click **Generate**. The system will:
   - Calculate the salary for **every employee**.
   - Factor in their basic salary, all allowances, and all deductions.
   - Calculate deductions for any days marked as "Absent" in the attendance records.
   - Save a permanent payroll record for each employee for that period.
3. Once a payroll for a period is generated, it will appear in the **Past Payroll Runs** list.

### 7.1. Viewing Payroll Details
1. In the **Past Payroll Runs** list, click **View Details** for a specific period.
2. This screen shows a summary of the payroll for that month, with a line for each employee.
3. From here, you can click **View Payslip** to see the detailed, printable payslip for an individual employee.

---

## 8. Viewing Reports

Navigate to **Reports** from the sidebar for financial overviews.

1. Select a month and year and click **Generate Report**.
2. The system will display summary cards with key metrics for that period's payroll (total net pay, total deductions, etc.).
3. A detailed breakdown for each employee in that payroll run is also provided below.

---
*End of Administrator Manual.* 