<?php
require_once __DIR__ . '/db.php';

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

    if (!preg_match('/^[A-Za-z0-9]{6,}$/', $login)) {
        $errors['login'] = 'Логин должен содержать не менее 6 символов (только латинские буквы и цифры).';
    }
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'Пароль должен содержать минимум 8 символов.';
    }
    if ($fio === '' || !preg_match('/^[А-Яа-яЁё\s]+$/u', $fio)) {
        $errors['fio'] = 'ФИО должно содержать только русские буквы и пробелы.';
    }
    if (!preg_match('/^8\(\d{3}\)\d{3}-\d{2}-\d{2}$/', $phone)) {
        $errors['phone'] = 'Введите телефон в формате 8(XXX)XXX-XX-XX.';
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
            $errors['login'] = 'Пользователь с таким логином уже существует.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'INSERT INTO users (login, password, fio, phone, email, role) VALUES (?, ?, ?, ?, ?, "user")'
            );
            $stmt->bind_param('sssss', $login, $hash, $fio, $phone, $email);
            if ($stmt->execute()) {
                $_SESSION['flash_success'] = 'Регистрация прошла успешно! Войдите в личный кабинет.';
                header('Location: login.php');
                exit;
            }
            $errors['general'] = 'Не удалось сохранить пользователя. Попробуйте ещё раз.';
            $stmt->close();
        }
        $check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Корочки.есть</title>
</head>
<body>
    <h1>Регистрация на портале «Корочки.есть»</h1>
    <?php if (!empty($errors['general'])): ?>
        <p style="color: red;"><?= e($errors['general']) ?></p>
    <?php endif; ?>
    <form method="post" action="registration.php" novalidate>
        <div>
            <label>Логин: <input type="text" name="login" value="<?= e($old['login']) ?>" required></label>
            <?php if (!empty($errors['login'])): ?><div style="color:red;"><?= e($errors['login']) ?></div><?php endif; ?>
        </div>
        <div>
            <label>Пароль: <input type="password" name="password" required></label>
            <?php if (!empty($errors['password'])): ?><div style="color:red;"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>
        <div>
            <label>ФИО: <input type="text" name="fio" value="<?= e($old['fio']) ?>" required></label>
            <?php if (!empty($errors['fio'])): ?><div style="color:red;"><?= e($errors['fio']) ?></div><?php endif; ?>
        </div>
        <div>
            <label>Телефон (8(XXX)XXX-XX-XX): <input type="tel" name="phone" value="<?= e($old['phone']) ?>" required></label>
            <?php if (!empty($errors['phone'])): ?><div style="color:red;"><?= e($errors['phone']) ?></div><?php endif; ?>
        </div>
        <div>
            <label>Email: <input type="email" name="email" value="<?= e($old['email']) ?>" required></label>
            <?php if (!empty($errors['email'])): ?><div style="color:red;"><?= e($errors['email']) ?></div><?php endif; ?>
        </div>
        <button type="submit">Создать пользователя</button>
    </form>
    <p>Уже есть аккаунт? <a href="login.php">Авторизация</a></p>
</body>
</html>
