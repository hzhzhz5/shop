<?php
require_once "../config/database.php";
require_once "../includes/functions.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$errors = [];
$email = "";

$loginMode = trim($_GET['role'] ?? ($_POST['role'] ?? ""));
$redirect = trim($_GET['redirect'] ?? ($_POST['redirect'] ?? ""));

if ($loginMode !== "admin") {
    $loginMode = "customer";
}

if (!empty($_SESSION['admin']) && $_SESSION['admin']['role'] === 'admin') {
    header("Location: /BT3/admin/dashboard.php");
    exit;
}

if (!empty($_SESSION['user']) && $_SESSION['user']['role'] === 'customer' && $loginMode !== "admin") {
    header("Location: /BT3/index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? "");
    $password = trim($_POST['password'] ?? "");

    if ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email không hợp lệ.";
    }

    if ($password === "") {
        $errors[] = "Vui lòng nhập mật khẩu.";
    }

    if (empty($errors)) {
        $sql = "
            SELECT id, full_name, email, password, phone, role, status
            FROM users
            WHERE email = ?
            LIMIT 1
        ";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if (!$result || $result->num_rows === 0) {
            $errors[] = "Tài khoản không tồn tại.";
        } else {
            $user = $result->fetch_assoc();

            if ((int)$user['status'] !== 1) {
                $errors[] = "Tài khoản đã bị khóa.";
            } elseif (!password_verify($password, $user['password'])) {
                $errors[] = "Mật khẩu không đúng.";
            } elseif ($loginMode === "admin" && $user['role'] !== "admin") {
                $errors[] = "Tài khoản này không có quyền quản trị.";
            } else {
                if ($user['role'] === "admin") {
                    unset($_SESSION['user']);

                    $_SESSION['admin'] = [
                        "id" => (int)$user['id'],
                        "full_name" => $user['full_name'],
                        "email" => $user['email'],
                        "role" => $user['role']
                    ];

                    if ($redirect === "" || strpos($redirect, "/BT3/admin/") !== 0) {
                        $redirect = "/BT3/admin/dashboard.php";
                    }

                    header("Location: " . $redirect);
                    exit;
                }

                if ($user['role'] === "customer") {
                    unset($_SESSION['admin']);

                    $_SESSION['user'] = [
                        "id" => (int)$user['id'],
                        "full_name" => $user['full_name'],
                        "email" => $user['email'],
                        "phone" => $user['phone'] ?? "",
                        "role" => $user['role']
                    ];

                    if (
                        $redirect === "" ||
                        strpos($redirect, "/BT3/") !== 0 ||
                        strpos($redirect, "/BT3/admin/") === 0
                    ) {
                        $redirect = "/BT3/index.php";
                    }

                    header("Location: " . $redirect);
                    exit;
                }

                $errors[] = "Vai trò tài khoản không hợp lệ.";
            }
        }
    }
}

require_once "../includes/header.php";
require_once "../includes/navbar.php";
?>

<section class="py-5 bg-light">
    <div class="container">
        <div class="auth-box mx-auto">
            <?php if ($loginMode === "admin"): ?>
                <h1 class="section-title text-start mb-4">ĐĂNG NHẬP ADMIN</h1>
                <p class="text-muted mb-4">
                    Đăng nhập bằng tài khoản quản trị để vào trang quản lý hệ thống.
                </p>
            <?php else: ?>
                <h1 class="section-title text-start mb-4">ĐĂNG NHẬP</h1>
                <p class="text-muted mb-4">
                    Đăng nhập để mua hàng, thanh toán và theo dõi đơn hàng của bạn.
                </p>
            <?php endif; ?>

            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger rounded-0">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?= e($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="role" value="<?= e($loginMode); ?>">
                <input type="hidden" name="redirect" value="<?= e($redirect); ?>">

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="form-control rounded-0"
                        value="<?= e($email); ?>"
                        required
                    >
                </div>

                <div class="mb-4">
                    <label class="form-label">Mật khẩu</label>
                    <input
                        type="password"
                        name="password"
                        class="form-control rounded-0"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-dark rounded-0 w-100 py-3">
                    <?php if ($loginMode === "admin"): ?>
                        ĐĂNG NHẬP ADMIN
                    <?php else: ?>
                        ĐĂNG NHẬP
                    <?php endif; ?>
                </button>

                <?php if ($loginMode !== "admin"): ?>
                    <div class="text-center mt-3">
                        <span class="text-muted">Chưa có tài khoản?</span>
                        <a href="/BT3/auth/register.php" class="text-dark fw-bold">
                            Đăng ký ngay
                        </a>
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>
</section>

<?php require_once "../includes/footer.php"; ?>