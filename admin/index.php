<?php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
require_once '../config/database.php';

// Thực hiện các câu lệnh đếm số liệu thống kê nhanh
$count_phong = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM phong_tro WHERE trang_thai = 'Trống'"));
$count_khach = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM khach_thue"));
$count_no    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM hoa_don WHERE trang_thai_thanh_toan = 'Chưa thanh toán'"));
$count_fb    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM phan_hoi_gop_y WHERE trang_thai = 'Chưa xử lý'"));

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
            <div class="bg-dark text-white p-3 text-center">
                <i class="fa-solid fa-user-gear fa-2x mb-2"></i>
                <h6 class="mb-0 fw-bold">QUẢN TRỊ VIÊN</h6>
            </div>
            <div class="list-group list-group-flush p-2">
                <a href="index.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-gauge me-2"></i>Trang tổng quan
                </a>
                <a href="phongtro.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-door-open me-2"></i>Quản lý phòng trọ
                </a>
                <a href="khachthue.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-users me-2"></i>Quản lý khách thuê
                </a>
                <a href="hopdong.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-signature me-2"></i>Quản lý hợp đồng
                </a>
                <a href="hoadon.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>Quản lý hóa đơn
                </a>
                <a href="phanhoiadmin.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-envelope-open-text me-2"></i>Xử lý phản hồi 
                    <?php if($count_fb['total'] > 0): ?>
                        <span class="badge bg-danger rounded-pill float-end mt-1"><?php echo $count_fb['total']; ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h3 class="fw-bold text-dark mb-4">Hệ thống quản trị khu trọ</h3>
        
        <div class="row g-3">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-primary border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block mb-1">Phòng còn trống</span>
                            <h3 class="fw-bold text-primary mb-0"><?php echo $count_phong['total']; ?></h3>
                        </div>
                        <div class="bg-primary-subtle p-3 rounded-circle text-primary"><i class="fa-solid fa-house"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-success border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block mb-1">Tổng số khách</span>
                            <h3 class="fw-bold text-success mb-0"><?php echo $count_khach['total']; ?></h3>
                        </div>
                        <div class="bg-success-subtle p-3 rounded-circle text-success"><i class="fa-solid fa-users"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-danger border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block mb-1">Hóa đơn nợ tiền</span>
                            <h3 class="fw-bold text-danger mb-0"><?php echo $count_no['total']; ?></h3>
                        </div>
                        <div class="bg-danger-subtle p-3 rounded-circle text-danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-warning border-4">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block mb-1">Yêu cầu báo lỗi</span>
                            <h3 class="fw-bold text-warning mb-0"><?php echo $count_fb['total']; ?></h3>
                        </div>
                        <div class="bg-warning-subtle p-3 rounded-circle text-warning"><i class="fa-solid fa-comment-dots"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3 p-4 bg-white mt-4">
            <h5 class="fw-bold text-dark mb-2">👋 Chào mừng Quản trị viên trở lại!</h5>
            <p class="text-muted mb-0 small">Sử dụng thanh danh mục bên trái để thực hiện các nghiệp vụ quản lý phòng ở, cập nhật hợp đồng điện tử, tính toán chỉ số tiêu thụ điện nước và tiếp nhận phản hồi từ khách thuê.</p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>