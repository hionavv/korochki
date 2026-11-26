<?php
require_once __DIR__ . '/db.php';

$error = '';
$loginValue = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loginValue = trim($_POST['login'] ?? '');
    $password   = $_POST['password'] ?? '';

    if ($loginValue === '' || $password === '') {
        $error = 'Заполните поля логина и пароля.';
    } else {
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

            if ($user['role'] === 'admin') {
                header('Location: admin.php');
            } else {
                header('Location: orders.php');
            }
            exit;
        }
        $error = 'Неверный логин или пароль.';
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Авторизация — Корочки.есть</title>
</head>
<body>
    <h1>Авторизация</h1>
    <?php if ($error !== ''): ?>
        <p style="color: red;"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="login.php">
        <div>
            <label>Логин: <input type="text" name="login" value="<?= e($loginValue) ?>" required></label>
        </div>
        <div>
            <label>Пароль: <input type="password" name="password" required></label>
        </div>
        <button type="submit">Войти</button>
    </form>
    <p>Еще не зарегистрированы? <a href="registration.php">Регистрация</a></p>
</body>
</html>
