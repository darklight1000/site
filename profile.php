<?php
require_once 'config.php';
require_once 'functions.php';

if (!isAuthenticated()) {
    $_SESSION['error'] = 'Пожалуйста, войдите в аккаунт';
    header('Location: /login.php');
    exit;
}

$user = getUser($db, $_SESSION['user_id']);

// Обновление профиля
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);
    
    if (!empty($full_name)) {
        $stmt = $db->prepare("UPDATE users SET full_name = ?, phone = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $full_name, $phone, $address, $_SESSION['user_id']);
        
        if ($stmt->execute()) {
            $_SESSION['message'] = 'Профиль успешно обновлен';
            $_SESSION['user_name'] = $full_name;
        } else {
            $_SESSION['error'] = 'Ошибка при обновлении профиля';
        }
    } else {
        $_SESSION['error'] = 'Имя не может быть пустым';
    }
    
    header('Location: /profile.php');
    exit;
}

// Смена пароля
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
                
                if ($stmt->execute()) {
                    $_SESSION['message'] = 'Пароль успешно изменен';
                } else {
                    $_SESSION['error'] = 'Ошибка при изменении пароля';
                }
            } else {
                $_SESSION['error'] = 'Новый пароль должен быть не менее 6 символов';
            }
        } else {
            $_SESSION['error'] = 'Новые пароли не совпадают';
        }
    } else {
        $_SESSION['error'] = 'Текущий пароль введен неверно';
    }
    
    header('Location: /profile.php');
    exit;
}

$user_orders = getUserOrders($db, $_SESSION['user_id']);
$cart_count = getCartCount($db, $_SESSION['user_id']);
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>личный кабинет | MONOCHROME</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/profile.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <?php echo displayMessage(); ?>
    <?php echo displayError(); ?>

    <main class="profile-page">
        <div class="profile-container">
            <div class="profile-header">
                <h1>Личный кабинет</h1>
            </div>

            <div class="profile-grid">
                <aside class="profile-sidebar">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['full_name'] ?? 'U', 0, 1)); ?>
                    </div>
                    <div class="profile-name"><?php echo htmlspecialchars($user['full_name'] ?? 'Пользователь'); ?></div>
                    <div class="profile-email"><?php echo htmlspecialchars($user['email']); ?></div>
                    
                    <ul class="profile-menu">
                        <li><a href="#profile" class="active" onclick="showTab('profile')">Профиль</a></li>
                        <li><a href="#orders" onclick="showTab('orders')">Мои заказы</a></li>
                        <li><a href="#password" onclick="showTab('password')">Безопасность</a></li>
                    </ul>
                </aside>

                <div class="profile-content">
                    <!-- Профиль -->
                    <div id="profile-tab" class="tab active">
                        <h2>Редактирование профиля</h2>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label">Полное имя</label>
                                <input type="text" name="full_name" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['full_name'] ?? ''); ?>" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-input" value="<?php echo htmlspecialchars($user['email']); ?>" readonly disabled>
                                <small style="color: #737373; display: block; margin-top: 6px;">Email нельзя изменить</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Телефон</label>
                                <input type="tel" name="phone" class="form-input" 
                                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                       placeholder="+7 (999) 123-45-67">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Адрес доставки</label>
                                <textarea name="address" class="form-input" rows="4"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                            </div>
                            <button type="submit" name="update_profile" class="btn">Сохранить изменения</button>
                        </form>
                    </div>

                    <!-- Заказы -->
                    <div id="orders-tab" class="tab">
                        <h2>История заказов</h2>
                        
                        <?php if ($user_orders->num_rows > 0): ?>
                            <table class="orders-table">
                                <thead>
                                    <tr>
                                        <th>№ заказа</th>
                                        <th>Дата</th>
                                        <th>Сумма</th>
                                        <th>Статус</th>
                                        <th></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($order = $user_orders->fetch_assoc()): ?>
                                        <tr>
                                            <td data-label="№ заказа">#<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></td>
                                            <td data-label="Дата"><?php echo date('d.m.Y', strtotime($order['created_at'])); ?></td>
                                            <td data-label="Сумма"><?php echo formatPrice($order['total_amount']); ?> ₽</td>
                                            <td data-label="Статус">
                                                <span class="order-status <?php echo $order['status']; ?>">
                                                    <?php 
                                                    switch($order['status']) {
                                                        case 'pending': echo 'В обработке'; break;
                                                        case 'completed': echo 'Выполнен'; break;
                                                        case 'cancelled': echo 'Отменен'; break;
                                                        default: echo $order['status'];
                                                    }
                                                    ?>
                                                </span>
                                                <?php if ($order['status'] == 'pending'): ?>
                                                    <a href="/cancel-order.php?id=<?php echo $order['id']; ?>" 
                                                       class="btn-cancel" 
                                                       onclick="return confirm('Вы уверены, что хотите отменить заказ? Товары будут возвращены в наличие.');">
                                                        Отменить
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                            <td data-label="">
                                                <a href="/order-success.php?id=<?php echo $order['id']; ?>" class="order-link">Детали</a>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        <?php else: ?>
                            <div class="empty-state">
                                <p>У вас пока нет заказов</p>
                                <a href="/" class="btn">Перейти в магазин</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Безопасность -->
                    <div id="password-tab" class="tab">
                        <h2>Изменение пароля</h2>
                        
                        <form method="POST">
                            <div class="form-group">
                                <label class="form-label">Текущий пароль</label>
                                <input type="password" name="current_password" class="form-input" required>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Новый пароль</label>
                                <input type="password" name="new_password" class="form-input" required>
                                <small style="color: #737373; display: block; margin-top: 6px;">Минимум 6 символов</small>
                            </div>
                            <div class="form-group">
                                <label class="form-label">Подтверждение пароля</label>
                                <input type="password" name="confirm_password" class="form-input" required>
                            </div>
                            <button type="submit" name="change_password" class="btn">Изменить пароль</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php include 'includes/footer.php'; ?>

    <script>
        function showTab(tabName) {
            // Скрываем все табы
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Показываем выбранный таб
            document.getElementById(tabName + '-tab').classList.add('active');
            
            // Обновляем активное состояние меню
            document.querySelectorAll('.profile-menu a').forEach(link => {
                link.classList.remove('active');
            });
            
            event.currentTarget.classList.add('active');
        }

        // Активация таба по хэшу
        if (window.location.hash) {
            const hash = window.location.hash.substring(1);
            const link = document.querySelector(`.profile-menu a[href="#${hash}"]`);
            if (link) {
                link.click();
            }
        }
    </script>
</body>
</html>