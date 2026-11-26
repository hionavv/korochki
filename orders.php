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
$userId = (int)$_SESSION['user_id'];
$reviewError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'])) {
    $requestId = (int)$_POST['request_id'];
    $comment   = trim($_POST['comment'] ?? '');

    if ($comment === '') {
        $reviewError = 'Введите текст отзыва перед отправкой.';
    } else {
        $checkStmt = $conn->prepare(
            'SELECT r.id, r.status, rev.id AS review_id
             FROM requests r
             LEFT JOIN reviews rev ON rev.request_id = r.id
             WHERE r.id = ? AND r.user_id = ?'
        );
        $checkStmt->bind_param('ii', $requestId, $userId);
        $checkStmt->execute();
        $row = $checkStmt->get_result()->fetch_assoc();
        $checkStmt->close();

        if (!$row) {
            $reviewError = 'Заявка не найдена.';
        } elseif ($row['status'] !== 'Обучение завершено') {
            $reviewError = 'Оставить отзыв можно только после завершения обучения.';
        } elseif (!empty($row['review_id'])) {
            $reviewError = 'Отзыв по этой заявке уже был оставлен.';
        } else {
            $ins = $conn->prepare('INSERT INTO reviews (request_id, user_id, comment) VALUES (?, ?, ?)');
            $ins->bind_param('iis', $requestId, $userId, $comment);
            if ($ins->execute()) {
                $_SESSION['flash_order'] = 'Спасибо! Ваш отзыв о курсе сохранён.';
                header('Location: orders.php');
                exit;
            }
            $reviewError = 'Не удалось сохранить отзыв.';
            $ins->close();
        }
    }
}

$flashOrder = $_SESSION['flash_order'] ?? '';
unset($_SESSION['flash_order']);

$stmt = $conn->prepare(
    'SELECT r.id, c.name AS course_name, r.start_date, r.payment_method, r.status,
            rev.comment AS review_comment, rev.created_at AS review_date
     FROM requests r
     INNER JOIN courses c ON c.id = r.course_id
     LEFT JOIN reviews rev ON rev.request_id = r.id
     WHERE r.user_id = ?
     ORDER BY r.id DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'Новая' => 'bg-primary',
        'Идет обучение' => 'bg-warning text-dark',
        'Обучение завершено' => 'bg-success',
        default => 'bg-secondary',
    };
}

$activePage = 'orders';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Мои заявки — Корочки.есть</title>
    <link rel="stylesheet" href="./bootstrap.min.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<main class="container py-4">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Просмотр заявок</h1>
            <p class="text-muted small mb-0">Личный кабинет: <?= e($_SESSION['user_fio'] ?? '') ?></p>
        </div>
        <a href="create_order.php" class="btn btn-success">Записаться на курс</a>
    </div>

    <?php if ($flashOrder !== ''): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= e($flashOrder) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Закрыть"></button>
        </div>
    <?php endif; ?>

    <?php if ($reviewError !== ''): ?>
        <div class="alert alert-danger"><?= e($reviewError) ?></div>
    <?php endif; ?>

    <?php if (empty($orders)): ?>
        <div class="card bg-white p-4 text-center">
            <p class="text-muted mb-3">У вас пока нет поданных заявок на обучение.</p>
            <div><a href="create_order.php" class="btn btn-success">Создать первую заявку</a></div>
        </div>
    <?php else: ?>
        <!-- Таблица для десктопа -->
        <div class="card bg-white shadow-sm d-none d-md-block">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>№</th>
                            <th>Наименование курса</th>
                            <th>Дата начала</th>
                            <th>Способ оплаты</th>
                            <th>Статус</th>
                            <th style="width: 30%;">Отзыв на курс</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $idx => $order): ?>
                            <tr>
                                <td><?= $idx + 1 ?></td>
                                <td class="fw-semibold"><?= e($order['course_name']) ?></td>
                                <td><?= e(date('d.m.Y', strtotime($order['start_date']))) ?></td>
                                <td><?= e($order['payment_method']) ?></td>
                                <td>
                                    <span class="badge <?= statusBadgeClass($order['status']) ?>">
                                        <?= e($order['status']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if (!empty($order['review_comment'])): ?>
                                        <div class="p-2 bg-light rounded border small">
                                            <?= e($order['review_comment']) ?>
                                        </div>
                                    <?php elseif ($order['status'] === 'Обучение завершено'): ?>
                                        <form method="post" action="orders.php">
                                            <input type="hidden" name="request_id" value="<?= (int)$order['id'] ?>">
                                            <textarea name="comment" class="form-control form-control-sm mb-2" rows="2" placeholder="Поделитесь впечатлением о курсе..." required></textarea>
                                            <button type="submit" class="btn btn-outline-primary btn-sm">Оставить отзыв</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Отзыв доступен после завершения обучения</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Карточки для мобильной версии (390x844) -->
        <div class="d-md-none d-flex flex-column gap-3">
            <?php foreach ($orders as $order): ?>
                <div class="card bg-white shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <h2 class="h6 fw-bold mb-0"><?= e($order['course_name']) ?></h2>
                            <span class="badge <?= statusBadgeClass($order['status']) ?>"><?= e($order['status']) ?></span>
                        </div>
                        <div class="small text-muted mb-1"><strong>Дата начала:</strong> <?= e(date('d.m.Y', strtotime($order['start_date']))) ?></div>
                        <div class="small text-muted mb-3"><strong>Оплата:</strong> <?= e($order['payment_method']) ?></div>

                        <?php if (!empty($order['review_comment'])): ?>
                            <div class="p-2 bg-light rounded border small">
                                <strong>Ваш отзыв:</strong><br><?= e($order['review_comment']) ?>
                            </div>
                        <?php elseif ($order['status'] === 'Обучение завершено'): ?>
                            <form method="post" action="orders.php">
                                <input type="hidden" name="request_id" value="<?= (int)$order['id'] ?>">
                                <label class="form-label small fw-semibold">Отзыв о курсе</label>
                                <textarea name="comment" class="form-control form-control-sm mb-2" rows="2" placeholder="Напишите ваш отзыв..." required></textarea>
                                <button type="submit" class="btn btn-outline-primary btn-sm w-100">Оставить отзыв</button>
                            </form>
                        <?php else: ?>
                            <div class="text-muted small">Отзыв доступен после завершения обучения</div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<footer class="py-3 mt-auto">
    <div class="container text-center text-muted small">Корочки.есть &copy; 2026</div>
</footer>

<script src="./bootstrap.bundle.min.js"></script>
</body>
</html>
