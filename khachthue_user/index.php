<?php
// File: khachthue_user/index.php
session_start();

// Kiểm tra quyền Người dùng - Chống hack đường dẫn URL trái phép
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Người dùng') {
    header("Location: ../auth/login.php");
    exit();
}

// Chống lưu bộ nhớ đệm trình duyệt (Nhấn Back sau khi Đăng xuất cũng không xem lại được dữ liệu)
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once '../config/database.php';

// 1. Tìm thông tin khách và hợp đồng đang có "Hiệu lực" dựa vào Họ Tên session đăng nhập
$query_khach = "SELECT kt.*, hd.id_hop_dong, hd.ngay_bat_dau, hd.ngay_ket_thuc, hd.tien_coc, hd.trang_thai as tt_hop_dong, pt.ten_phong, lp.gia_phong 
                FROM khach_thue kt
                INNER JOIN hop_dong hd ON kt.id_khach = hd.id_khach
                INNER JOIN phong_tro pt ON hd.id_phong = pt.id_phong
                INNER JOIN loai_phong lp ON pt.id_loai_phong = lp.id_loai_phong
                WHERE kt.ho_ten = '" . mysqli_real_escape_string($conn, $_SESSION['ho_ten']) . "' AND hd.trang_thai = 'Hiệu lực' LIMIT 1";

$result_khach = mysqli_query($conn, $query_khach);
$thong_tin = mysqli_fetch_assoc($result_khach);

$has_contract = ($thong_tin) ? true : false;
$id_hop_dong = $has_contract ? $thong_tin['id_hop_dong'] : 0;

// 2. Truy vấn hóa đơn mới nhất gần đây của hợp đồng này
$hoa_don_moi = null;
if ($has_contract) {
    $query_hd = "SELECT * FROM hoa_don WHERE id_hop_dong = $id_hop_dong ORDER BY thang_nam DESC LIMIT 1";
    $result_hd = mysqli_query($conn, $query_hd);
    if ($result_hd && mysqli_num_rows($result_hd) > 0) {
        $hoa_don_moi = mysqli_fetch_assoc($result_hd);
    }
}

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
            <div class="bg-primary text-white p-3 text-center">
                <i class="fa-solid fa-bars-staggered fa-2x mb-2"></i>
                <h6 class="mb-0 fw-bold">DANH MỤC CHỨC NĂNG</h6>
            </div>
            <div class="list-group list-group-flush p-2">
                <a href="index.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-chart-pie me-2"></i>Bảng điều khiển
                </a>
                <a href="hopdong_view.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-contract me-2"></i>Thông tin hợp đồng
                </a>
                <a href="hoadon_list.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>Lịch sử hóa đơn
                </a>
                <a href="phanhoi.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-comment-dots me-2"></i>Gửi phản hồi y/c
                </a>
            </div>
        </div>
        
        <div class="card shadow-sm border-0 rounded-3 mt-4 p-3 bg-warning-subtle">
            <h6 class="fw-bold text-dark"><i class="fa-solid fa-bullhorn me-2 text-danger"></i>Thông báo từ chủ trọ</h6>
            <p class="small mb-1 text-secondary">👉 Hạn đóng tiền điện nước trước ngày 05 định kỳ hàng tháng.</p>
            <p class="small mb-0 text-secondary">👉 Giữ gìn vệ sinh chung, khóa cổng xe sau 23h00 tối.</p>
        </div>
    </div>

    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bold text-dark mb-0">Bảng điều khiển tổng quan</h3>
            <span class="badge bg-white text-secondary border px-3 py-2 rounded-pill shadow-sm small">
                <i class="fa-solid fa-calendar-days me-1 text-primary"></i> Hôm nay: <?php echo date('d/m/Y'); ?>
            </span>
        </div>

        <?php if (!$has_contract): ?>
            <div class="alert alert-info shadow-sm p-4 rounded-3 border-0">
                <div class="d-flex align-items-center">
                    <i class="fa-solid fa-circle-info fa-2x text-primary me-3"></i>
                    <div>
                        <h5 class="fw-bold mb-1">Chưa liên kết hồ sơ phòng ở</h5>
                        <p class="mb-0 text-muted">Hệ thống chưa thấy dữ liệu hợp đồng phòng trọ nào của bạn đang hoạt động. Vui lòng nhắn chủ hộ cập nhật thông tin!</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-primary border-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small d-block mb-1">Phòng đang thuê</span>
                                <h4 class="fw-bold text-primary mb-0"><?php echo htmlspecialchars($thong_tin['ten_phong']); ?></h4>
                            </div>
                            <div class="bg-primary-subtle p-3 rounded-circle text-primary"><i class="fa-solid fa-door-open fa-lg"></i></div>
                        </div>
                    </div>
                </div>
                
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-success border-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small d-block mb-1">Giá thuê cố định</span>
                                <h5 class="fw-bold text-success mb-0"><?php echo number_format($thong_tin['gia_phong'], 0, ',', '.'); ?>đ/th</h5>
                            </div>
                            <div class="bg-success-subtle p-3 rounded-circle text-success"><i class="fa-solid fa-money-bill-wave fa-lg"></i></div>
                        </div>
                    </div>
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                    <?php 
                    $color = 'secondary'; $status = 'Không có dữ liệu'; $total = 0;
                    if ($hoa_don_moi) {
                        $total = $hoa_don_moi['tong_tien'];
                        $color = ($hoa_don_moi['trang_thai_thanh_toan'] == 'Đã thanh toán') ? 'success' : 'danger';
                        $status = $hoa_don_moi['trang_thai_thanh_toan'];
                    }
                    ?>
                    <div class="card border-0 shadow-sm rounded-3 p-3 bg-white border-start border-<?php echo $color; ?> border-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="text-muted small d-block mb-1">Hóa đơn tháng gần nhất</span>
                                <h5 class="fw-bold text-dark mb-0"><?php echo number_format($total, 0, ',', '.'); ?>đ</h5>
                                <span class="badge bg-<?php echo $color; ?> mt-1 font-weight-normal small"><?php echo $status; ?></span>
                            </div>
                            <div class="bg-<?php echo $color; ?>-subtle p-3 rounded-circle text-<?php echo $color; ?>"><i class="fa-solid fa-file-invoice fa-lg"></i></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                <h5 class="fw-bold text-dark mb-3"><i class="fa-solid fa-receipt text-primary me-2"></i>Tình trạng công nợ hiện tại</h5>
                <?php if ($hoa_don_moi && $hoa_don_moi['trang_thai_thanh_toan'] == 'Chưa thanh toán'): ?>
                    <div class="alert alert-danger border-0 p-3 mb-0 rounded-3">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-circle-exclamation me-2"></i>Bạn có 01 hóa đơn chưa hoàn thành!</h6>
                        <p class="small text-muted mb-2">Hóa đơn tháng <b><?php echo $hoa_don_moi['thang_nam']; ?></b> tổng trị giá <b><?php echo number_format($hoa_don_moi['tong_tien'], 0, ',', '.'); ?>đ</b> đang chờ bạn thanh toán chi phí.</p>
                        <a href="hoadon_list.php" class="btn btn-danger btn-sm px-3 rounded-pill fw-bold"><i class="fa-solid fa-arrow-right-to-bracket me-1"></i>Xem bảng kê điện nước</a>
                    </div>
                <?php else: ?>
                    <div class="alert alert-success border-0 p-3 mb-0 rounded-3">
                        <h6 class="fw-bold mb-1"><i class="fa-solid fa-circle-check me-2"></i>Đã đóng đủ học phí / tiền phòng trọ!</h6>
                        <p class="small text-muted mb-0">Hệ thống ghi nhận bạn đã thanh toán sòng phẳng các khoản thu chu kỳ này. Không có khoản nợ tồn đọng.</p>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>