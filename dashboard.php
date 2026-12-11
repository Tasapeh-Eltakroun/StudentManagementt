<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

// إحصائيات النظام
$studentsCount = $pdo->query("SELECT COUNT(*) FROM students")->fetchColumn();
$subjectsCount = $pdo->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
$gradesCount = $pdo->query("SELECT COUNT(*) FROM grades")->fetchColumn();

// متوسط الدرجات
$average = $pdo->query("
    SELECT AVG((score / max_score) * 100)
    FROM grades
    WHERE max_score > 0
")->fetchColumn();

$averageValue = $average !== null ? round($average, 1) : 0;
$average = $averageValue . '%';

// اسم المسؤول
$adminName = $_SESSION['username'] ?? 'المسؤول';

// أحدث الطلاب
$recentStudents = $pdo->query("
    SELECT * FROM students
    ORDER BY id DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// متوسط الدرجات لكل مادة
$subjectStats = $pdo->query("
    SELECT 
        subjects.subject_name,
        AVG((grades.score / grades.max_score) * 100) AS average_score
    FROM subjects
    LEFT JOIN grades ON subjects.id = grades.subject_id
    GROUP BY subjects.id, subjects.subject_name
    ORDER BY subjects.id
")->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة التحكم | EduManage</title>
    <link rel="stylesheet" href="assets/css/style.css">

    <style>
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
            margin-bottom: 25px;
        }

        .quick-action {
            display: block;
            padding: 20px;
            background: white;
            border-radius: 12px;
            text-decoration: none;
            color: #293c32;
            border: 1px solid #e8eee9;
            transition: 0.2s;
        }

        .quick-action:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.07);
        }

        .quick-action span {
            display: block;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .quick-action strong {
            display: block;
            margin-bottom: 5px;
        }

        .chart-row {
            margin: 20px 0;
        }

        .chart-label {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            gap: 10px;
        }

        .chart-track {
            height: 13px;
            background: #edf1ed;
            border-radius: 20px;
            overflow: hidden;
        }

        .chart-fill {
            height: 100%;
            background: #527b62;
            border-radius: 20px;
            transition: width 0.5s;
        }

        .empty-chart {
            color: #777;
            padding: 15px 0;
        }

        .admin-info {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }

        @media (max-width: 600px) {
            .admin-info {
                margin-top: 15px;
            }
        }
    </style>
</head>

<body>

<div class="layout">

    <aside class="sidebar">
        <div class="logo">Edu<span>Manage</span></div>

        <p class="menu-title">القائمة الرئيسية</p>

        <a href="dashboard.php" class="nav-link active"> الرئيسية</a>
        <a href="students/index.php" class="nav-link"> الطلاب</a>
        <a href="subjects/index.php" class="nav-link"> المواد الدراسية</a>
        <a href="grades/index.php" class="nav-link"> الدرجات</a>
        <a href="reports/index.php" class="nav-link"> التقارير</a>

        <p class="menu-title">الحساب</p>
        <a href="logout.php" class="nav-link"> تسجيل الخروج</a>
    </aside>

    <main class="main-content">

        <header class="topbar">
            <div>
                <h1 class="page-title">لوحة التحكم</h1>
                <p class="page-subtitle">مرحباً بك في نظام إدارة درجات الطلاب</p>
            </div>

            <div class="admin-info">
                <div class="avatar">
                  <?= htmlspecialchars(mb_substr($adminName, 0, 1, 'UTF-8')) ?>
                </div>
                <div>
                    <strong><?= htmlspecialchars($adminName) ?></strong>
                    <p class="page-subtitle">مدير النظام</p>
                </div>
                <a href="logout.php" class="btn">تسجيل الخروج</a>
            </div>
        </header>

        <!-- الإحصائيات -->
        <section class="stats-grid">

            <div class="stat-card">
                <div class="stat-icon">👨‍🎓</div>
                <p>إجمالي الطلاب</p>
                <h3><?= $studentsCount ?></h3>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📚</div>
                <p>المواد الدراسية</p>
                <h3><?= $subjectsCount ?></h3>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📝</div>
                <p>الدرجات المسجلة</p>
                <h3><?= $gradesCount ?></h3>
            </div>

            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <p>متوسط الدرجات</p>
                <h3><?= htmlspecialchars($average) ?></h3>
            </div>

        </section>

        <!-- الاختصارات السريعة -->
        <section class="content-card">
            <h2 class="section-heading">الوصول السريع</h2>

            <div class="quick-actions">

                <a href="students/add.php" class="quick-action">
                    <span>👨‍🎓</span>
                    <strong>إضافة طالب</strong>
                    <small>إضافة طالب جديد للنظام</small>
                </a>

                <a href="subjects/index.php" class="quick-action">
                    <span>📚</span>
                    <strong>إدارة المواد</strong>
                    <small>إضافة أو حذف مادة دراسية</small>
                </a>

                <a href="grades/index.php" class="quick-action">
                    <span>📝</span>
                    <strong>تسجيل الدرجات</strong>
                    <small>إضافة درجات الطلاب وتعديلها</small>
                </a>

                <a href="reports/index.php" class="quick-action">
                    <span>📊</span>
                    <strong>عرض التقارير</strong>
                    <small>متابعة النتائج والإحصائيات</small>
                </a>

            </div>
        </section>

        <!-- الرسم البياني -->
        <section class="content-card">
            <h2 class="section-heading">متوسط الدرجات حسب المادة</h2>

            <?php if (count($subjectStats) > 0): ?>

                <?php foreach ($subjectStats as $subject): ?>

                    <?php
                    $score = $subject['average_score'] !== null
                        ? round((float)$subject['average_score'], 1)
                        : 0;

                    $score = max(0, min(100, $score));
                    ?>

                    <div class="chart-row">

                        <div class="chart-label">
                            <strong><?= htmlspecialchars($subject['subject_name']) ?></strong>
                            <span><?= $score ?>%</span>
                        </div>

                        <div class="chart-track">
                            <div
                                class="chart-fill"
                                style="width: <?= $score ?>%;">
                            </div>
                        </div>

                    </div>

                <?php endforeach; ?>

            <?php else: ?>

                <p class="empty-chart">
                    لا توجد مواد دراسية لعرض الرسم البياني.
                </p>

            <?php endif; ?>

        </section>

        <!-- أحدث الطلاب -->
        <section class="content-card">

            <h2 class="section-heading">أحدث الطلاب المضافين</h2>

            <table>
                <thead>
                    <tr>
                        <th>كود الطالب</th>
                        <th>اسم الطالب</th>
                        <th>البريد الإلكتروني</th>
                        <th>الصف الدراسي</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (count($recentStudents) > 0): ?>

                        <?php foreach ($recentStudents as $student): ?>
                            <tr>
                                <td><?= htmlspecialchars($student['student_code']) ?></td>
                                <td><?= htmlspecialchars($student['full_name']) ?></td>
                                <td><?= htmlspecialchars($student['email'] ?? '') ?></td>
                                <td><?= htmlspecialchars($student['class_name'] ?? '') ?></td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">لا يوجد طلاب حتى الآن</td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </section>

        <section class="content-card">
            <h2 class="section-heading">مرحباً بك في EduManage</h2>

            <p class="page-subtitle">
                يمكنك من خلال النظام إدارة الطلاب والمواد الدراسية
                وتسجيل الدرجات ومتابعة النتائج بسهولة.
            </p>
        </section>

    </main>

</div>

</body>
</html>