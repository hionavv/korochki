<?php
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
if (($_SESSION['user_role'] ?? '') === 'admin') {
    header('Location: admin.php');
    exit;
}

$conn = getDb();
$courses = [];
$res = $conn->query('SELECT id, name FROM courses ORDER BY id ASC');
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $courses[] = $row;
    }
}

$paymentOptions = ['Наличными', 'Переводом по номеру телефона'];
$errors = [];
$selectedCourse = (int)($_GET['course_id'] ?? 0);
$startDateInput = '';
$selectedPayment = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $selectedCourse  = (int)($_POST['course_id'] ?? 0);
    $startDateInput  = trim($_POST['start_date'] ?? '');
    $selectedPayment = trim($_POST['payment_method'] ?? '');

    $validCourseIds = array_column($courses, 'id');
    if (!in_array((string)$selectedCourse, array_map('strval', $validCourseIds), true)) {
        $errors['course_id'] = 'Выберите курс из списка.';
    }

    $sqlDate = null;
    if (!preg_match('/^\d{2}\.\d{2}\.\d{4}$/', $startDateInput)) {
        $errors['start_date'] = 'Введите дату в формате ДД.ММ.ГГГГ (например, 15.09.2026).';
    } else {
        $dt = DateTime::createFromFormat('d.m.Y', $startDateInput);
        if (!$dt || $dt->format('d.m.Y') !== $startDateInput) {
            $errors['start_date'] = 'Указана несуществующая дата.';
        } else {
            $sqlDate = $dt->format('Y-m-d');
        }
    }

    if (!in_array($selectedPayment, $paymentOptions, true)) {
        $errors['payment_method'] = 'Выберите способ оплаты.';
    }

    if (empty($errors)) {
        $userId = (int)$_SESSION['user_id'];
        $stmt = $conn->prepare(
            'INSERT INTO requests (user_id, course_id, start_date, payment_method, status) VALUES (?, ?, ?, ?, "Новая")'
        );
        $stmt->bind_param('iiss', $userId, $selectedCourse, $sqlDate, $selectedPayment);
        if ($stmt->execute()) {
            $_SESSION['flash_order'] = 'Заявка на обучение успешно отправлена и ожидает рассмотрения администратором.';
            header('Location: orders.php');
            exit;
        }
        $errors['general'] = 'Не удалось сохранить заявку.';
        $stmt->close();
    }
}

$activePage = 'create_order';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Запись на курс — Корочки.есть</title>
    <link rel="stylesheet" href="./bootstrap.min.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<main class="container py-4">
    <div class="card auth-card bg-white p-4">
        <h1 class="h3 fw-bold mb-3">Формирование заявки на курс</h1>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="post" action="create_order.php" novalidate>
            <div class="mb-3">
                <label for="course_id" class="form-label">Наименование курса</label>
                <select class="form-select <?= isset($errors['course_id']) ? 'is-invalid' : '' ?>" id="course_id" name="course_id" required>
                    <option value="">Выберите курс...</option>
                    <?php foreach ($courses as $course): ?>
                        <option value="<?= (int)$course['id'] ?>" <?= $selectedCourse === (int)$course['id'] ? 'selected' : '' ?>>
                            <?= e($course['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['course_id'])): ?>
                    <div class="invalid-feedback"><?= e($errors['course_id']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="start_date" class="form-label">Желаемая дата начала обучения</label>
                <input
                    type="text"
                    class="form-control <?= isset($errors['start_date']) ? 'is-invalid' : '' ?>"
                    id="start_date"
                    name="start_date"
                    value="<?= e($startDateInput) ?>"
                    placeholder="ДД.ММ.ГГГГ"
                    maxlength="10"
                    required
                >
                <?php if (isset($errors['start_date'])): ?>
                    <div class="invalid-feedback"><?= e($errors['start_date']) ?></div>
                <?php else: ?>
                    <div class="form-text">Например: 15.09.2026</div>
                <?php endif; ?>
            </div>

            <div class="mb-4">
                <label for="payment_method" class="form-label">Способ оплаты</label>
                <select class="form-select <?= isset($errors['payment_method']) ? 'is-invalid' : '' ?>" id="payment_method" name="payment_method" required>
                    <option value="">Выберите способ оплаты...</option>
                    <?php foreach ($paymentOptions as $opt): ?>
                        <option value="<?= e($opt) ?>" <?= $selectedPayment === $opt ? 'selected' : '' ?>>
                            <?= e($opt) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['payment_method'])): ?>
                    <div class="invalid-feedback"><?= e($errors['payment_method']) ?></div>
                <?php endif; ?>
            </div>

            <div class="d-flex flex-column flex-sm-row gap-2">
                <button type="submit" class="btn btn-success flex-grow-1">Отправить заявку</button>
                <a href="orders.php" class="btn btn-outline-secondary">К моим заявкам</a>
            </div>
        </form>
    </div>
</main>

<footer class="py-3 mt-auto">
    <div class="container text-center text-muted small">Корочки.есть &copy; 2026</div>
</footer>

<script src="./bootstrap.bundle.min.js"></script>
<script>
const dateInput = document.getElementById('start_date');
dateInput.addEventListener('input', function () {
    let v = this.value.replace(/\D/g, '').slice(0, 8);
    if (v.length > 4) {
        this.value = v.slice(0, 2) + '.' + v.slice(2, 4) + '.' + v.slice(4);
    } else if (v.length > 2) {
        this.value = v.slice(0, 2) + '.' + v.slice(2);
    } else {
        this.value = v;
    }
});
</script>
</body>
</html>
