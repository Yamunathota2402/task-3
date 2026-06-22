<?php
include("../config/db.php");

$error = '';
$success = '';

if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = isset($_POST['role']) ? $_POST['role'] : 'user';

    // Validate inputs
    if (empty($username) || empty($password)) {
        $error = "Please fill in all fields.";
    } elseif (!in_array($role, ['user', 'admin'])) {
        $error = "Invalid role selected.";
    } else {
        $username_esc = mysqli_real_escape_string($conn, $username);
        
        // Check if username already exists
        $check_sql = "SELECT id FROM users WHERE username='$username_esc'";
        $check_res = mysqli_query($conn, $check_sql);
        
        if (mysqli_num_rows($check_res) > 0) {
            $error = "Username is already taken.";
        } else {
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            $sql = "INSERT INTO users (username, password, role) VALUES ('$username_esc', '$password_hash', '$role')";
            
            if (mysqli_query($conn, $sql)) {
                $success = "Registration successful! Redirecting to login...";
                header("refresh:2;url=login.php");
            } else {
                $error = "Registration failed: " . mysqli_error($conn);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - E-Commerce Store</title>
    <link rel="stylesheet" href="../style.css">
</head>
<body>

    <div class="auth-wrapper">
        <div class="auth-card">
            <h2 class="auth-title">Create Account</h2>
            <p class="auth-sub">Join us to start browsing and purchasing</p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <?php if (!empty($success)): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>

            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-input" type="text" id="username" name="username" placeholder="Choose a username" required autocomplete="off">
                </div>

                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-input" type="password" id="password" name="password" placeholder="Create a strong password" required>
                </div>

                <div class="form-group">
                    <label class="form-label">Register As</label>
                    <div class="role-toggle-group">
                        <button type="button" class="role-toggle-btn active" data-role="user">Customer</button>
                        <button type="button" class="role-toggle-btn" data-role="admin">Admin</button>
                    </div>
                    <input type="hidden" name="role" id="roleInput" value="user">
                </div>

                <button type="submit" name="register" class="btn btn-primary auth-btn">Register</button>
            </form>

            <div class="auth-footer">
                Already have an account? <a href="login.php">Log In</a>
            </div>
        </div>
    </div>

    <script>
        const toggleButtons = document.querySelectorAll('.role-toggle-btn');
        const roleInput = document.getElementById('roleInput');

        toggleButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                toggleButtons.forEach(b => b.classList.remove('active'));
                btn.classList.add('active');
                roleInput.value = btn.getAttribute('data-role');
            });
        });
    </script>
</body>
</html>