<?php
// File: auth/login.php
session_start();
require_once '../config/database.php'; // Gọi file kết nối mysqli ngắn gọn ở trên

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Lấy dữ liệu từ form và loại bỏ khoảng trắng thừa
    $username = mysqli_real_escape_string($conn, trim($_POST['username']));
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = 'Vui lòng nhập đầy đủ tài khoản và mật khẩu!';
    } else {
        // Mã hóa MD5 để so khớp với DB
        $password_md5 = md5($password);

        // Câu lệnh truy vấn kiểm tra tài khoản (Sử dụng MySQLi)
        $sql = "SELECT * FROM tai_quan WHERE username = '$username' AND password = '$password_md5' LIMIT 1";
        $result = mysqli_query($conn, $sql);

        if ($result && mysqli_num_rows($result) > 0) {
            $user = mysqli_fetch_assoc($result);

            // Đăng nhập thành công, lưu thông tin vào Session
            $_SESSION['id_tai_khoan'] = $user['id_tai_khoan'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['ho_ten']       = $user['ho_ten'];
            $_SESSION['quyen']        = $user['quyen'];

            // KIỂM TRA QUYỀN ĐỂ ĐIỀU HƯỚNG
            if ($user['quyen'] == 'Admin') {
                header("Location: ../admin/index.php");
            } else if ($user['quyen'] == 'Người dùng') {
                header("Location: ../khachthue_user/index.php");
            }
            exit();
        } else {
            $error = 'Tài khoản hoặc mật khẩu không chính xác!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập hệ thống</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .login-card { width: 100%; max-width: 400px; padding: 20px; border-radius: 10px; box-shadow: 0px 4px 10px rgba(0,0,0,0.1); background: #fff; }
    </style>
</head>
<body>

<div class="login-card">
    <h3 class="text-center text-primary mb-4">ĐĂNG NHẬP</h3>
    <p class="text-center text-muted small">Hệ thống Quản lý phòng trọ tương tác</p>

    <?php if(!empty($error)): ?>
        <div class="alert alert-danger py-2 small"><?php echo $error; ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <div class="mb-3">
            <label class="form-label">Tên đăng nhập</label>
            <input type="text" name="username" class="form-control" placeholder="admin hoặc duongtm" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Mật khẩu</label>
            <input type="password" name="password" class="form-control" placeholder="Mật khẩu là 123456" required>
        </div>
        <button type="submit" class="btn btn-primary w-100 mt-2">Đăng nhập</button>
    </form>
    
    <div class="mt-4 text-center text-muted" style="font-size: 11px;">
        <p class="mb-0"><b>Quyền Admin:</b> admin / 123456</p>
        <p class="mb-0"><b>Quyền Khách dùng:</b> duongtm / 123456</p>
    </div>
</div>

</body>
</html>