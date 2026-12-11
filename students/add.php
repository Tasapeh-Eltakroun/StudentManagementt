<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

$error = '';

$departments = [
    'الفرقة الأولى',
    'الفرقة الثانية',
    'الفرقة الثالثة',
    'الفرقة الرابعة'
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $code = trim($_POST['student_code'] ?? '');
    $name = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $class = trim($_POST['class_name'] ?? '');

    if ($code === '' || $name === '') {
        $error = 'كود الطالب والاسم مطلوبان.';
    } elseif (!in_array($class, $departments, true)) {
        $error = 'اختار الفرقة الدراسية الصحيحة.';
    } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح.';
    } else {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO students
                (student_code, full_name, email, phone, class_name)
                VALUES (?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $code,
                $name,
                $email ?: null,
                $phone ?: null,
                $class
            ]);

            header("Location: index.php?added=1");
            exit;

        } catch (PDOException $e) {
            if ($e->getCode() == '23000') {
                $error = 'كود الطالب مستخدم من قبل. اختاري كودًا آخر.';
            } else {
                $error = 'حدث خطأ أثناء حفظ البيانات.';
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إضافة طالب | EduManage</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<div class="layout">

    <aside class="sidebar">

        <div class="logo">Edu<span>Manage</span></div>

        <p class="menu-title">القائمة الرئيسية</p>

        <a href="../dashboard.php" class="nav-link"> الرئيسية</a>
        <a href="index.php" class="nav-link active"> الطلاب</a>
        <a href="../subjects/index.php" class="nav-link"> المواد الدراسية</a>
        <a href="../grades/index.php" class="nav-link"> الدرجات</a>
        <a href="../reports/index.php" class="nav-link"> التقارير</a>

        <p class="menu-title">الحساب</p>
        <a href="../logout.php" class="nav-link"> تسجيل الخروج</a>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div>
                <h1 class="page-title">إضافة طالب جديد</h1>
                <p class="page-subtitle">أدخل بيانات الطالب واختاري فرقته الدراسية</p>
            </div>

            <a href="index.php" class="btn">العودة للطلاب</a>

        </header>

        <section class="content-card">

            <?php if ($error): ?>
                <p style="color:#b42318; margin-bottom:15px;">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>كود الطالب *</label>

                    <input
                        class="form-control"
                        type="text"
                        name="student_code"
                        required
                        value="<?= htmlspecialchars($_POST['student_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>اسم الطالب بالكامل *</label>

                    <input
                        class="form-control"
                        type="text"
                        name="full_name"
                        required
                        value="<?= htmlspecialchars($_POST['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>البريد الإلكتروني</label>

                    <input
                        class="form-control"
                        type="email"
                        name="email"
                        value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">
                    <label>رقم الهاتف</label>

                    <input
                        class="form-control"
                        type="text"
                        name="phone"
                        value="<?= htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                    >
                </div>

                <div class="form-group">

                    <label>الفرقة الدراسية *</label>

                    <select class="form-control" name="class_name" required>

                        <option value="">-- اختار الفرقة --</option>

                        <?php foreach ($departments as $department): ?>

                            <option
                                value="<?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?>"
                                <?= (($_POST['class_name'] ?? '') === $department) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($department, ENT_QUOTES, 'UTF-8') ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <button type="submit" class="btn">
                    حفظ بيانات الطالب
                </button>

                <a href="index.php" class="btn" style="background:#89958e">
                    إلغاء
                </a>

            </form>

        </section>

    </main>

</div>

</body>
</html>