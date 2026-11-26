<?php
require_once __DIR__ . '/db.php';

if (empty($_SESSION['user_id']) || ($_SESSION['user_role'] ?? '') !== 'admin') {
    header('Location: login.php');
    exit;
}

$conn = getDb();
$allowedStatuses = ['Новая', 'Идет обучение', 'Обучение завершено'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_id'], $_POST['status'])) {
    $reqId  = (int)$_POST['request_id'];
    $status = trim($_POST['status']);

    if (in_array($status, $allowedStatuses, true)) {
        $upd = $conn->prepare('UPDATE requests SET status = ? WHERE id = ?');
        $upd->bind_param('si', $status, $reqId);
        $upd->execute();
        $upd->close();
        $_SESSION['toast_msg'] = "Статус заявки №{$reqId} изменён на «{$status}».";
    }

    $redirectQuery = http_build_query([
        'status' => $_POST['filter_status'] ?? '',
        'q'      => $_POST['filter_q'] ?? '',
        'page'   => max(1, (int)($_POST['current_page'] ?? 1)),
    ]);
    header('Location: admin.php?' . $redirectQuery);
    exit;
}

$toastMsg = $_SESSION['toast_msg'] ?? '';
unset($_SESSION['toast_msg']);

$filterStatus = trim($_GET['status'] ?? '');
if (!in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = '';
}
$searchQ = trim($_GET['q'] ?? '');

$perPage = 5;
$page    = max(1, (int)($_GET['page'] ?? 1));

$whereClauses = [];
$params = [];
$types  = '';

if ($filterStatus !== '') {
    $whereClauses[] = 'r.status = ?';
    $params[] = $filterStatus;
    $types .= 's';
}
if ($searchQ !== '') {
    $whereClauses[] = '(u.fio LIKE ? OR c.name LIKE ? OR u.phone LIKE ?)';
    $like = '%' . $searchQ . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}

$whereSql = empty($whereClauses) ? '' : 'WHERE ' . implode(' AND ', $whereClauses);

// Общее количество заявок для разбиения на страницы
$countSql = "SELECT COUNT(*) AS total
             FROM requests r
             INNER JOIN users u ON u.id = r.user_id
             INNER JOIN courses c ON c.id = r.course_id
             {$whereSql}";
$countStmt = $conn->prepare($countSql);
if ($types !== '') {
    $countStmt->bind_param($types, ...$params);
}
$countStmt->execute();
$totalRows = (int)$countStmt->get_result()->fetch_assoc()['total'];
$countStmt->close();

$totalPages = max(1, (int)ceil($totalRows / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

$dataSql = "SELECT r.id, u.fio, u.phone, u.email, c.name AS course_name,
                   r.start_date, r.payment_method, r.status, rev.comment AS review_comment
            FROM requests r
            INNER JOIN users u ON u.id = r.user_id
            INNER JOIN courses c ON c.id = r.course_id
            LEFT JOIN reviews rev ON rev.request_id = r.id
            {$whereSql}
            ORDER BY r.id DESC
            LIMIT ? OFFSET ?";

$dataStmt = $conn->prepare($dataSql);
$dataTypes = $types . 'ii';
$dataParams = array_merge($params, [$perPage, $offset]);
$dataStmt->bind_param($dataTypes, ...$dataParams);
$dataStmt->execute();
$requests = $dataStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$dataStmt->close();

// Статистика по статусам
$stats = ['all' => 0, 'Новая' => 0, 'Идет обучение' => 0, 'Обучение завершено' => 0];
$statRes = $conn->query('SELECT status, COUNT(*) AS cnt FROM requests GROUP BY status');
if ($statRes) {
    while ($s = $statRes->fetch_assoc()) {
        $stats[$s['status']] = (int)$s['cnt'];
        $stats['all'] += (int)$s['cnt'];
    }
}

function adminBadge(string $status): string
{
    return match ($status) {
        'Новая' => 'bg-primary',
        'Идет обучение' => 'bg-warning text-dark',
        'Обучение завершено' => 'bg-success',
        default => 'bg-secondary',
    };
}

$activePage = 'admin';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Панель администратора — Корочки.есть</title>
    <link rel="stylesheet" href="./bootstrap.min.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<main class="container py-4">
    <h1 class="h3 fw-bold mb-3">Панель администратора</h1>

    <div class="row g-2 mb-4">
        <div class="col-6 col-md-3">
            <div class="card bg-white p-3 text-center">
                <div class="small text-muted">Всего заявок</div>
                <div class="h4 fw-bold mb-0"><?= $stats['all'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bg-white p-3 text-center">
                <div class="small text-muted">Новые</div>
                <div class="h4 fw-bold text-primary mb-0"><?= $stats['Новая'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bg-white p-3 text-center">
                <div class="small text-muted">Идет обучение</div>
                <div class="h4 fw-bold text-warning mb-0"><?= $stats['Идет обучение'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bg-white p-3 text-center">
                <div class="small text-muted">Завершено</div>
                <div class="h4 fw-bold text-success mb-0"><?= $stats['Обучение завершено'] ?></div>
            </div>
        </div>
    </div>

    <form method="get" action="admin.php" class="card bg-white p-3 mb-4 shadow-sm">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label for="status" class="form-label small fw-semibold mb-1">Фильтр по статусу</label>
                <select name="status" id="status" class="form-select">
                    <option value="">Все статусы</option>
                    <?php foreach ($allowedStatuses as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-5">
                <label for="q" class="form-label small fw-semibold mb-1">Поиск по ФИО, телефону или курсу</label>
                <input type="text" name="q" id="q" class="form-control" value="<?= e($searchQ) ?>" placeholder="Введите часть ФИО или названия курса">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Найти</button>
                <a href="admin.php" class="btn btn-outline-secondary">Сбросить</a>
            </div>
        </div>
    </form>

    <p class="small text-muted mb-2">Найдено заявок: <strong><?= $totalRows ?></strong> (страница <?= $page ?> из <?= $totalPages ?>)</p>

    <?php if (empty($requests)): ?>
        <div class="alert alert-info">Заявки по заданным условиям фильтрации не найдены.</div>
    <?php else: ?>
        <!-- Таблица для десктопа -->
        <div class="card bg-white shadow-sm d-none d-lg-block mb-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>№</th>
                            <th>Слушатель и контакты</th>
                            <th>Курс</th>
                            <th>Дата начала</th>
                            <th>Оплата</th>
                            <th>Статус</th>
                            <th>Управление статусом</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $req): ?>
                            <tr>
                                <td>#<?= (int)$req['id'] ?></td>
                                <td>
                                    <div class="fw-semibold"><?= e($req['fio']) ?></div>
                                    <div class="small text-muted"><?= e($req['phone']) ?> | <?= e($req['email']) ?></div>
                                </td>
                                <td>
                                    <div><?= e($req['course_name']) ?></div>
                                    <?php if (!empty($req['review_comment'])): ?>
                                        <div class="small text-muted mt-1"><em>Отзыв: <?= e($req['review_comment']) ?></em></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(date('d.m.Y', strtotime($req['start_date']))) ?></td>
                                <td><?= e($req['payment_method']) ?></td>
                                <td><span class="badge <?= adminBadge($req['status']) ?>"><?= e($req['status']) ?></span></td>
                                <td>
                                    <form method="post" action="admin.php" class="d-flex gap-1">
                                        <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                                        <input type="hidden" name="filter_status" value="<?= e($filterStatus) ?>">
                                        <input type="hidden" name="filter_q" value="<?= e($searchQ) ?>">
                                        <input type="hidden" name="current_page" value="<?= $page ?>">
                                        <select name="status" class="form-select form-select-sm status-select">
                                            <?php foreach ($allowedStatuses as $st): ?>
                                                <option value="<?= e($st) ?>" <?= $req['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-sm btn-outline-success">Сохранить</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Карточки для планшетов и смартфонов (390x844) -->
        <div class="d-lg-none d-flex flex-column gap-3 mb-4">
            <?php foreach ($requests as $req): ?>
                <div class="card bg-white shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="fw-bold">Заявка #<?= (int)$req['id'] ?></span>
                            <span class="badge <?= adminBadge($req['status']) ?>"><?= e($req['status']) ?></span>
                        </div>
                        <div class="fw-semibold"><?= e($req['fio']) ?></div>
                        <div class="small text-muted mb-2"><?= e($req['phone']) ?> • <?= e($req['email']) ?></div>
                        <div class="small mb-1"><strong>Курс:</strong> <?= e($req['course_name']) ?></div>
                        <div class="small mb-1"><strong>Дата начала:</strong> <?= e(date('d.m.Y', strtotime($req['start_date']))) ?></div>
                        <div class="small mb-3"><strong>Оплата:</strong> <?= e($req['payment_method']) ?></div>

                        <form method="post" action="admin.php" class="d-flex flex-column gap-2">
                            <input type="hidden" name="request_id" value="<?= (int)$req['id'] ?>">
                            <input type="hidden" name="filter_status" value="<?= e($filterStatus) ?>">
                            <input type="hidden" name="filter_q" value="<?= e($searchQ) ?>">
                            <input type="hidden" name="current_page" value="<?= $page ?>">
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach ($allowedStatuses as $st): ?>
                                    <option value="<?= e($st) ?>" <?= $req['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-success">Сохранить статус</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav aria-label="Навигация по страницам заявок">
                <ul class="pagination justify-content-center">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(http_build_query(['status' => $filterStatus, 'q' => $searchQ, 'page' => $page - 1])) ?>">Назад</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?<?= e(http_build_query(['status' => $filterStatus, 'q' => $searchQ, 'page' => $p])) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="?<?= e(http_build_query(['status' => $filterStatus, 'q' => $searchQ, 'page' => $page + 1])) ?>">Вперёд</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php if ($toastMsg !== ''): ?>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
    <div id="statusToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
            <div class="toast-body"><?= e($toastMsg) ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Закрыть"></button>
        </div>
    </div>
</div>
<?php endif; ?>

<footer class="py-3 mt-auto">
    <div class="container text-center text-muted small">Корочки.есть &copy; 2026 — Административный раздел</div>
</footer>

<script src="./bootstrap.bundle.min.js"></script>
</body>
</html>
