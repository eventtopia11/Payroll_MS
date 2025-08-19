<?php
require_once '../includes/config.php';

// Redirect if already logged in as employee
if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'Employee') {
    header("Location: dashboard.php");
    exit();
}

$error = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        // Check employee credentials
        $stmt = $conn->prepare("SELECT u.id, u.username, u.password, r.role_name 
                              FROM users u 
                              JOIN roles r ON u.role_id = r.id 
                              WHERE u.username = ? AND r.role_name = 'Employee'");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $employee = $result->fetch_assoc();
            if (password_verify($password, $employee['password'])) {
                // Set session variables
                $_SESSION['user_id'] = $employee['id'];
                $_SESSION['username'] = $employee['username'];
                $_SESSION['role'] = 'Employee';
                
                // Update last login timestamp
                $update = $conn->prepare("UPDATE users SET last_login = CURRENT_TIMESTAMP() WHERE id = ?");
                $update->bind_param("i", $employee['id']);
                $update->execute();
                $update->close();
                
                // Redirect to employee dashboard
                header("Location: dashboard.php");
                exit();
            } else {
                $error = "Invalid password.";
            }
        } else {
            $error = "Employee account not found.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Login - PayrollMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="landing-container">
        <nav class="nav-container">
            <a href="../index.php" class="logo">
                <i class="fas fa-briefcase"></i>
                PayrollMS
            </a>
        </nav>

        <div class="form-container">
            <h2><i class="fas fa-user"></i> Employee Login</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" id="loginForm">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" required 
                           value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="password-input-group">
                        <input type="password" id="password" name="password" required>
                        <i class="fas fa-eye toggle-password"></i>
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-container">
                        <input type="checkbox" name="remember" id="remember">
                        <span class="checkmark"></span>
                        Remember me
                    </label>
                </div>

                <button type="submit" class="form-submit">
                    <i class="fas fa-sign-in-alt"></i>
                    Login as Employee
                </button>
            </form>

            <div class="form-footer">
                <p>
                    <a href="../index.php">
                        <i class="fas fa-arrow-left"></i>
                        Back to Home
                    </a>
                </p>
            </div>
        </div>
    </div>

    <style>
        .alert {
            padding: 1rem;
            border-radius: 0.5rem;
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .alert-danger {
            background-color: #fef2f2;
            color: var(--danger-color);
            border: 1px solid #fee2e2;
        }

        .form-container h2 {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-bottom: 2rem;
        }

        .form-container h2 i {
            font-size: 1.5rem;
            color: var(--primary-color);
        }

        .password-input-group {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 1rem;
            top: 50%;
            transform: translateY(-50%);
            cursor: pointer;
            color: #666;
        }

        .checkbox-container {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            user-select: none;
            color: #666;
        }

        .checkbox-container input {
            margin: 0;
        }

        .form-footer {
            margin-top: 1.5rem;
            text-align: center;
        }

        .form-footer a {
            color: var(--primary-color);
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }

        .form-footer a:hover {
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .form-container {
                margin: 1rem;
                padding: 1.5rem;
            }
        }
    </style>

    <script>
        // Add loading state to form submission
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const button = this.querySelector('button[type="submit"]');
            button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
            button.disabled = true;
        });

        // Toggle password visibility
        document.querySelector('.toggle-password').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            this.className = `fas fa-eye${type === 'password' ? '' : '-slash'} toggle-password`;
        });

        // Remember username if checkbox is checked
        const usernameInput = document.getElementById('username');
        const rememberCheckbox = document.getElementById('remember');

        // Load remembered username
        if (localStorage.getItem('rememberedEmployeeUsername')) {
            usernameInput.value = localStorage.getItem('rememberedEmployeeUsername');
            rememberCheckbox.checked = true;
        }

        // Save username when checkbox is toggled
        rememberCheckbox.addEventListener('change', function() {
            if (this.checked) {
                localStorage.setItem('rememberedEmployeeUsername', usernameInput.value);
            } else {
                localStorage.removeItem('rememberedEmployeeUsername');
            }
        });

        // Update stored username when typing
        usernameInput.addEventListener('input', function() {
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberedEmployeeUsername', this.value);
            }
        });
    </script>
</body>
</html> 