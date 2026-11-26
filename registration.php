<?php
require_once __DIR__ . '/db.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ' . (($_SESSION['user_role'] ?? '') === 'admin' ? 'admin.php' : 'orders.php'));
    exit;
}

$errors = [];
$old = [
    'login' => '',
    'fio'   => '',
    'phone' => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login    = trim($_POST['login'] ?? '');
    $password = $_POST['password'] ?? '';
    $fio      = trim($_POST['fio'] ?? '');
    $phone    = trim($_POST['phone'] ?? '');
    $email    = trim($_POST['email'] ?? '');

    $old = [
        'login' => $login,
        'fio'   => $fio,
        'phone' => $phone,
        'email' => $email,
    ];

    if ($login === '' || !preg_match('/^[A-Za-z0-9]{6,}$/', $login)) {
        $errors['login'] = 'Логин должен содержать минимум 6 символов (латинские буквы и цифры).';
    }
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Пароль должен содержать не менее 8 символов.';
    }
    if ($fio === '' || !preg_match('/^[А-Яа-яЁё\s]+$/u', $fio)) {
        $errors['fio'] = 'ФИО может содержать только символы кириллицы и пробелы.';
    }
    if (!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $phone)) {
        $errors['phone'] = 'Укажите телефон в формате 8(XXX)XXX-XX-XX.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Введите корректный адрес электронной почты.';
    }

    if (empty($errors)) {
        $conn = getDb();
        $check = $conn->prepare('SELECT id FROM users WHERE login = ?');
        $check->bind_param('s', $login);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $errors['login'] = 'Такой логин уже зарегистрирован в системе.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'INSERT INTO users (login, password, fio, phone, email, role) VALUES (?, ?, ?, ?, ?, "user")'
            );
            $stmt->bind_param('sssss', $login, $hash, $fio, $phone, $email);
            if ($stmt->execute()) {
                $_SESSION['flash_success'] = 'Вы успешно зарегистрировались! Войдите, используя свой логин и пароль.';
                header('Location: login.php');
                exit;
            }
            $errors['general'] = 'Ошибка при сохранении данных. Повторите попытку.';
            $stmt->close();
        }
        $check->close();
    }
}

$activePage = 'registration';
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Корочки.есть</title>
    <link rel="stylesheet" href="./bootstrap.min.css">
    <link rel="stylesheet" href="./style.css">
</head>
<body>
<?php require __DIR__ . '/nav.php'; ?>

<main class="container py-4">
    <div class="card auth-card bg-white p-4">
        <h1 class="h3 fw-bold mb-3 text-center">Регистрация</h1>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger"><?= e($errors['general']) ?></div>
        <?php endif; ?>

        <form method="post" action="registration.php" novalidate>
            <div class="mb-3">
                <label for="login" class="form-label">Логин</label>
                <input
                    type="text"
                    class="form-control <?= isset($errors['login']) ? 'is-invalid' : '' ?>"
                    id="login"
                    name="login"
                    value="<?= e($old['login']) ?>"
                    placeholder="Например: ivanov2026"
                    pattern="^[A-Za-z0-9]{6,}$"
                    required
                >
                <?php if (isset($errors['login'])): ?>
                    <div class="invalid-feedback"><?= e($errors['login']) ?></div>
                <?php else: ?>
                    <div class="form-text">Латиница и цифры, не менее 6 символов.</div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label">Пароль</label>
                <input
                    type="password"
                    class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                    id="password"
                    name="password"
                    placeholder="Минимум 8 символов"
                    minlength="8"
                    required
                >
                <?php if (isset($errors['password'])): ?>
                    <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="fio" class="form-label">ФИО</label>
                <input
                    type="text"
                    class="form-control <?= isset($errors['fio']) ? 'is-invalid' : '' ?>"
                    id="fio"
                    name="fio"
                    value="<?= e($old['fio']) ?>"
                    placeholder="Петров Сергей Николаевич"
                    required
                >
                <?php if (isset($errors['fio'])): ?>
                    <div class="invalid-feedback"><?= e($errors['fio']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="phone" class="form-label">Телефон</label>
                <input
                    type="tel"
                    class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
                    id="phone"
                    name="phone"
                    value="<?= e($old['phone']) ?>"
                    placeholder="8(921)555-33-22"
                    maxlength="15"
                    required
                >
                <?php if (isset($errors['phone'])): ?>
                    <div class="invalid-feedback"><?= e($errors['phone']) ?></div>
                <?php else: ?>
                    <div class="form-text">Формат: 8(XXX)XXX-XX-XX</div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Адрес электронной почты</label>
                <input
                    type="email"
                    class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                    id="email"
                    name="email"
                    value="<?= e($old['email']) ?>"
                    placeholder="petrov@mail.ru"
                    required
                >
                <?php if (isset($errors['email'])): ?>
                    <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                <?php endif; ?>
            </div>

            <div class="d-grid gap-2 mt-4">
                <button type="submit" class="btn btn-success">Зарегистрироваться</button>
            </div>
        </form>

        <p class="text-center text-muted mt-3 mb-0 small">
            Уже есть аккаунт? <a href="login.php">Авторизация</a>
        </p>
    </div>
</main>

<footer class="py-3 mt-auto">
    <div class="container text-center text-muted small">Корочки.есть &copy; 2026</div>
</footer>

<script src="./bootstrap.bundle.min.js"></script>
<script>
const phoneInput = document.getElementById('phone');
phoneInput.addEventListener('input', function () {
    let digits = this.value.replace(/\D/g, '');
    if (digits.startsWith('7')) {
        digits = '8' + digits.slice(1);
    }
    if (digits.length > 0 && !digits.startsWith('8')) {
        digits = '8' + digits;
    }
    digits = digits.slice(0, 11);
    let formatted = '';
    if (digits.length > 0) formatted = digits[0];
    if (digits.length > 1) formatted += '(' + digits.slice(1, 4);
    if (digits.length >= 4) formatted += ')';
    if (digits.length > 4) formatted += digits.slice(4, 7);
    if (digits.length > 7) formatted += '-' + digits.slice(7, 9);
    if (digits.length > 9) formatted += '-' + digits.slice(9, 11);
    this.value = formatted;
});
</script>
</body>
</html>
