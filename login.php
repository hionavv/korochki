<?php
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . (($_SESSION['user_role'] ?? '') === 'admin' ? 'admin.php' : 'orders.php'));
    exit;
}

$flashSuccess = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

$error = '';
$fieldErrors = [];
$loginValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginValue = trim($_POST['login'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($loginValue === '') {
        $fieldErrors['login'] = 'Введите логин.';
    }
    if ($password === '') {
        $fieldErrors['password'] = 'Введите пароль.';
    }

    if (empty($fieldErrors)) {
        $conn = getDb();
        $stmt = $conn->prepare('SELECT id, login, password, fio, role FROM users WHERE login = ?');
        $stmt->bind_param('s', $loginValue);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = (int)$user['id'];
            $_SESSION['user_fio']  = $user['fio'];
            $_SESSION['user_role'] = $user['role'];

            header('Location: ' . ($user['role'] === 'admin' ? 'admin.php' : 'orders.php'));
            exit;
        }
        $error = 'Неверный логин или пароль. Проверьте введённые данные.';
    }
}

$activePage = 'login';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация — Корочки.есть</title>
    <link rel="stylesheet" href="./bootstrap.min.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<main class="container py-4">
    <div class="card auth-card bg-white p-4">
        <h1 class="h3 fw-bold mb-3 text-center">Авторизация</h1>

        <?php if ($flashSuccess !== ''): ?>
            <div class="alert alert-success"><?= e($flashSuccess) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" novalidate>
            <div class="mb-3">
                <label for="login" class="form-label">Логин</label>
                <input
                    type="text"
                    class="form-control <?= isset($fieldErrors['login']) ? 'is-invalid' : '' ?>"
                    id="login"
                    name="login"
                    value="<?= e($loginValue) ?>"
                    placeholder="Введите ваш логин"
                    required
                >
                <?php if (isset($fieldErrors['login'])): ?>
                    <div class="invalid-feedback"><?= e($fieldErrors['login']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Пароль</label>
                <input
                    type="password"
                    class="form-control <?= isset($fieldErrors['password']) ? 'is-invalid' : '' ?>"
                    id="password"
                    name="password"
                    placeholder="Введите пароль"
                    required
                >
                <?php if (isset($fieldErrors['password'])): ?>
                    <div class="invalid-feedback"><?= e($fieldErrors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Войти</button>
            </div>
        </form>

        <p class="text-center text-muted mt-3 mb-0 small">
            Еще не зарегистрированы? <a href="registration.php">Регистрация</a>
        </p>
    </div>
</main>

<footer class="py-3 mt-auto">
    <div class="container text-center text-muted small">Корочки.есть &copy; 2026</div>
</footer>

<script src="./bootstrap.bundle.min.js"></script>
</body>
</html>
