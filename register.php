<?php
require_once 'config.php';
require_once 'functions.php';

if (isAuthenticated()) {
    header('Location: /');
    exit;
}

$page_title = 'Регистрация';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone'] ?? '');
    
    $errors = [];
    
    if ($password !== $confirm_password) {
        $errors[] = "Пароли не совпадают";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Пароль должен быть не менее 6 символов";
    }
    
    if (empty($errors)) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $stmt = $db->prepare("INSERT INTO users (email, password, role, full_name, phone) VALUES (?, ?, 'user', ?, ?)");
        $stmt->bind_param("ssss", $email, $hashed_password, $full_name, $phone);
        
        try {
            $stmt->execute();
            $_SESSION['message'] = "Регистрация успешна! Теперь вы можете войти.";
            header('Location: /login.php');
            exit;
        } catch (mysqli_sql_exception $e) {
            if ($e->getCode() == 1062) {
                $errors[] = "Пользователь с таким email уже существует";
            } else {
                $errors[] = "Ошибка регистрации. Пожалуйста, попробуйте позже";
            }
        }
    }
}

ob_start();
?>

<div class="auth-container">
    <div class="auth-header">
        <h1>MONOCHROME</h1>
        <p>Создание аккаунта</p>
    </div>
    
    <?php if (!empty($errors)): ?>
        <div class="errors-list">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li>• <?php echo $error; ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Полное имя *</label>
            <input type="text" name="full_name" class="form-input" value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Email *</label>
            <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Телефон</label>
            <input type="tel" name="phone" class="form-input" value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>" placeholder="+7 (999) 123-45-67">
        </div>
        <div class="form-group">
            <label class="form-label">Пароль *</label>
            <input type="password" name="password" class="form-input" required>
            <div class="password-hint">Минимум 6 символов</div>
        </div>
        <div class="form-group">
            <label class="form-label">Подтверждение пароля *</label>
            <input type="password" name="confirm_password" class="form-input" required>
        </div>
        <button type="submit" class="btn">Зарегистрироваться</button>
    </form>
    
    <div class="auth-footer">
        Уже есть аккаунт? <a href="/login.php">Войти</a>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'includes/header.php';
echo $content;
include 'includes/footer.php';
?>