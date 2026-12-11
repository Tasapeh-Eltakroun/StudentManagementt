
<?php

session_start();
require_once 'includes/db.php';

$error = '';

if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'من فضلك أدخل اسم المستخدم وكلمة المرور';
    } else {

        $stmt = $pdo->prepare("
            SELECT id, username, password_hash, role
            FROM users
            WHERE username = ?
            LIMIT 1
        ");

        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {

            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            header('Location: dashboard.php');
            exit;

        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - EduManage</title>

    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        body {
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #f5f6f2;
            font-family: Arial, sans-serif;
        }

        .login-card {
            width: 90%;
            max-width: 420px;
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 5px 25px rgba(0,0,0,.07);
        }

        .login-card h1 {
            color: #293c32;
            text-align: center;
            margin-bottom: 10px;
        }

        .login-card p {
            color: #777;
            text-align: center;
            margin-bottom: 25px;
        }

        .login-card .btn {
            width: 100%;
            margin-top: 10px;
            cursor: pointer;
        }

        .error-message {
            background: #ffeaea;
            color: #b42318;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 18px;
            text-align: center;
        }
    </style>
</head>

<body>

<div class="login-card">

    <h1>EduManage</h1>
    <p>نظام إدارة درجات الطلاب</p>

    <?php if ($error !== ''): ?>
        <div class="error-message">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <div class="form-group">
            <label>اسم المستخدم</label>
            <input
                type="text"
                name="username"
                class="form-control"
                required
                autocomplete="username"
            >
        </div>

        <div class="form-group">
            <label>كلمة المرور</label>
            <input
                type="password"
                name="password"
                class="form-control"
                required
                autocomplete="current-password"
            >
        </div>

        <button type="submit" class="btn">
            تسجيل الدخول
        </button>

    </form>

</div>

</body>
</html>
