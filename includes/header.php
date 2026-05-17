<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hệ thống Quản lý Phòng trọ</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        body { background-color: #f4f6f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .navbar-custom { background: linear-gradient(135deg, #0d6efd 0%, #0a58ca 100%); padding: 12px 0; }
        .navbar-custom .navbar-brand { font-weight: 700; font-size: 1.25rem; letter-spacing: 0.5px; }
        .user-badge { background-color: rgba(255, 255, 255, 0.15); padding: 6px 14px; border-radius: 50px; font-size: 0.9rem; transition: all 0.3s; }
        .user-badge:hover { background-color: rgba(255, 255, 255, 0.25); }
        .dropdown-menu { border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.1); border-radius: 8px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm mb-4">
    <div class="container">
        <a class="navbar-brand" href="#">
            <i class="fa-solid fa-house-user me-2 animate__animated animate__fadeInLeft"></i>QL PHÒNG TRỌ
        </a>
        
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto align-items-center mt-3 mt-lg-0">
                <?php if(isset($_SESSION['ho_ten'])): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle text-white user-badge" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fa-solid fa-circle-user me-1"></i> 
                            <?php echo htmlspecialchars($_SESSION['ho_ten']); ?> 
                            <span class="badge <?php echo ($_SESSION['quyen'] == 'Admin') ? 'bg-danger' : 'bg-success'; ?> ms-1" style="font-size: 0.75rem;">
                                <?php echo htmlspecialchars($_SESSION['quyen']); ?>
                            </span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end mt-2" aria-labelledby="userDropdown">
                            <li>
                                <a class="dropdown-menu-item dropdown-item text-secondary py-2" href="#">
                                    <i class="fa-solid fa-gear me-2"></i>Cài đặt tài khoản
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a class="dropdown-item text-danger fw-bold py-2" href="../auth/logout.php">
                                    <i class="fa-solid fa-right-from-bracket me-2"></i>Đăng xuất
                                </a>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item">
                        <a href="../auth/login.php" class="btn btn-light btn-sm px-3 rounded-pill fw-bold"><i class="fa-solid fa-key me-1"></i> Đăng nhập</a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="container">