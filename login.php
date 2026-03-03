<?php
require_once 'config.php';
require_once 'functions.php';

if (isAuthenticated()) {
    header('Location: /');
    exit;
}

$page_title = 'Вход';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    $stmt = $db->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_name'] = $user['full_name'];
        $_SESSION['message'] = "Добро пожаловать, {$user['full_name']}!";
        header('Location: /');
        exit;
    } else {
        $error = "Неверный email или пароль";
    }
}

ob_start();
?>

<div class="auth-container">
    <div class="auth-header">
        <h1>MONOCHROME</h1>
        <p>Вход в аккаунт</p>
    </div>
    
    <?php if (isset($error)): ?>
        <div class="error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST">
        <div class="form-group">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-input" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>" required>
        </div>
        <div class="form-group">
            <label class="form-label">Пароль</label>
            <input type="password" name="password" class="form-input" required>
        </div>
        <button type="submit" class="btn">Войти</button>
    </form>
    
    <div class="auth-footer">
        Нет аккаунта? <a href="/register.php">Зарегистрироваться</a>
    </div>
</div>

<?php
$content = ob_get_clean();
include 'includes/header.php';
echo $content;
include 'includes/footer.php';
?>