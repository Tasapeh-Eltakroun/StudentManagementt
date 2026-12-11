
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../vendor/autoload.php';

$error = '';

$departments = [
    'الفرقة الأولى',
    'الفرقة الثانية',
    'الفرقة الثالثة',
    'الفرقة الرابعة'
];

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function validGrade($score, $maxScore, $studentId, $subjectId, $term, $year) {
    return $studentId > 0 &&
        $subjectId > 0 &&
        $score !== false &&
        $maxScore !== false &&
        $score !== null &&
        $maxScore !== null &&
        $maxScore > 0 &&
        $score >= 0 &&
        $score <= $maxScore &&
        $term !== '' &&
        $year !== '';
}

$selectedDepartment = trim($_GET['department'] ?? '');
$selectedSubjectId = (int)($_GET['subject_id'] ?? 0);

if (!in_array($selectedDepartment, $departments, true)) {
    $selectedDepartment = '';
}

if ($selectedSubjectId < 0) {
    $selectedSubjectId = 0;
}


// التأكد أن المادة تتبع الفرقة المختارة
if ($selectedDepartment !== '' && $selectedSubjectId > 0) {
    $check = $pdo->prepare("
        SELECT COUNT(*)
        FROM subjects
        WHERE id = ? AND department = ?
    ");
    $check->execute([$selectedSubjectId, $selectedDepartment]);

    if (!$check->fetchColumn()) {
        $selectedSubjectId = 0;
    }
}

// إضافة درجة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_grade'])) {

    $department = trim($_POST['department'] ?? '');
    $studentId = (int)($_POST['student_id'] ?? 0);
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $score = filter_var($_POST['score'] ?? null, FILTER_VALIDATE_FLOAT);
    $maxScore = filter_var($_POST['max_score'] ?? null, FILTER_VALIDATE_FLOAT);
    $term = trim($_POST['term'] ?? '');
    $year = trim($_POST['academic_year'] ?? '');

    if (
        !in_array($department, $departments, true) ||
        !validGrade($score, $maxScore, $studentId, $subjectId, $term, $year)
    ) {
        $error = 'راجع البيانات المدخلة.';
    } else {

        $checkStudent = $pdo->prepare("
            SELECT COUNT(*)
            FROM students
            WHERE id = ? AND class_name = ?
        ");
        $checkStudent->execute([$studentId, $department]);

        $checkSubject = $pdo->prepare("
            SELECT COUNT(*)
            FROM subjects
            WHERE id = ? AND department = ?
        ");
        $checkSubject->execute([$subjectId, $department]);

        if (!$checkStudent->fetchColumn() || !$checkSubject->fetchColumn()) {
            $error = 'الطالب أو المادة لا يتبعان الفرقة المختارة.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO grades
                    (student_id, subject_id, score, max_score, term, academic_year)
                    VALUES (?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $studentId,
                    $subjectId,
                    $score,
                    $maxScore,
                    $term,
                    $year
                ]);

                header(
                    "Location: index.php?department=" . urlencode($department) .
                    "&subject_id=" . $subjectId . "&added=1"
                );
                exit;

            } catch (PDOException $ex) {
                $error = 'تعذر تسجيل الدرجة. ربما توجد درجة مسجلة لهذا الطالب في نفس المادة والفصل والسنة.';
            }
        }
    }

    $selectedDepartment = $department;
    $selectedSubjectId = $subjectId;
}

// تعديل درجة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_grade'])) {

    $id = (int)($_POST['grade_id'] ?? 0);
    $department = trim($_POST['department'] ?? '');
    $studentId = (int)($_POST['student_id'] ?? 0);
    $subjectId = (int)($_POST['subject_id'] ?? 0);
    $score = filter_var($_POST['score'] ?? null, FILTER_VALIDATE_FLOAT);
    $maxScore = filter_var($_POST['max_score'] ?? null, FILTER_VALIDATE_FLOAT);
    $term = trim($_POST['term'] ?? '');
    $year = trim($_POST['academic_year'] ?? '');

    if (
        $id <= 0 ||
        !in_array($department, $departments, true) ||
        !validGrade($score, $maxScore, $studentId, $subjectId, $term, $year)
    ) {
        $error = 'راجع البيانات المدخلة.';
    } else {

        $checkStudent = $pdo->prepare("
            SELECT COUNT(*)
            FROM students
            WHERE id = ? AND class_name = ?
        ");
        $checkStudent->execute([$studentId, $department]);

        $checkSubject = $pdo->prepare("
            SELECT COUNT(*)
            FROM subjects
            WHERE id = ? AND department = ?
        ");
        $checkSubject->execute([$subjectId, $department]);

        if (!$checkStudent->fetchColumn() || !$checkSubject->fetchColumn()) {
            $error = 'الطالب أو المادة لا يتبعان الفرقة المختارة.';
        } else {
            try {
                $stmt = $pdo->prepare("
                    UPDATE grades
                    SET student_id = ?,
                        subject_id = ?,
                        score = ?,
                        max_score = ?,
                        term = ?,
                        academic_year = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $studentId,
                    $subjectId,
                    $score,
                    $maxScore,
                    $term,
                    $year,
                    $id
                ]);

                header(
                    "Location: index.php?department=" . urlencode($department) .
                    "&subject_id=" . $subjectId . "&updated=1"
                );
                exit;

            } catch (PDOException $ex) {
                $error = 'تعذر تعديل الدرجة. تأكد من عدم وجود درجة مكررة.';
            }
        }
    }

    $selectedDepartment = $department;
    $selectedSubjectId = $subjectId;
}

// حذف درجة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    $id = (int)$_POST['delete_id'];
    $department = trim($_POST['department'] ?? '');
    $subjectId = (int)($_POST['subject_id'] ?? 0);

    $stmt = $pdo->prepare("DELETE FROM grades WHERE id = ?");
    $stmt->execute([$id]);

    $url = 'index.php?deleted=1';

    if (in_array($department, $departments, true)) {
        $url .= '&department=' . urlencode($department);
    }

    if ($subjectId > 0) {
        $url .= '&subject_id=' . $subjectId;
    }

    header("Location: " . $url);
    exit;
}

// جلب الطلاب والمواد حسب الفرقة
$students = [];
$subjects = [];

if ($selectedDepartment !== '') {

    $stmt = $pdo->prepare("
        SELECT id, student_code, full_name
        FROM students
        WHERE class_name = ?
        ORDER BY full_name
    ");
    $stmt->execute([$selectedDepartment]);
    $students = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT id, subject_name, subject_code
        FROM subjects
        WHERE department = ?
        ORDER BY subject_name
    ");
    $stmt->execute([$selectedDepartment]);
    $subjects = $stmt->fetchAll();
}

// جلب اسم المادة المختارة
$selectedSubject = null;

if ($selectedSubjectId > 0) {
    foreach ($subjects as $subject) {
        if ((int)$subject['id'] === $selectedSubjectId) {
            $selectedSubject = $subject;
            break;
        }
    }
}

// جلب الدرجة المطلوب تعديلها
$editGrade = null;

if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $pdo->prepare("
        SELECT
            grades.*,
            students.class_name,
            subjects.department AS subject_department
        FROM grades
        INNER JOIN students ON grades.student_id = students.id
        INNER JOIN subjects ON grades.subject_id = subjects.id
        WHERE grades.id = ?
    ");
    $stmt->execute([$editId]);
    $editGrade = $stmt->fetch();

    if ($editGrade) {

        $editDepartment = $editGrade['class_name'];

        if (
            in_array($editDepartment, $departments, true) &&
            $editGrade['subject_department'] === $editDepartment
        ) {
            $selectedDepartment = $editDepartment;
            $selectedSubjectId = (int)$editGrade['subject_id'];

            $stmt = $pdo->prepare("
                SELECT id, student_code, full_name
                FROM students
                WHERE class_name = ?
                ORDER BY full_name
            ");
            $stmt->execute([$selectedDepartment]);
            $students = $stmt->fetchAll();

            $stmt = $pdo->prepare("
                SELECT id, subject_name, subject_code
                FROM subjects
                WHERE department = ?
                ORDER BY subject_name
            ");
            $stmt->execute([$selectedDepartment]);
            $subjects = $stmt->fetchAll();

            foreach ($subjects as $subject) {
                if ((int)$subject['id'] === $selectedSubjectId) {
                    $selectedSubject = $subject;
                    break;
                }
            }

        } else {
            $error = 'لا يمكن تعديل هذه الدرجة قبل تحديد الفرقة الصحيحة للطالب والمادة.';
            $editGrade = null;
        }
    }
}

// تصدير درجات المادة المختارة

// تصدير درجات المادة المختارة إلى Excel حقيقي
if (isset($_GET['export']) && $_GET['export'] === 'excel') {

    $sql = "
        SELECT
            students.student_code,
            students.full_name,
            students.class_name,
            subjects.subject_name,
            subjects.subject_code,
            grades.score,
            grades.max_score,
            grades.term,
            grades.academic_year
        FROM grades
        INNER JOIN students ON grades.student_id = students.id
        INNER JOIN subjects ON grades.subject_id = subjects.id
    ";

    $conditions = [];
    $params = [];

    if ($selectedDepartment !== '') {
        $conditions[] = "students.class_name = ?";
        $conditions[] = "subjects.department = ?";
        $params[] = $selectedDepartment;
        $params[] = $selectedDepartment;
    }

    if ($selectedSubjectId > 0) {
        $conditions[] = "grades.subject_id = ?";
        $params[] = $selectedSubjectId;
    }

    if ($conditions) {
        $sql .= " WHERE " . implode(" AND ", $conditions);
    }

    $sql .= " ORDER BY students.full_name";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $exportGrades = $stmt->fetchAll();

    // إنشاء ملف Excel
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $sheet->setTitle('درجات الطلاب');
    $sheet->setRightToLeft(true);

    // عناوين الأعمدة
    $headers = [
        'كود الطالب',
        'اسم الطالب',
        'الفرقة الدراسية',
        'المادة',
        'كود المادة',
        'درجة الطالب',
        'الدرجة النهائية',
        'النسبة المئوية',
        'الفصل الدراسي',
        'السنة الدراسية'
    ];

    $sheet->fromArray($headers, null, 'A1');

    // إضافة البيانات
    $row = 2;

    foreach ($exportGrades as $grade) {

        $percentage = $grade['max_score'] > 0
            ? ($grade['score'] / $grade['max_score'])
            : 0;

        $sheet->fromArray([
            $grade['student_code'],
            $grade['full_name'],
            $grade['class_name'],
            $grade['subject_name'],
            $grade['subject_code'],
            (float)$grade['score'],
            (float)$grade['max_score'],
            $percentage,
            $grade['term'],
            $grade['academic_year']
        ], null, 'A' . $row);

        $sheet->getStyle('H' . $row)
            ->getNumberFormat()
            ->setFormatCode('0.00%');

        $row++;
    }

    // تنسيق العناوين
    $sheet->getStyle('A1:J1')->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
            'size' => 12
        ],
        'fill' => [
            'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
            'startColor' => ['rgb' => '28734B']
        ],
        'alignment' => [
            'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
            'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
        ]
    ]);

    // تنسيق البيانات
    if ($row > 2) {
        $sheet->getStyle('A2:J' . ($row - 1))
            ->getAlignment()
            ->setHorizontal(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER
            );

        $sheet->getStyle('A2:J' . ($row - 1))
            ->getAlignment()
            ->setVertical(
                \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER
            );
    }

    // ضبط عرض الأعمدة تلقائياً
    foreach (range('A', 'J') as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }

    // ارتفاع صف العناوين
    $sheet->getRowDimension(1)->setRowHeight(25);

    // تثبيت صف العناوين
    $sheet->freezePane('A2');

    // إضافة الفلتر
    $sheet->setAutoFilter('A1:J' . max(1, $row - 1));

    // اسم الملف
    $fileName = 'EduManage_Grades';

    if ($selectedSubjectId > 0) {
        $fileName .= '_Subject_' . $selectedSubjectId;
    }

    $fileName .= '.xlsx';

    // تنزيل ملف Excel
    if (ob_get_length()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Cache-Control: max-age=0');

    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');

    $spreadsheet->disconnectWorksheets();
    exit;
}


// جلب الدرجات: لا تظهر درجات أي مادة إلا بعد الضغط على كارتها
$grades = [];

if ($selectedDepartment !== '' && $selectedSubjectId > 0) {

    $stmt = $pdo->prepare("
        SELECT
            grades.*,
            students.full_name,
            students.student_code,
            students.class_name,
            subjects.subject_name,
            subjects.subject_code
        FROM grades
        INNER JOIN students ON grades.student_id = students.id
        INNER JOIN subjects ON grades.subject_id = subjects.id
        WHERE students.class_name = ?
          AND subjects.department = ?
          AND grades.subject_id = ?
        ORDER BY students.full_name
    ");

    $stmt->execute([
        $selectedDepartment,
        $selectedDepartment,
        $selectedSubjectId
    ]);

    $grades = $stmt->fetchAll();
}

// رابط الرجوع إلى المواد
$backToSubjects = 'index.php?department=' . urlencode($selectedDepartment);

?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>إدارة الدرجات - EduManage</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .filter-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-form .form-group {
            flex: 1;
            min-width: 220px;
        }

        .subject-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .subject-card {
            display: block;
            padding: 22px;
            background: #f8fbf8;
            border: 2px solid #e1ebe3;
            border-radius: 12px;
            text-decoration: none;
            color: #293c32;
            transition: 0.2s;
        }

        .subject-card:hover {
            border-color: #28734b;
            transform: translateY(-3px);
        }

        .subject-card.selected {
            border-color: #28734b;
            background: #eaf4ed;
        }

        .subject-card h3 {
            margin: 0 0 10px;
            color: #28734b;
        }

        .subject-card p {
            margin: 0;
            color: #66756b;
        }

        .subject-icon {
            font-size: 27px;
            margin-bottom: 10px;
        }

        .subject-name {
            color: #28734b;
            font-weight: bold;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .edit-btn {
            background: #28734b;
            text-decoration: none;
            color: white;
            padding: 9px 15px;
            border-radius: 7px;
            display: inline-block;
        }

        .delete-btn {
            background: #a94442;
            color: white;
            border: none;
            padding: 9px 15px;
            border-radius: 7px;
            cursor: pointer;
        }

        .cancel-btn {
            display: inline-block;
            margin-right: 10px;
            color: #555;
            text-decoration: none;
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 15px;
            padding: 9px 15px;
            background: #89958e;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }

        .selected-subject-title {
            color: #28734b;
            margin-bottom: 5px;
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">
        <div class="logo">Edu<span>Manage</span></div>

        <p class="menu-title">القائمة الرئيسية</p>

        <a href="../dashboard.php" class="nav-link"> الرئيسية</a>
        <a href="../students/index.php" class="nav-link"> الطلاب</a>
        <a href="../subjects/index.php" class="nav-link"> المواد الدراسية</a>
        <a href="index.php" class="nav-link active"> الدرجات</a>
        <a href="../reports/index.php" class="nav-link"> التقارير</a>

        <p class="menu-title">الحساب</p>
        <a href="../logout.php" class="nav-link"> تسجيل الخروج</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1 class="page-title">إدارة الدرجات</h1>
                <p class="page-subtitle">اختار المادة لعرض درجات طلابها فقط</p>
            </div>
        </header>

        <?php if (isset($_GET['added'])): ?>
            <div class="content-card" style="color:green;">
                تم تسجيل الدرجة بنجاح.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['updated'])): ?>
            <div class="content-card" style="color:green;">
                تم تعديل الدرجة بنجاح.
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['deleted'])): ?>
            <div class="content-card" style="color:green;">
                تم حذف الدرجة بنجاح.
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="content-card" style="color:#b42318;">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <!-- اختيار الفرقة -->
        <section class="content-card">

            <h2 class="section-heading">اختيار الفرقة الدراسية</h2>

            <form method="GET" class="filter-form">

                <div class="form-group">
                    <label>الفرقة الدراسية</label>

                    <select name="department" class="form-control" required>
                        <option value="">-- اختاري الفرقة --</option>

                        <?php foreach ($departments as $department): ?>
                            <option value="<?= e($department) ?>"
                                <?= $selectedDepartment === $department ? 'selected' : '' ?>>
                                <?= e($department) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn">عرض المواد</button>

                <a href="index.php" class="btn" style="background:#89958e;">
                    عرض كل الدرجات
                </a>

            </form>

        </section>

        <?php if ($selectedDepartment !== ''): ?>

            <!-- كروت المواد -->
            <section class="content-card">

                <h2 class="section-heading">
                    مواد <?= e($selectedDepartment) ?>
                </h2>

                <?php if (count($subjects) > 0): ?>

                    <p>اضغط على المادة التي تريدين عرض درجات طلابها:</p>

                    <div class="subject-grid">

                        <?php foreach ($subjects as $subject): ?>

                            <a
                                class="subject-card <?= $selectedSubjectId == $subject['id'] ? 'selected' : '' ?>"
                                href="index.php?department=<?= urlencode($selectedDepartment) ?>&subject_id=<?= (int)$subject['id'] ?>"
                            >

                                <div class="subject-icon">📚</div>

                                <h3><?= e($subject['subject_name']) ?></h3>

                                <p>كود المادة: <?= e($subject['subject_code']) ?></p>

                                <?php if ($selectedSubjectId == $subject['id']): ?>
                                    <p style="margin-top:10px;color:#28734b;font-weight:bold;">
                                        المادة المختارة
                                    </p>
                                <?php else: ?>
                                    <p style="margin-top:10px;">اضغط لعرض الدرجات ←</p>
                                <?php endif; ?>

                            </a>

                        <?php endforeach; ?>

                    </div>

                <?php else: ?>

                    <p>لا توجد مواد مضافة لهذه الفرقة حتى الآن.</p>

                <?php endif; ?>

            </section>

        <?php endif; ?>

        <?php if ($selectedSubjectId > 0 && $selectedSubject): ?>

            <!-- المادة المختارة -->
            <section class="content-card">

                <a href="<?= e($backToSubjects) ?>" class="back-btn">
                    ← الرجوع إلى المواد
                </a>

                <h2 class="selected-subject-title">
                    درجات مادة: <?= e($selectedSubject['subject_name']) ?>
                </h2>

                <p>
                    الفرقة: <?= e($selectedDepartment) ?>
                    |
                    كود المادة: <?= e($selectedSubject['subject_code']) ?>
                </p>

            </section>

            <!-- تسجيل درجة جديدة -->
            <?php if (!$editGrade): ?>

                <section class="content-card">

                    <h2 class="section-heading">تسجيل درجة جديدة</h2>

                    <?php if (count($students) > 0): ?>

                        <form method="POST">

                            <input type="hidden" name="department"
                                   value="<?= e($selectedDepartment) ?>">

                            <input type="hidden" name="subject_id"
                                   value="<?= (int)$selectedSubjectId ?>">

                            <div class="form-group">
                                <label>اختيار الطالب</label>

                                <select name="student_id" class="form-control" required>
                                    <option value="">اختار الطالب</option>

                                    <?php foreach ($students as $student): ?>
                                        <option value="<?= (int)$student['id'] ?>">
                                            <?= e($student['full_name']) ?>
                                            - <?= e($student['student_code']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>المادة</label>
                                <input type="text" class="form-control"
                                       value="<?= e($selectedSubject['subject_name']) ?>"
                                       readonly>
                            </div>

                            <div class="form-group">
                                <label>درجة الطالب</label>
                                <input type="number" name="score"
                                       class="form-control"
                                       min="0" step="0.01" required>
                            </div>

                            <div class="form-group">
                                <label>الدرجة النهائية</label>
                                <input type="number" name="max_score"
                                       class="form-control"
                                       min="0.01" step="0.01"
                                       value="100" required>
                            </div>

                            <div class="form-group">
                                <label>الفصل الدراسي</label>
                                <select name="term" class="form-control" required>
                                    <option value="الفصل الأول">الفصل الأول</option>
                                    <option value="الفصل الثاني">الفصل الثاني</option>
                                    <option value="الفصل الصيفي">الفصل الصيفي</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>السنة الدراسية</label>
                                <input type="text" name="academic_year"
                                       class="form-control"
                                       value="2026-2027" required>
                            </div>

                            <button type="submit" name="add_grade" class="btn">
                                + تسجيل الدرجة
                            </button>

                        </form>

                    <?php else: ?>

                        <p>لا يوجد طلاب مضافون لهذه الفرقة حتى الآن.</p>

                    <?php endif; ?>

                </section>

            <?php endif; ?>

        <?php endif; ?>

        <?php if ($editGrade): ?>

            <!-- تعديل درجة -->
            <section class="content-card">

                <h2 class="section-heading">تعديل الدرجة</h2>

                <p>المادة: <?= e($selectedSubject['subject_name'] ?? '') ?></p>

                <form method="POST">

                    <input type="hidden" name="grade_id"
                           value="<?= (int)$editGrade['id'] ?>">

                    <input type="hidden" name="department"
                           value="<?= e($selectedDepartment) ?>">

                    <input type="hidden" name="subject_id"
                           value="<?= (int)$selectedSubjectId ?>">

                    <div class="form-group">
                        <label>اختيار الطالب</label>

                        <select name="student_id" class="form-control" required>
                            <?php foreach ($students as $student): ?>
                                <option value="<?= (int)$student['id'] ?>"
                                    <?= $editGrade['student_id'] == $student['id'] ? 'selected' : '' ?>>
                                    <?= e($student['full_name']) ?>
                                    - <?= e($student['student_code']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>المادة</label>
                        <input type="text" class="form-control"
                               value="<?= e($selectedSubject['subject_name'] ?? '') ?>"
                               readonly>
                    </div>

                    <div class="form-group">
                        <label>درجة الطالب</label>
                        <input type="number" name="score"
                               class="form-control"
                               min="0" step="0.01"
                               value="<?= e($editGrade['score']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>الدرجة النهائية</label>
                        <input type="number" name="max_score"
                               class="form-control"
                               min="0.01" step="0.01"
                               value="<?= e($editGrade['max_score']) ?>" required>
                    </div>

                    <div class="form-group">
                        <label>الفصل الدراسي</label>

                        <select name="term" class="form-control" required>
                            <?php foreach (['الفصل الأول', 'الفصل الثاني', 'الفصل الصيفي'] as $term): ?>
                                <option value="<?= e($term) ?>"
                                    <?= $editGrade['term'] === $term ? 'selected' : '' ?>>
                                    <?= e($term) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>السنة الدراسية</label>
                        <input type="text" name="academic_year"
                               class="form-control"
                               value="<?= e($editGrade['academic_year']) ?>" required>
                    </div>

                    <button type="submit" name="update_grade" class="btn">
                        حفظ التعديلات
                    </button>

                    <a href="index.php?department=<?= urlencode($selectedDepartment) ?>&subject_id=<?= $selectedSubjectId ?>"
                       class="cancel-btn">إلغاء</a>

                </form>

            </section>

        <?php endif; ?>

        <!-- جدول درجات المادة المختارة فقط -->
        <?php if ($selectedSubjectId > 0 && $selectedSubject): ?>

            <section class="content-card">

                <h2 class="section-heading">
                    درجات طلاب مادة <?= e($selectedSubject['subject_name']) ?>
                    (<?= count($grades) ?>)
                </h2>

                <?php
                $exportUrl = 'index.php?' . http_build_query([
                    'department' => $selectedDepartment,
                    'subject_id' => $selectedSubjectId,
                    'export' => 'excel'
                ]);
                ?>

                <div style="margin-bottom:20px;">
                    <a href="<?= e($exportUrl) ?>" class="btn">
                        📥 تصدير درجات هذه المادة إلى Excel
                    </a>
                </div>

                <div style="overflow-x:auto;">

                    <table>
                        <thead>
                            <tr>
                                <th>اسم الطالب</th>
                                <th>كود الطالب</th>
                                <th>الفرقة</th>
                                <th>الدرجة</th>
                                <th>النسبة</th>
                                <th>الفصل</th>
                                <th>السنة</th>
                                <th>الإجراء</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if ($grades): ?>

                            <?php foreach ($grades as $grade): ?>

                                <tr>
                                    <td><?= e($grade['full_name']) ?></td>
                                    <td><?= e($grade['student_code']) ?></td>
                                    <td><?= e($grade['class_name']) ?></td>

                                    <td>
                                        <?= e($grade['score']) ?>
                                        /
                                        <?= e($grade['max_score']) ?>
                                    </td>

                                    <td>
                                        <?= number_format(
                                            ($grade['score'] / $grade['max_score']) * 100,
                                            1
                                        ) ?>%
                                    </td>

                                    <td><?= e($grade['term']) ?></td>
                                    <td><?= e($grade['academic_year']) ?></td>

                                    <td>
                                        <div class="action-buttons">

                                            <a class="edit-btn"
                                               href="index.php?edit=<?= (int)$grade['id'] ?>">
                                                تعديل
                                            </a>

                                            <form method="POST"
                                                  onsubmit="return confirm('هل تريد حذف هذه الدرجة؟');">

                                                <input type="hidden" name="delete_id"
                                                       value="<?= (int)$grade['id'] ?>">

                                                <input type="hidden" name="department"
                                                       value="<?= e($selectedDepartment) ?>">

                                                <input type="hidden" name="subject_id"
                                                       value="<?= $selectedSubjectId ?>">

                                                <button type="submit" class="delete-btn">
                                                    حذف
                                                </button>

                                            </form>

                                        </div>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="8">
                                    لا توجد درجات مسجلة لهذه المادة حتى الآن.
                                </td>
                            </tr>

                        <?php endif; ?>

                        </tbody>
                    </table>

                </div>

            </section>

        <?php endif; ?>

    </main>

</div>

</body>
</html>
