<?php
require_once __DIR__ . '/db.php';

$conn = getDb();
$courses = [];
$res = $conn->query('SELECT id, name, description FROM courses ORDER BY id ASC');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $courses[] = $row;
    }
}
$activePage = 'index';
$isLoggedIn = !empty($_SESSION['user_id']);
$isAdmin    = ($isLoggedIn && ($_SESSION['user_role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Корочки.есть — Портал онлайн-курсов ДПО</title>
    <link rel="stylesheet" href="./bootstrap.min.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<main class="container py-4">
    <div class="text-center mb-4">
        <h1 class="fw-bold mb-2">Корочки.есть</h1>
        <p class="text-muted mb-0">Портал записи на онлайн-курсы дополнительного профессионального образования</p>
    </div>

    <div id="portalCarousel" class="carousel slide hero-slider mb-5 shadow-sm rounded-3" data-bs-ride="carousel" data-bs-interval="3000">
        <div class="carousel-indicators">
            <button type="button" data-bs-target="#portalCarousel" data-bs-slide-to="0" class="active" aria-current="true" aria-label="Слайд 1"></button>
            <button type="button" data-bs-target="#portalCarousel" data-bs-slide-to="1" aria-label="Слайд 2"></button>
            <button type="button" data-bs-target="#portalCarousel" data-bs-slide-to="2" aria-label="Слайд 3"></button>
            <button type="button" data-bs-target="#portalCarousel" data-bs-slide-to="3" aria-label="Слайд 4"></button>
        </div>
        <div class="carousel-inner rounded-3">
            <div class="carousel-item active">
                <img src="images/slide1.jpg" class="d-block w-100" alt="Учебная аудитория с интерактивными панелями">
                <div class="carousel-caption">
                    <h5>Современные программы обучения</h5>
                </div>
            </div>
            <div class="carousel-item">
                <img src="images/slide2.jpg" class="d-block w-100" alt="Компьютерный класс для практических занятий">
                <div class="carousel-caption">
                    <h5>Практика алгоритмизации и программирования</h5>
                </div>
            </div>
            <div class="carousel-item">
                <img src="images/slide3.jpg" class="d-block w-100" alt="Светлая учебная аудитория">
                <div class="carousel-caption">
                    <h5>Удобный график старта занятий</h5>
                </div>
            </div>
            <div class="carousel-item">
                <img src="images/slide4.jpg" class="d-block w-100" alt="Пространство для занятий по веб-дизайну">
                <div class="carousel-caption">
                    <h5>Удостоверение установленного образца</h5>
                </div>
            </div>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#portalCarousel" data-bs-slide="prev">
            <span class="carousel-control-prev-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Назад</span>
        </button>
        <button class="carousel-control-next" type="button" data-bs-target="#portalCarousel" data-bs-slide="next">
            <span class="carousel-control-next-icon" aria-hidden="true"></span>
            <span class="visually-hidden">Вперёд</span>
        </button>
    </div>

    <section class="mb-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center mb-3 gap-2">
            <h2 class="h4 fw-bold mb-0">Программы дополнительного образования</h2>
            <?php if (!$isLoggedIn): ?>
                <a href="registration.php" class="btn btn-success">Зарегистрироваться</a>
            <?php elseif (!$isAdmin): ?>
                <a href="create_order.php" class="btn btn-success">Подать заявку</a>
            <?php else: ?>
                <a href="admin.php" class="btn btn-primary">Перейти в панель администратора</a>
            <?php endif; ?>
        </div>

        <div class="row g-3">
            <?php foreach ($courses as $course): ?>
                <div class="col-12 col-md-4">
                    <div class="card h-100 course-card bg-white">
                        <div class="card-body d-flex flex-column">
                            <h3 class="h5 card-title fw-semibold"><?= e($course['name']) ?></h3>
                            <p class="card-text text-muted small flex-grow-1"><?= e($course['description']) ?></p>
                            <?php if (!$isLoggedIn): ?>
                                <a href="registration.php" class="btn btn-outline-success btn-sm mt-2">Записаться на курс</a>
                            <?php elseif (!$isAdmin): ?>
                                <a href="create_order.php?course_id=<?= (int)$course['id'] ?>" class="btn btn-outline-success btn-sm mt-2">Записаться на курс</a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<footer class="py-3 mt-auto">
    <div class="container text-center text-muted small">
        Корочки.есть &copy; 2026 — Портал дополнительного профессионального образования
    </div>
</footer>

<script src="./bootstrap.bundle.min.js"></script>
</body>
</html>
