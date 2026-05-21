<?php
require_once "../config/database.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'customer') {
    header("Location: /BT3/index.php");
    exit;
}

$errors = [];
$fullName = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['full_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirmPassword = trim($_POST['confirm_password'] ?? '');

    if ($fullName === '') {
        $errors[] = 'Vui lòng nhập họ và tên.';
    }

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }

    if ($phone === '') {
        $errors[] = 'Vui lòng nhập số điện thoại.';
    }

    if (strlen($password) < 6) {
        $errors[] = 'Mật khẩu phải từ 6 ký tự trở lên.';
    }

    if ($password !== $confirmPassword) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }

    if (empty($errors)) {
        $checkSql = "SELECT id FROM users WHERE email = ? LIMIT 1";
        $checkStmt = $conn->prepare($checkSql);
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();

        if ($checkResult && $checkResult->num_rows > 0) {
            $errors[] = 'Email này đã tồn tại.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $insertSql = "
                INSERT INTO users (full_name, email, password, phone, role, status)
                VALUES (?, ?, ?, ?, 'customer', 1)
            ";
            $insertStmt = $conn->prepare($insertSql);
            $insertStmt->bind_param("ssss", $fullName, $email, $hashedPassword, $phone);

            if ($insertStmt->execute()) {
                $userId = $conn->insert_id;

                $_SESSION['user'] = [
                    'id' => $userId,
                    'full_name' => $fullName,
                    'email' => $email,
                    'role' => 'customer'
                ];

                header("Location: /BT3/index.php");
                exit;
            } else {
                $errors[] = 'Đăng ký thất bại. Vui lòng thử lại.';
            }
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/navbar.php";
?>

<section class="py-5">
    <div class="container">
        <div class="auth-box mx-auto">
            <h1 class="section-title text-start mb-4">ĐĂNG KÝ</h1>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Họ và tên</label>
                    <input type="text" name="full_name" class="form-control" value="<?= e($fullName); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($email); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Số điện thoại</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($phone); ?>" required>
                </div>

                <div class="mb-3">
                    <label class="form-label">Mật khẩu</label>
                    <input type="password" name="password" class="form-control" required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Xác nhận mật khẩu</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-dark rounded-0 w-100 py-3">ĐĂNG KÝ</button>
            </form>

            <p class="mt-3 mb-0">
                Đã có tài khoản?
                <a href="/BT3/auth/login.php">Đăng nhập</a>
            </p>
        </div>
    </div>
</section>

<?php require_once "../includes/footer.php"; ?>