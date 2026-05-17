<?php
// File: khachthue_user/hopdong_view.php
session_start();

// 1. Kiểm tra quyền bảo mật hệ thống tài khoản khách thuê
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Người dùng') {
    header("Location: ../auth/login.php");
    exit();
}

// Chống lưu bộ nhớ đệm để bảo mật thông tin hợp đồng sau khi đăng xuất
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once '../config/database.php';

// 2. Lấy tên khách thuê dựa trên tài khoản đang đăng nhập trong Session hiện tại
$ho_ten_login = mysqli_real_escape_string($conn, $_SESSION['ho_ten']);

// 3. Truy vấn đồng thời thông tin Khách thuê, Hợp đồng và Phòng trọ đang có hiệu lực
$query_contract = "SELECT kt.*, hd.id_hop_dong, hd.ngay_bat_dau, hd.ngay_ket_thuc, hd.tien_coc, hd.trang_thai as tt_hop_dong, pt.ten_phong, lp.gia_phong, lp.ten_loai_phong
                   FROM khach_thue kt
                   INNER JOIN hop_dong hd ON kt.id_khach = hd.id_khach
                   INNER JOIN phong_tro pt ON hd.id_phong = pt.id_phong
                   INNER JOIN loai_phong lp ON pt.id_loai_phong = lp.id_loai_phong
                   WHERE kt.ho_ten = '$ho_ten_login' AND hd.trang_thai = 'Hiệu lực' LIMIT 1";

$result_contract = mysqli_query($conn, $query_contract);
$thong_tin = mysqli_fetch_assoc($result_contract);
$has_contract = ($thong_tin) ? true : false;

// 4. Lấy thông tin của Admin đại diện (Bên A) từ bảng hệ thống tài khoản để hiển thị lên hợp đồng
$query_admin = "SELECT ho_ten, username FROM tai_quan WHERE quyen = 'Admin' ORDER BY id_tai_khoan ASC LIMIT 1";
$result_admin = mysqli_query($conn, $query_admin);
$admin_info = mysqli_fetch_assoc($result_admin);
$ten_admin = ($admin_info) ? $admin_info['ho_ten'] : "Trương Minh Dương";

$msg = '';
if (isset($_POST['btn_sign']) && $has_contract) {
    $msg = "🖋️ Xác nhận chữ ký điện tử: Hệ thống ghi nhận khách hàng <b>" . htmlspecialchars($thong_tin['ho_ten']) . "</b> đã đồng ý ký số và cam kết thực hiện các nghĩa vụ trong hợp đồng vào lúc " . date('H:i:s d/m/Y') . ".";
}

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4 d-print-none">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
            <div class="bg-primary text-white p-3 text-center">
                <i class="fa-solid fa-bars-staggered fa-2x mb-2"></i>
                <h6 class="mb-0 fw-bold">DANH MỤC CHỨC NĂNG</h6>
            </div>
            <div class="list-group list-group-flush p-2">
                <a href="index.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-chart-pie me-2"></i>Bảng điều khiển
                </a>
                <a href="hopdong_view.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5">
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
    </div>

    <div class="col-md-9">
        <div class="d-flex justify-content-between align-items-center mb-4 d-print-none">
            <h4 class="fw-bold text-dark mb-0"><i class="fa-solid fa-file-shield text-primary me-2"></i>Văn bản hợp đồng thuê trọ</h4>
            <?php if ($has_contract): ?>
                <button onclick="window.print();" class="btn btn-outline-primary btn-sm px-3 rounded-pill fw-bold shadow-sm">
                    <i class="fa-solid fa-print me-1"></i> In hợp đồng / Xuất PDF
                </button>
            <?php endif; ?>
        </div>

        <?php if(!empty($msg)): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 mb-3 d-print-none"><?php echo $msg; ?></div>
        <?php endif; ?>

        <?php if (!$has_contract): ?>
            <div class="alert alert-light border shadow-sm p-5 text-center rounded-3">
                <i class="fa-solid fa-triangle-exclamation fa-2x text-warning mb-2"></i>
                <p class="mb-0 text-muted fw-semibold">Hiện tại tài khoản của bạn chưa được thiết lập vào bất kỳ hợp đồng thuê trọ nào có hiệu lực pháp lý.</p>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow rounded-3 p-5 bg-white mb-4">
                <div class="text-center mb-5">
                    <h5 class="fw-bold text-uppercase mb-1" style="letter-spacing: 1px;">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</h5>
                    <h6 class="fw-bold text-dark mb-0">Độc lập - Tự do - Hạnh phúc</h6>
                    <div class="mx-auto bg-dark opacity-25 my-3" style="width: 180px; height: 1px;"></div>
                    <h4 class="fw-bold text-primary mt-4" style="letter-spacing: 0.5px;">HỢP ĐỒNG THUÊ PHÒNG TRỌ</h4>
                    <span class="text-muted small">Mã số hồ sơ điện tử: <b>#HĐ-00<?php echo $thong_tin['id_hop_dong']; ?></b></span>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold text-uppercase text-primary border-bottom border-primary border-2 pb-2 mb-3">
                        <i class="fa-solid fa-user-tie me-2"></i>Bên A: Bên Cho Thuê (Chủ nhà)
                    </h6>
                    <div class="row g-2 px-2">
                        <div class="col-12 col-sm-6"><span class="text-muted small">Họ và tên chủ hộ:</span> <span class="fw-bold text-dark d-block"><?php echo htmlspecialchars($ten_admin); ?></span></div>
                        <div class="col-12 col-sm-6"><span class="text-muted small">Vai trò hệ thống:</span> <span class="text-dark d-block">Đại diện ban quản lý khu vận hành</span></div>
                        <div class="col-12"><span class="text-muted small">Địa chỉ cơ sở hạ tầng trọ:</span> <span class="text-dark d-block">Khu phố hành chính, Thái Hòa, Nghệ An, Việt Nam</span></div>
                    </div>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold text-uppercase text-primary border-bottom border-primary border-2 pb-2 mb-3">
                        <i class="fa-solid fa-user-large me-2"></i>Bên B: Bên Thuê Phòng (Khách hàng)
                    </h6>
                    <div class="row g-3 px-2">
                        <div class="col-12 col-sm-6"><span class="text-muted small">Họ và tên người thuê:</span> <span class="fw-bold text-dark d-block"><?php echo htmlspecialchars($thong_tin['ho_ten']); ?></span></div>
                        <div class="col-12 col-sm-6"><span class="text-muted small">Mã căn cước (CCCD):</span> <span class="text-dark d-block font-monospace"><?php echo htmlspecialchars($thong_tin['cccd']); ?></span></div>
                        <div class="col-12 col-sm-6"><span class="text-muted small">Số điện thoại liên lạc:</span> <span class="text-dark d-block"><?php echo htmlspecialchars($thong_tin['so_dien_thoai']); ?></span></div>
                        <div class="col-12 col-sm-6"><span class="text-muted small">Quê quan thường trú:</span> <span class="text-dark d-block"><?php echo htmlspecialchars($thong_tin['que_quan']); ?></span></div>
                    </div>
                </div>

                <div class="mb-4">
                    <h6 class="fw-bold text-uppercase text-primary border-bottom border-primary border-2 pb-2 mb-3">
                        <i class="fa-solid fa-gavel me-2"></i>Điều khoản thỏa thuận và Chi phí vận hành
                    </h6>
                    <div class="row g-2 mb-3 text-center text-sm-start">
                        <div class="col-sm-6"><div class="p-3 bg-light border rounded-3 small">Vị trí phòng ở: <b class="text-primary d-block mt-1"><?php echo htmlspecialchars($thong_tin['ten_phong']); ?> (<?php echo htmlspecialchars($thong_tin['ten_loai_phong']); ?>)</b></div></div>
                        <div class="col-sm-6"><div class="p-3 bg-light border rounded-3 small">Đơn giá thuê hàng tháng: <b class="text-danger d-block mt-1"><?php echo number_format($thong_tin['gia_phong'], 0, ',', '.'); ?> VNĐ / tháng</b></div></div>
                        <div class="col-sm-6"><div class="p-3 bg-light border rounded-3 small">Số tiền đặt cọc phòng: <b class="text-success d-block mt-1"><?php echo number_format($thong_tin['tien_coc'], 0, ',', '.'); ?> VNĐ</b></div></div>
                        <div class="col-sm-6"><div class="p-3 bg-light border rounded-3 small">Thời hạn hiệu lực hợp đồng: <span class="text-dark d-block mt-1">Từ <b><?php echo date('d/m/Y', strtotime($thong_tin['ngay_bat_dau'])); ?></b> đến <b><?php echo date('d/m/Y', strtotime($thong_tin['ngay_ket_thuc'])); ?></b></span></div></div>
                    </div>
                    
                    <div class="p-3 bg-light rounded-3 text-secondary style-small" style="font-size: 13px; line-height: 1.6;">
                        <p class="mb-1"><b>Trách nhiệm Bên B:</b> Thanh toán đầy đủ tiền phòng và các khoản dịch vụ phát sinh (Điện, nước) từ ngày 01 đến ngày 05 hàng tháng. Chấp hành nghiêm chỉnh quy định về an ninh trật tự công cộng, không gây ồn ào ảnh hưởng tới các thành viên khác trong khu trọ sau 23h00.</p>
                        <p class="mb-0"><b>Quy định hoàn cọc:</b> Bên B phải ở tối thiểu hết thời hạn hợp đồng đã cam kết. Trong trường hợp có nhu cầu chuyển đi trước thời hạn, cần thông báo bằng văn bản cho Bên A trước ít nhất 30 ngày, nếu không sẽ không được hoàn trả lại tiền đặt cọc.</p>
                    </div>
                </div>

                <div class="border-top pt-4 mt-5">
                    <div class="row text-center">
                        <div class="col-6">
                            <span class="small text-muted d-block mb-4"><b>ĐẠI DIỆN BÊN A (CHỦ NHÀ)</b></span>
                            <div class="text-success fw-bold py-2"><i class="fa-solid fa-stamp fa-lg"></i> BAN QUẢN TRỊ ĐÃ KÝ</div>
                            <small class="text-secondary font-monospace" style="font-size: 12px;"><?php echo htmlspecialchars($ten_admin); ?></small>
                        </div>
                        <div class="col-6">
                            <span class="small text-muted d-block mb-3"><b>ĐẠI DIỆN BÊN B (KHÁCH THUÊ)</b></span>
                            <form action="" method="POST" class="d-print-none">
                                <button type="submit" name="btn_sign" class="btn btn-sm btn-success rounded-pill fw-bold px-4 py-2 shadow-sm">
                                    <i class="fa-solid fa-signature me-1"></i> Xác nhận Ký số điện tử
                                </button>
                            </form>
                            
                            <div class="d-none d-print-block text-primary fw-bold small py-2">
                                <i class="fa-solid fa-pen-nib"></i> Khách hàng đã ký duyệt xác thực trực tuyến
                            </div>
                            <small class="text-secondary d-block mt-2 font-weight-bold" style="font-size: 12px;">
                                <?php echo htmlspecialchars($thong_tin['ho_ten']); ?>
                            </small>
                        </div>
                    </div>
                </div>

            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>