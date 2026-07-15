<?php
session_start();
require_once 'includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        if ($stmt === false) {
            $error = 'Database error: ' . $conn->error;
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $user = $stmt->get_result()->fetch_assoc();
            $valid = $user && ($password === $user['password'] || password_verify($password, $user['password']));
            if ($valid) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['full_name'];
                $_SESSION['user_role'] = $user['role'];
                header("Location: index.php");
                exit();
            }
            $error = 'Invalid username or password';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo getOrgName(); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2d8f4e, #1a6b35);
            margin: 0;
        }
        .login-box {
            background: #fff;
            border-radius: 16px;
            padding: 40px;
            width: 100%;
            max-width: 400px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            text-align: center;
        }
        .login-box img {
            width: 90px;
            height: 90px;
            border-radius: 50%;
            object-fit: contain;
            border: 3px solid #2d8f4e;
            padding: 5px;
            margin-bottom: 15px;
        }
        .login-box h4 { font-weight: 700; color: #1a6b35; margin-bottom: 5px; }
        .login-box p { color: #888; font-size: 13px; margin-bottom: 25px; }
        .login-box .form-label { font-weight: 600; font-size: 13px; }
        .login-box .form-control { border-radius: 8px; padding: 10px 14px; }
        .btn-login {
            background: #2d8f4e;
            color: #fff;
            border: none;
            padding: 10px;
            border-radius: 8px;
            font-weight: 600;
            width: 100%;
        }
        .btn-login:hover { background: #1a6b35; color: #fff; }
        .alert-error {
            background: #fff5f5;
            color: #e53e3e;
            border-radius: 8px;
            padding: 10px;
            font-size: 14px;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <img src="<?php echo getOrgLogo(); ?>" alt="Logo">
        <h4><?php echo strtoupper(getOrgName()); ?></h4>
        <p>Sign in to continue</p>

        <?php if ($error): ?>
            <div class="alert-error"><?php echo $error; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3 text-start">
                <label class="form-label">Username</label>
                <input type="text" name="username" class="form-control" placeholder="Username" required autofocus>
            </div>
            <div class="mb-3 text-start">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" placeholder="Password" required>
            </div>
            <button type="submit" class="btn-login">Login</button>
        </form>
    </div>
</body>
</html>
