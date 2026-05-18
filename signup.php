<?php
session_start();
include 'db_connect.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name']));
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $password = trim($_POST['password']);
    $confirm_password = trim($_POST['confirm_password']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $department = mysqli_real_escape_string($conn, trim($_POST['department']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $employee_id = mysqli_real_escape_string($conn, trim($_POST['employee_id']));

    $errors = [];

    if (empty($full_name)) $errors[] = "Full name is required";
    if (empty($username)) $errors[] = "Username is required";
    if (empty($email)) $errors[] = "Email is required";
    if (empty($password)) $errors[] = "Password is required";
    if (empty($role)) $errors[] = "Role is required";
    if (empty($department)) $errors[] = "Department is required";
    if (empty($employee_id)) $errors[] = "Employee ID is required";

    if (strlen($username) < 4) $errors[] = "Username must be at least 4 characters";
    if (strlen($password) < 6) $errors[] = "Password must be at least 6 characters";
    if ($password !== $confirm_password) $errors[] = "Passwords do not match";

    // Check duplicates using prepared statements
    $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE username = ?");
    mysqli_stmt_bind_param($check_stmt, "s", $username);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    if (mysqli_stmt_num_rows($check_stmt) > 0) $errors[] = "Username already taken.";
    mysqli_stmt_close($check_stmt);

    $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE email = ?");
    mysqli_stmt_bind_param($check_stmt, "s", $email);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    if (mysqli_stmt_num_rows($check_stmt) > 0) $errors[] = "Email already registered.";
    mysqli_stmt_close($check_stmt);

    $check_stmt = mysqli_prepare($conn, "SELECT user_id FROM users WHERE employee_id = ?");
    mysqli_stmt_bind_param($check_stmt, "s", $employee_id);
    mysqli_stmt_execute($check_stmt);
    mysqli_stmt_store_result($check_stmt);
    if (mysqli_stmt_num_rows($check_stmt) > 0) $errors[] = "Employee ID already registered.";
    mysqli_stmt_close($check_stmt);

    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $stmt = mysqli_prepare($conn, "INSERT INTO users (full_name, username, email, password, role, department, phone, employee_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssssss", $full_name, $username, $email, $hashed_password, $role, $department, $phone, $employee_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = "<div class='alert alert-success'><i class='fas fa-check-circle'></i> Account created successfully! <a href='login.php' style='color: #155724; text-decoration: underline; font-weight: 600;'>Click here to login</a></div>";
        } else {
            $message = "<div class='alert alert-danger'><i class='fas fa-exclamation-triangle'></i> Error: " . mysqli_error($conn) . "</div>";
        }
        mysqli_stmt_close($stmt);
    } else {
        $message = "<div class='alert alert-danger'><i class='fas fa-times-circle'></i> " . implode("<br>", $errors) . "</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up | Clinic Visit Log System</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="style.css">
    <style>
        .signup-body {
            background: linear-gradient(135deg, #0a2b5e 0%, #1a4a8a 50%, #0d3b6e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
        }
        .signup-container {
            background: white;
            border-radius: 24px;
            padding: 2.5rem;
            width: 100%;
            max-width: 600px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideUp 0.5s ease;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(30px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .signup-logo {
            text-align: center;
            margin-bottom: 1.5rem;
        }
        .signup-logo .logo-icon {
            font-size: 3rem;
            margin-bottom: 0.3rem;
            display: block;
        }
        .signup-logo h1 {
            color: #0a2b5e;
            font-size: 1.4rem;
            margin-bottom: 0.2rem;
        }
        .signup-logo p {
            color: #6c757d;
            font-size: 0.8rem;
        }
        .form-section-title {
            color: #0a2b5e;
            font-weight: 600;
            font-size: 0.95rem;
            margin: 1.2rem 0 0.8rem 0;
            padding-bottom: 0.4rem;
            border-bottom: 2px solid #cfe2ff;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1rem;
        }
        .form-group {
            margin-bottom: 0.8rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.4rem;
            font-weight: 600;
            color: #0a2b5e;
            font-size: 0.8rem;
        }
        .form-group label .required {
            color: #dc3545;
        }
        .input-wrapper {
            position: relative;
        }
        .input-wrapper i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #0a2b5e;
            font-size: 0.9rem;
        }
        .input-wrapper input, .input-wrapper select {
            width: 100%;
            padding: 12px 12px 12px 40px;
            border: 2px solid #dee2e6;
            border-radius: 12px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }
        .input-wrapper input:focus, .input-wrapper select:focus {
            border-color: #1a4a8a;
            outline: none;
            box-shadow: 0 0 0 4px rgba(26,74,138,0.1);
        }
        .form-group.full-width {
            grid-column: span 2;
        }
        .signup-btn {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #0a2b5e, #1a4a8a);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            font-size: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 0.5rem;
        }
        .signup-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(10,43,94,0.3);
        }
        .signup-footer {
            text-align: center;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e9ecef;
        }
        .signup-footer p {
            color: #6c757d;
            font-size: 0.85rem;
            margin-bottom: 0.5rem;
        }
        .signup-footer a {
            color: #0a2b5e;
            font-weight: 600;
            text-decoration: none;
        }
        .signup-footer a:hover {
            text-decoration: underline;
        }
        .alert {
            padding: 12px 15px;
            border-radius: 12px;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 500;
            font-size: 0.85rem;
        }
        .alert-danger {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        @media (max-width: 600px) {
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full-width { grid-column: span 1; }
            .signup-container { padding: 1.5rem; }
        }
    </style>
</head>
<body class="signup-body">
    <div class="signup-container">
        <div class="signup-logo">
            <span class="logo-icon">🏥</span>
            <h1>Create Staff Account</h1>
            <p>Register as Admin, Doctor, or Clinic Staff</p>
        </div>

        <?php echo $message; ?>

        <form method="POST" action="">
            <div class="form-section-title"><i class="fas fa-id-card"></i> Personal Information</div>
            <div class="form-grid">
                <div class="form-group full-width">
                    <label><i class="fas fa-user"></i> Full Name <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user"></i>
                        <input type="text" name="full_name" placeholder="e.g., Juan Dela Cruz" required value="<?= isset($_POST['full_name']) ? htmlspecialchars($_POST['full_name']) : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-circle"></i> Username <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user-circle"></i>
                        <input type="text" name="username" placeholder="Min 4 characters" required minlength="4" value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-envelope"></i> Email <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-envelope"></i>
                        <input type="email" name="email" placeholder="staff@clinic.com" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
                    </div>
                </div>
            </div>

            <div class="form-section-title"><i class="fas fa-briefcase"></i> Employment Details</div>
            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-id-badge"></i> Employee ID <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-id-badge"></i>
                        <input type="text" name="employee_id" placeholder="e.g., EMP-001" required value="<?= isset($_POST['employee_id']) ? htmlspecialchars($_POST['employee_id']) : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Role <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-user-tag"></i>
                        <select name="role" required>
                            <option value="">Select Role</option>
                            <option value="Admin" <?= isset($_POST['role']) && $_POST['role'] == 'Admin' ? 'selected' : '' ?>>Admin</option>
                            <option value="Doctor" <?= isset($_POST['role']) && $_POST['role'] == 'Doctor' ? 'selected' : '' ?>>Doctor</option>
                            <option value="Nurse" <?= isset($_POST['role']) && $_POST['role'] == 'Nurse' ? 'selected' : '' ?>>Nurse</option>
                            <option value="Staff" <?= isset($_POST['role']) && $_POST['role'] == 'Staff' ? 'selected' : '' ?>>Clinic Staff</option>
                        </select>
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-building"></i> Department <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-building"></i>
                        <input type="text" name="department" placeholder="e.g., General Medicine" required value="<?= isset($_POST['department']) ? htmlspecialchars($_POST['department']) : '' ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-phone"></i> Phone Number</label>
                    <div class="input-wrapper">
                        <i class="fas fa-phone"></i>
                        <input type="tel" name="phone" placeholder="e.g., 09123456789" value="<?= isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : '' ?>">
                    </div>
                </div>
            </div>

            <div class="form-section-title"><i class="fas fa-lock"></i> Security</div>
            <div class="form-grid">
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="password" placeholder="Min 6 characters" required minlength="6">
                    </div>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-lock"></i> Confirm Password <span class="required">*</span></label>
                    <div class="input-wrapper">
                        <i class="fas fa-lock"></i>
                        <input type="password" name="confirm_password" placeholder="Re-enter password" required minlength="6">
                    </div>
                </div>
            </div>

            <button type="submit" class="signup-btn">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
        </form>

        <div class="signup-footer">
            <p>Already have an account?</p>
            <a href="login.php"><i class="fas fa-sign-in-alt"></i> Sign In Here</a>
        </div>
    </div>
</body>
</html>