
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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    $stmt->execute([(int)$_POST['delete_id']]);

    header("Location: index.php?deleted=1");
    exit;
}

$selectedDepartment = trim($_GET['department'] ?? '');
$search = trim($_GET['search'] ?? '');

if ($selectedDepartment !== '' &&
    !in_array($selectedDepartment, $departments, true)) {
    $selectedDepartment = '';
}

$departmentCounts = [];

foreach ($departments as $department) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) FROM students WHERE class_name = ?
    ");
    $stmt->execute([$department]);
    $departmentCounts[$department] = (int)$stmt->fetchColumn();
}

$students = [];

if ($selectedDepartment !== '') {
    $sql = "
        SELECT * FROM students
        WHERE class_name = ?
    ";
    $params = [$selectedDepartment];

    if ($search !== '') {
        $sql .= " AND (full_name LIKE ? OR student_code LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $students = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة الطلاب</title>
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
                <h1 class="page-title">إدارة الطلاب</h1>
                <p class="page-subtitle">اختاري الفرقة الدراسية لعرض طلابها</p>
            </div>

            <a href="add.php" class="btn">+ إضافة طالب جديد</a>
        </header>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="content-card" style="color:green;">
                تم حذف الطالب بنجاح.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="content-card" style="color:green;">
                تم تعديل بيانات الطالب بنجاح.
            </div>
        <?php endif; ?>

        <section class="content-card">
            <h2 class="section-heading">الفرق الدراسية</h2>

            <div class="stats-grid">
                <?php foreach ($departments as $department): ?>
                    <a href="index.php?department=<?= urlencode($department) ?>"
                       class="stat-card"
                       style="text-decoration:none; color:inherit;">

                        <div class="stat-info">
                            <p><?= e($department) ?></p>
                            <h3><?= $departmentCounts[$department] ?></h3>
                            <small>طالب مسجل</small>
                        </div>

                        <div class="stat-icon">🎓</div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <?php if ($selectedDepartment !== ''): ?>

            <section class="content-card">

                <header class="topbar">
                    <div>
                        <h2 class="section-heading">
                            طلاب <?= e($selectedDepartment) ?>
                        </h2>
                        <p class="page-subtitle">
                            عدد الطلاب: <?= count($students) ?>
                        </p>
                    </div>

                    <a href="index.php" class="btn"
                       style="background:#89958e">
                        العودة للفرق
                    </a>
                </header>

                <form method="GET"
                      style="display:flex; gap:10px; margin-bottom:20px;">

                    <input type="hidden" name="department"
                           value="<?= e($selectedDepartment) ?>">

                    <input class="form-control"
                           type="text"
                           name="search"
                           placeholder="ابحث باسم الطالب أو الكود..."
                           value="<?= e($search) ?>">

                    <button class="btn" type="submit">بحث</button>

                    <a href="index.php?department=<?= urlencode($selectedDepartment) ?>"
                       class="btn">عرض الكل</a>
                </form>

                <table>
                    <thead>
                        <tr>
                            <th>كود الطالب</th>
                            <th>اسم الطالب</th>
                            <th>البريد الإلكتروني</th>
                            <th>رقم الهاتف</th>
                            <th>الفرقة الدراسية</th>
                            <th>الإجراءات</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php if ($students): ?>

                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?= e($student['student_code']) ?></td>
                                <td><?= e($student['full_name']) ?></td>
                                <td><?= e($student['email'] ?? '') ?></td>
                                <td><?= e($student['phone'] ?? '') ?></td>
                                <td><?= e($student['class_name'] ?? '') ?></td>

                                <td>
                                    <a class="btn"
                                       href="edit.php?id=<?= (int)$student['id'] ?>">
                                        تعديل
                                    </a>

                                    <form method="POST"
                                          style="display:inline"
                                          onsubmit="return confirm('هل أنت متأكد من حذف الطالب؟');">

                                        <input type="hidden" name="delete_id"
                                               value="<?= (int)$student['id'] ?>">

                                        <button class="btn" type="submit"
                                                style="background:#a94442">
                                            حذف
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="6">
                                لا يوجد طلاب في هذه الفرقة حتى الآن.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>

            </section>

        <?php endif; ?>

    </main>
</div>
</body>
</html>
