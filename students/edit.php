
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$departments = [
    'الفرقة الأولى',
    'الفرقة الثانية',
    'الفرقة الثالثة',
    'الفرقة الرابعة'
];

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    exit('رقم الطالب غير صحيح.');
}

$stmt = $pdo->prepare("SELECT * FROM students WHERE id = ?");
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    exit('الطالب غير موجود.');
}

$error = '';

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
                UPDATE students
                SET student_code = ?, full_name = ?,
                    email = ?, phone = ?, class_name = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $code,
                $name,
                $email ?: null,
                $phone ?: null,
                $class,
                $id
            ]);

            header("Location: index.php?updated=1");
            exit;

        } catch (PDOException $e) {
            $error = $e->getCode() == '23000'
                ? 'كود الطالب مستخدم لطالب آخر.'
                : 'حدث خطأ أثناء تعديل البيانات.';
        }
    }

    $student['student_code'] = $code;
    $student['full_name'] = $name;
    $student['email'] = $email;
    $student['phone'] = $phone;
    $student['class_name'] = $class;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تعديل بيانات الطالب</title>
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
        <a href="../logout.php" class="nav-link">🚪 تسجيل الخروج</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1 class="page-title">تعديل بيانات الطالب</h1>
                <p class="page-subtitle">تحديث بيانات الطالب والفرقة الدراسية</p>
            </div>
            <a href="index.php" class="btn">العودة للطلاب</a>
        </header>

        <section class="content-card">

            <?php if ($error): ?>
                <p style="color:#b42318; margin-bottom:15px;">
                    <?= e($error) ?>
                </p>
            <?php endif; ?>

            <form method="POST">

                <div class="form-group">
                    <label>كود الطالب *</label>
                    <input class="form-control" name="student_code"
                           required value="<?= e($student['student_code']) ?>">
                </div>

                <div class="form-group">
                    <label>اسم الطالب بالكامل *</label>
                    <input class="form-control" name="full_name"
                           required value="<?= e($student['full_name']) ?>">
                </div>

                <div class="form-group">
                    <label>البريد الإلكتروني</label>
                    <input class="form-control" type="email" name="email"
                           value="<?= e($student['email']) ?>">
                </div>

                <div class="form-group">
                    <label>رقم الهاتف</label>
                    <input class="form-control" name="phone"
                           value="<?= e($student['phone']) ?>">
                </div>

                <div class="form-group">
                    <label>الفرقة الدراسية *</label>
                    <select class="form-control" name="class_name" required>
                        <option value="">-- اختار الفرقة --</option>

                        <?php foreach ($departments as $department): ?>
                            <option
                                value="<?= e($department) ?>"
                                <?= ($student['class_name'] === $department) ? 'selected' : '' ?>
                            >
                                <?= e($department) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <button type="submit" class="btn">حفظ التعديلات</button>

                <a href="index.php" class="btn"
                   style="background:#89958e">إلغاء</a>

            </form>
        </section>
    </main>
</div>

</body>
</html>
