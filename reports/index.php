
<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$departments = [
    'الفرقة الأولى',
    'الفرقة الثانية',
    'الفرقة الثالثة',
    'الفرقة الرابعة'
];

$selectedDepartment = trim($_GET['department'] ?? '');
$selectedSubjectId = (int)($_GET['subject_id'] ?? 0);

if (!in_array($selectedDepartment, $departments, true)) {
    $selectedDepartment = '';
}

$subjects = [];

if ($selectedDepartment !== '') {
    $stmt = $pdo->prepare("
        SELECT id, subject_name, subject_code
        FROM subjects
        WHERE department = ?
        ORDER BY subject_name
    ");
    $stmt->execute([$selectedDepartment]);
    $subjects = $stmt->fetchAll();
}

if ($selectedSubjectId > 0) {
    $validSubject = false;

    foreach ($subjects as $subject) {
        if ((int)$subject['id'] === $selectedSubjectId) {
            $validSubject = true;
            break;
        }
    }

    if (!$validSubject) {
        $selectedSubjectId = 0;
    }
}

// شروط الفلترة
$conditions = [];
$params = [];

if ($selectedDepartment !== '') {
    $conditions[] = "s.class_name = ?";
    $params[] = $selectedDepartment;
}

if ($selectedSubjectId > 0) {
    $conditions[] = "g.subject_id = ?";
    $params[] = $selectedSubjectId;
}

// ملخص الطلاب
$studentsSql = "
    SELECT
        s.id,
        s.student_code,
        s.full_name,
        s.class_name,
        COUNT(g.id) AS subjects_count,
        COALESCE(SUM(g.score), 0) AS total_score,
        COALESCE(SUM(g.max_score), 0) AS total_max,
        CASE
            WHEN SUM(g.max_score) > 0
            THEN ROUND(SUM(g.score) / SUM(g.max_score) * 100, 2)
            ELSE 0
        END AS average_percentage
    FROM students s
    LEFT JOIN grades g ON s.id = g.student_id
";

$studentParams = [];

if ($selectedSubjectId > 0) {
    $studentsSql .= " AND g.subject_id = ?";
    $studentParams[] = $selectedSubjectId;
}

if ($selectedDepartment !== '') {
    $studentsSql .= " WHERE s.class_name = ?";
    $studentParams[] = $selectedDepartment;
}

$studentsSql .= "
    GROUP BY s.id, s.student_code, s.full_name, s.class_name
    ORDER BY s.full_name
";

$stmt = $pdo->prepare($studentsSql);
$stmt->execute($studentParams);
$students = $stmt->fetchAll();

// تفاصيل الدرجات
$detailsSql = "
    SELECT
        s.full_name,
        s.student_code,
        s.class_name,
        sub.subject_name,
        g.score,
        g.max_score,
        g.term,
        g.academic_year,
        ROUND(g.score / NULLIF(g.max_score, 0) * 100, 2) AS percentage
    FROM grades g
    JOIN students s ON g.student_id = s.id
    JOIN subjects sub ON g.subject_id = sub.id
";

if ($conditions) {
    $detailsSql .= " WHERE " . implode(" AND ", $conditions);
}

$detailsSql .= " ORDER BY s.full_name, sub.subject_name";

$stmt = $pdo->prepare($detailsSql);
$stmt->execute($params);
$details = $stmt->fetchAll();

$totalStudents = count($students);
$totalGrades = count($details);

$totalScore = array_sum(array_column($details, 'score'));
$totalMax = array_sum(array_column($details, 'max_score'));

$overallAverage = $totalMax > 0
    ? round(($totalScore / $totalMax) * 100, 2)
    : 0;

// إحصائيات كل فرقة
$departmentStats = [];

foreach ($departments as $department) {
    $stmt = $pdo->prepare("
        SELECT
            COUNT(DISTINCT s.id) AS students_count,
            COUNT(g.id) AS grades_count,
            COALESCE(SUM(g.score), 0) AS total_score,
            COALESCE(SUM(g.max_score), 0) AS total_max
        FROM students s
        LEFT JOIN grades g ON s.id = g.student_id
        WHERE s.class_name = ?
    ");
    $stmt->execute([$department]);
    $stats = $stmt->fetch();

    $stats['average'] = $stats['total_max'] > 0
        ? round(($stats['total_score'] / $stats['total_max']) * 100, 2)
        : 0;

    $departmentStats[$department] = $stats;
}

// روابط التصدير مع الاحتفاظ بالفلاتر
$summaryExportUrl = 'index.php?' . http_build_query([
    'department' => $selectedDepartment,
    'subject_id' => $selectedSubjectId,
    'export' => 'summary'
]);

$detailsExportUrl = 'index.php?' . http_build_query([
    'department' => $selectedDepartment,
    'subject_id' => $selectedSubjectId,
    'export' => 'details'
]);

// تصدير Excel
if (isset($_GET['export'])) {

    $exportType = $_GET['export'];

    if (!in_array($exportType, ['summary', 'details'], true)) {
        exit('نوع التصدير غير صحيح.');
    }

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setRightToLeft(true);

    if ($exportType === 'summary') {

        $sheet->fromArray([
            ['كود الطالب', 'اسم الطالب', 'الفرقة', 'عدد الدرجات', 'إجمالي الدرجات', 'النسبة الإجمالية']
        ], null, 'A1');

        $row = 2;

        foreach ($students as $student) {
            $sheet->fromArray([
                $student['student_code'],
                $student['full_name'],
                $student['class_name'],
                (int)$student['subjects_count'],
                $student['total_score'] . ' / ' . $student['total_max'],
                (float)$student['average_percentage'] / 100
            ], null, 'A' . $row);

            $row++;
        }

        if ($row > 2) {
            $sheet->getStyle('F2:F' . ($row - 1))
                ->getNumberFormat()->setFormatCode('0.00%');
        }

        $fileName = 'EduManage_Student_Summary.xlsx';
        $lastColumn = 'F';

    } else {

        $sheet->fromArray([
            ['اسم الطالب', 'كود الطالب', 'الفرقة', 'المادة', 'الدرجة', 'النسبة', 'الفصل الدراسي', 'السنة الدراسية']
        ], null, 'A1');

        $row = 2;

        foreach ($details as $grade) {
            $sheet->fromArray([
                $grade['full_name'],
                $grade['student_code'],
                $grade['class_name'],
                $grade['subject_name'],
                $grade['score'] . ' / ' . $grade['max_score'],
                (float)$grade['percentage'] / 100,
                $grade['term'],
                $grade['academic_year']
            ], null, 'A' . $row);

            $row++;
        }

        if ($row > 2) {
            $sheet->getStyle('F2:F' . ($row - 1))
                ->getNumberFormat()->setFormatCode('0.00%');
        }

        $fileName = 'EduManage_Grade_Details.xlsx';
        $lastColumn = 'H';
    }

    // تنسيق العناوين
    $sheet->getStyle('A1:' . $lastColumn . '1')->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
            'size' => 12
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '293C32']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER
        ]
    ]);

    $lastRow = $sheet->getHighestRow();

    if ($lastRow >= 2) {
        $sheet->getStyle('A2:' . $lastColumn . $lastRow)
            ->getAlignment()
            ->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    foreach (range('A', $lastColumn) as $column) {
        $sheet->getColumnDimension($column)->setAutoSize(true);
    }

    $sheet->getRowDimension(1)->setRowHeight(25);
    $sheet->freezePane('A2');
    $sheet->setAutoFilter('A1:' . $lastColumn . $lastRow);

    if (ob_get_length()) {
        ob_end_clean();
    }

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $fileName . '"');
    header('Cache-Control: max-age=0');

    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');

    exit;
}
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تقارير الطلاب - EduManage</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .report-summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .report-box, .report-section {
            background: white;
            padding: 22px;
            border-radius: 14px;
            box-shadow: 0 3px 12px rgba(0,0,0,.05);
            margin-bottom: 25px;
        }

        .report-box h3 {
            color: #718078;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .report-box strong {
            color: #293c32;
            font-size: 27px;
        }

        .report-section h2 {
            color: #293c32;
            margin-bottom: 18px;
            font-size: 19px;
        }

        .percentage {
            font-weight: bold;
            color: #28734b;
        }

        .filter-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
        }

        .filter-form .form-group {
            flex: 1;
            min-width: 200px;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #777;
        }

        .export-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 18px;
        }

        @media(max-width: 700px) {
            .report-summary {
                grid-template-columns: 1fr;
            }
        }

        @media print {
            .sidebar, .topbar, .no-print {
                display: none !important;
            }

            .main-content {
                margin: 0 !important;
                width: 100% !important;
            }

            body {
                background: white !important;
            }

            .report-section, .report-box {
                box-shadow: none !important;
                border: 1px solid #ddd;
            }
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
        <a href="../grades/index.php" class="nav-link"> الدرجات</a>
        <a href="index.php" class="nav-link active"> التقارير</a>

        <p class="menu-title">الحساب</p>
        <a href="../logout.php" class="nav-link"> تسجيل الخروج</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1 class="page-title">تقارير الطلاب</h1>
                <p class="page-subtitle">إحصائيات ونتائج الطلاب</p>
            </div>

            <button class="btn no-print" onclick="window.print()">
                 طباعة التقرير
            </button>
        </header>

        <!-- الفلاتر -->
        <section class="report-section no-print">

            <h2>تصفية التقرير</h2>

            <form method="GET" class="filter-form">

                <div class="form-group">
                    <label>الفرقة الدراسية</label>

                    <select name="department" class="form-control">
                        <option value="">كل الفرق</option>

                        <?php foreach ($departments as $department): ?>
                            <option value="<?= e($department) ?>"
                                <?= $selectedDepartment === $department ? 'selected' : '' ?>>
                                <?= e($department) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>المادة الدراسية</label>

                    <select name="subject_id" class="form-control">
                        <option value="0">كل المواد</option>

                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?= (int)$subject['id'] ?>"
                                <?= $selectedSubjectId === (int)$subject['id'] ? 'selected' : '' ?>>
                                <?= e($subject['subject_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn">عرض التقرير</button>

                <a href="index.php" class="btn" style="background:#89958e;">
                    إعادة ضبط
                </a>

            </form>

            <?php if ($selectedDepartment === ''): ?>
                <p style="color:#777;margin-top:12px;">
                    اختار الفرقة أولاً حتى تظهر موادها في القائمة.
                </p>
            <?php endif; ?>

        </section>

        <!-- الملخص العام -->
        <div class="report-summary">

            <div class="report-box">
                <h3>إجمالي الطلاب</h3>
                <strong><?= $totalStudents ?></strong>
            </div>

            <div class="report-box">
                <h3>إجمالي الدرجات المسجلة</h3>
                <strong><?= $totalGrades ?></strong>
            </div>

            <div class="report-box">
                <h3>متوسط الدرجات</h3>
                <strong><?= $overallAverage ?>%</strong>
            </div>

        </div>

        <!-- إحصائيات الفرق -->
        <?php if ($selectedDepartment === '' && $selectedSubjectId === 0): ?>

            <section class="report-section">
                <h2>إحصائيات الفرق الدراسية</h2>

                <div style="overflow-x:auto;">
                    <table>
                        <thead>
                            <tr>
                                <th>الفرقة</th>
                                <th>عدد الطلاب</th>
                                <th>عدد الدرجات</th>
                                <th>متوسط الدرجات</th>
                            </tr>
                        </thead>

                        <tbody>
                            <?php foreach ($departmentStats as $department => $stats): ?>
                                <tr>
                                    <td><?= e($department) ?></td>
                                    <td><?= (int)$stats['students_count'] ?></td>
                                    <td><?= (int)$stats['grades_count'] ?></td>
                                    <td class="percentage"><?= $stats['average'] ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>

        <?php endif; ?>

        <!-- ملخص الطلاب -->
        <section class="report-section">

            <h2>ملخص درجات الطلاب</h2>

            <div class="export-buttons no-print">
                <a href="<?= e($summaryExportUrl) ?>" class="btn">
                     تصدير ملخص الطلاب إلى Excel
                </a>
            </div>

            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>كود الطالب</th>
                            <th>اسم الطالب</th>
                            <th>الفرقة</th>
                            <th>عدد الدرجات</th>
                            <th>إجمالي الدرجات</th>
                            <th>النسبة الإجمالية</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$students): ?>
                            <tr>
                                <td colspan="6" class="empty-message">
                                    لا توجد بيانات للعرض.
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><?= e($student['student_code']) ?></td>
                                    <td><?= e($student['full_name']) ?></td>
                                    <td><?= e($student['class_name']) ?></td>
                                    <td><?= (int)$student['subjects_count'] ?></td>
                                    <td>
                                        <?= e($student['total_score']) ?>
                                        /
                                        <?= e($student['total_max']) ?>
                                    </td>
                                    <td class="percentage">
                                        <?= e($student['average_percentage']) ?>%
                                    </td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </section>

        <!-- التفاصيل -->
        <section class="report-section">

            <h2>تفاصيل درجات المواد</h2>

            <div class="export-buttons no-print">
                <a href="<?= e($detailsExportUrl) ?>" class="btn">
                     تصدير تفاصيل الدرجات إلى Excel
                </a>
            </div>

            <div style="overflow-x:auto;">
                <table>
                    <thead>
                        <tr>
                            <th>اسم الطالب</th>
                            <th>كود الطالب</th>
                            <th>الفرقة</th>
                            <th>المادة</th>
                            <th>الدرجة</th>
                            <th>النسبة</th>
                            <th>الفصل الدراسي</th>
                            <th>السنة الدراسية</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$details): ?>
                            <tr>
                                <td colspan="8" class="empty-message">
                                    لا توجد درجات مسجلة حتى الآن.
                                </td>
                            </tr>
                        <?php else: ?>

                            <?php foreach ($details as $grade): ?>
                                <tr>
                                    <td><?= e($grade['full_name']) ?></td>
                                    <td><?= e($grade['student_code']) ?></td>
                                    <td><?= e($grade['class_name']) ?></td>
                                    <td><?= e($grade['subject_name']) ?></td>
                                    <td>
                                        <?= e($grade['score']) ?>
                                        /
                                        <?= e($grade['max_score']) ?>
                                    </td>
                                    <td class="percentage">
                                        <?= e($grade['percentage']) ?>%
                                    </td>
                                    <td><?= e($grade['term']) ?></td>
                                    <td><?= e($grade['academic_year']) ?></td>
                                </tr>
                            <?php endforeach; ?>

                        <?php endif; ?>

                    </tbody>
                </table>
            </div>

        </section>

    </main>
</div>

</body>
</html>
