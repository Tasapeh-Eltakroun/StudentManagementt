
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

$error = '';
$success = '';

$departments = [
    'الفرقة الأولى',
    'الفرقة الثانية',
    'الفرقة الثالثة',
    'الفرقة الرابعة'
];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // إضافة مادة
    if (isset($_POST['add_subject'])) {
        $name = trim($_POST['subject_name'] ?? '');
        $code = trim($_POST['subject_code'] ?? '');
        $department = trim($_POST['department'] ?? '');

        if ($name === '') {
            $error = 'اسم المادة مطلوب.';
        } elseif (!in_array($department, $departments, true)) {
            $error = 'اختاري الفرقة الدراسية.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO subjects
                    (subject_name, subject_code, department)
                    VALUES (?, ?, ?)
                ");

                $stmt->execute([$name, $code ?: null, $department]);

                header("Location: index.php?added=1");
                exit;

            } catch (PDOException $e) {
                $error = 'كود المادة مستخدم من قبل أو حدث خطأ.';
            }
        }
    }

    // تعديل مادة
    if (isset($_POST['edit_subject'])) {
        $id = (int)($_POST['subject_id'] ?? 0);
        $name = trim($_POST['subject_name'] ?? '');
        $code = trim($_POST['subject_code'] ?? '');
        $department = trim($_POST['department'] ?? '');

        if ($id <= 0 || $name === '') {
            $error = 'بيانات المادة غير صحيحة.';
        } elseif (!in_array($department, $departments, true)) {
            $error = 'اختاري الفرقة الدراسية.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE subjects
                    SET subject_name = ?,
                        subject_code = ?,
                        department = ?
                    WHERE id = ?
                ");

                $stmt->execute([$name, $code ?: null, $department, $id]);

                header("Location: index.php?updated=1");
                exit;

            } catch (PDOException $e) {
                $error = 'كود المادة مستخدم من قبل أو حدث خطأ.';
            }
        }
    }

    // حذف مادة دون حذف الدرجات
    if (isset($_POST['delete_id'])) {
        $id = (int)$_POST['delete_id'];

        $check = $pdo->prepare("
            SELECT COUNT(*) FROM grades WHERE subject_id = ?
        ");
        $check->execute([$id]);

        if ($check->fetchColumn() > 0) {
            $error = 'لا يمكن حذف المادة لأنها مرتبطة بدرجات مسجلة.';
        } else {
            $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
            $stmt->execute([$id]);

            header("Location: index.php?deleted=1");
            exit;
        }
    }
}

if (isset($_GET['added'])) {
    $success = 'تمت إضافة المادة بنجاح.';
} elseif (isset($_GET['updated'])) {
    $success = 'تم تعديل المادة بنجاح.';
} elseif (isset($_GET['deleted'])) {
    $success = 'تم حذف المادة بنجاح.';
}

$editSubject = null;

if (isset($_GET['edit'])) {
    $stmt = $pdo->prepare("SELECT * FROM subjects WHERE id = ?");
    $stmt->execute([(int)$_GET['edit']]);
    $editSubject = $stmt->fetch();

    if (!$editSubject) {
        $error = 'المادة غير موجودة.';
    }
}

$subjects = $pdo->query("
    SELECT * FROM subjects ORDER BY id DESC
")->fetchAll();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المواد الدراسية</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>

<div class="layout">

    <aside class="sidebar">
        <div class="logo">Edu<span>Manage</span></div>
        <p class="menu-title">القائمة الرئيسية</p>

        <a href="../dashboard.php" class="nav-link"> الرئيسية</a>
        <a href="../students/index.php" class="nav-link"> الطلاب</a>
        <a href="index.php" class="nav-link active"> المواد الدراسية</a>
        <a href="../grades/index.php" class="nav-link"> الدرجات</a>
        <a href="../reports/index.php" class="nav-link"> التقارير</a>

        <p class="menu-title">الحساب</p>
        <a href="../logout.php" class="nav-link"> تسجيل الخروج</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1 class="page-title">إدارة المواد الدراسية</h1>
                <p class="page-subtitle">إضافة المواد وتحديد الفرقة الدراسية الخاصة بها</p>
            </div>
        </header>

        <?php if ($success): ?>
            <div class="content-card" style="color:green;">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="content-card" style="color:#b42318;">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <section class="content-card">

            <h2 class="section-heading">
                <?= $editSubject ? 'تعديل المادة' : 'إضافة مادة جديدة' ?>
            </h2>

            <form method="POST">

                <?php if ($editSubject): ?>
                    <input type="hidden" name="subject_id"
                           value="<?= (int)$editSubject['id'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label>اسم المادة *</label>
                    <input type="text" name="subject_name"
                           class="form-control" required
                           value="<?= e($editSubject['subject_name'] ?? '') ?>"
                           placeholder="اكتب اسم المادة">
                </div>

                <div class="form-group">
                    <label>كود المادة</label>
                    <input type="text" name="subject_code"
                           class="form-control"
                           value="<?= e($editSubject['subject_code'] ?? '') ?>"
                           placeholder="مثال: MATH101">
                </div>

                <div class="form-group">
                    <label>الفرقة الدراسية *</label>
                    <select name="department" class="form-control" required>
                        <option value="">-- اختار الفرقة --</option>

                        <?php foreach ($departments as $department): ?>
                            <option value="<?= e($department) ?>"
                                <?= (($editSubject['department'] ?? '') === $department) ? 'selected' : '' ?>>
                                <?= e($department) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <?php if ($editSubject): ?>
                    <button type="submit" name="edit_subject" class="btn">
                        حفظ التعديلات
                    </button>

                    <a href="index.php" class="btn"
                       style="background:#89958e">إلغاء</a>
                <?php else: ?>
                    <button type="submit" name="add_subject" class="btn">
                        + إضافة المادة
                    </button>
                <?php endif; ?>

            </form>

        </section>

        <section class="content-card">

            <h2 class="section-heading">
                قائمة المواد (<?= count($subjects) ?>)
            </h2>

            <table>
                <thead>
                    <tr>
                        <th>رقم</th>
                        <th>اسم المادة</th>
                        <th>كود المادة</th>
                        <th>الفرقة</th>
                        <th>الإجراء</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($subjects): ?>

                    <?php foreach ($subjects as $subject): ?>
                        <tr>
                            <td><?= (int)$subject['id'] ?></td>
                            <td><?= e($subject['subject_name']) ?></td>
                            <td><?= e($subject['subject_code'] ?? '') ?></td>
                            <td><?= e($subject['department'] ?? 'غير محددة') ?></td>

                            <td>
                                <a class="btn"
                                   href="index.php?edit=<?= (int)$subject['id'] ?>">
                                    تعديل
                                </a>

                                <form method="POST"
                                      style="display:inline"
                                      onsubmit="return confirm('هل أنت متأكد من حذف المادة؟');">

                                    <input type="hidden" name="delete_id"
                                           value="<?= (int)$subject['id'] ?>">

                                    <button type="submit" class="btn"
                                            style="background:#a94442">
                                        حذف
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="5">لا توجد مواد مسجلة حتى الآن.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>

        </section>

    </main>
</div>

</body>
</html>
