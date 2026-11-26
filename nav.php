<?php
$activePage = $activePage ?? '';
$isLoggedIn = !empty($_SESSION['user_id']);
$isAdmin    = ($isLoggedIn && ($_SESSION['user_role'] ?? '') === 'admin');
$userFio    = $_SESSION['user_fio'] ?? '';
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center gap-2 fw-semibold" href="index.php">
            <img src="images/logo.jpg" alt="Логотип Корочки.есть">
            <span>Корочки.есть</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNavbar" aria-controls="mainNavbar" aria-expanded="false" aria-label="Меню">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNavbar">
            <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-1">
                <li class="nav-item">
                    <a class="nav-link <?= $activePage === 'index' ? 'active' : '' ?>" href="index.php">Главная</a>
                </li>
                <?php if (!$isLoggedIn): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'registration' ? 'active' : '' ?>" href="registration.php">Регистрация</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'login' ? 'active' : '' ?>" href="login.php">Авторизация</a>
                    </li>
                <?php elseif ($isAdmin): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'admin' ? 'active' : '' ?>" href="admin.php">Панель администратора</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-warning" href="logout.php">Выход (Администратор)</a>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'orders' ? 'active' : '' ?>" href="orders.php">Мои заявки</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= $activePage === 'create_order' ? 'active' : '' ?>" href="create_order.php">Записаться на курс</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-light opacity-75" href="logout.php">Выход (<?= e($userFio) ?>)</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>
