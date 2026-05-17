<?php
// File: admin/hoadon.php
session_start();

// 1. Kiểm tra quyền bảo mật hệ thống Admin
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Chống lưu bộ nhớ đệm
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once '../config/database.php';

$error = '';
$success = '';

// --- CHỨC NĂNG 1: XỬ LÝ CẬP NHẬT TRẠNG THÁI THANH TOÁN (THU TIỀN) ---
if (isset($_GET['action']) && $_GET['action'] == 'pay' && isset($_GET['id'])) {
    $id_hd = (int)$_GET['id'];
    if (mysqli_query($conn, "UPDATE hoa_don SET trang_thai_thanh_toan = 'Đã thanh toán' WHERE id_hoa_don = $id_hd")) {
        $success = "Cập nhật trạng thái đóng tiền hóa đơn thành công!";
    } else {
        $error = "Lỗi cập nhật hệ thống: " . mysqli_error($conn);
    }
}

// --- CHỨC NĂNG 2: XỬ LÝ TẠO HÓA ĐƠN MỚI & TỰ ĐỘNG TÍNH TIỀN ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_create_bill'])) {
    $id_hop_dong = (int)$_POST['id_hop_dong'];
    $thang_nam = mysqli_real_escape_string($conn, trim($_POST['thang_nam'])); // Định dạng YYYY-MM
    
    $sd_cu = (int)$_POST['so_dien_cu'];
    $sd_moi = (int)$_POST['so_dien_moi'];
    $sn_cu = (int)$_POST['so_nuoc_cu'];
    $sn_moi = (int)$_POST['so_nuoc_moi'];

    if ($id_hop_dong == 0 || empty($thang_nam) || $sd_moi < $sd_cu || $sn_moi < $sn_cu) {
        $error = "Vui lòng điền đúng và đầy đủ thông tin! Số mới phải lớn hơn hoặc bằng số cũ.";
    } else {
        // Lấy giá tiền phòng cố định từ hợp đồng và loại phòng để tính toán
        $q_hd = mysqli_query($conn, "SELECT hd.*, lp.gia_phong FROM hop_dong hd 
                                     INNER JOIN phong_tro pt ON hd.id_phong = pt.id_phong
                                     INNER JOIN loai_phong lp ON pt.id_loai_phong = lp.id_loai_phong
                                     WHERE hd.id_hop_dong = $id_hop_dong LIMIT 1");
        $hd_info = mysqli_fetch_assoc($q_hd);

        if ($hd_info) {
            $tien_phong = $hd_info['gia_phong'];
            
            // Tính tiền điện và nước phát sinh theo đơn giá cố định
            $tien_dien = ($sd_moi - $sd_cu) * 3500;
            $tien_nuoc = ($sn_moi - $sn_cu) * 15000;
            $tong_tien = $tien_phong + $tien_dien + $tien_nuoc;

            // 2.1. Chèn vào bảng chính hoa_don
            $sql_bill = "INSERT INTO hoa_don (id_hop_dong, thang_nam, tien_phong, tong_tien, trang_thai_thanh_toan) 
                         VALUES ($id_hop_dong, '$thang_nam', $tien_phong, $tong_tien, 'Chưa thanh toán')";
            
            if (mysqli_query($conn, $sql_bill)) {
                $id_hoa_don_vừa_tao = mysqli_insert_id($conn);

                // 2.2. Chèn chi tiết chỉ số ĐIỆN (id_dich_vu = 1) vào bảng chi_tiet_hoa_don
                mysqli_query($conn, "INSERT INTO chi_tiet_hoa_don (id_hoa_don, id_dich_vu, so_cu, so_moi, thanh_tien) 
                                     VALUES ($id_hoa_don_vừa_tao, 1, $sd_cu, $sd_moi, $tien_dien)");

                // 2.3. Chèn chi tiết chỉ số NƯỚC (id_dich_vu = 2) vào bảng chi_tiet_hoa_don
                mysqli_query($conn, "INSERT INTO chi_tiet_hoa_don (id_hoa_don, id_dich_vu, so_cu, so_moi, thanh_tien) 
                                     VALUES ($id_hoa_don_vừa_tao, 2, $sn_cu, $sn_moi, $tien_nuoc)");

                $success = "Tính toán và phát hành hóa đơn chu kỳ $thang_nam thành công!";
            } else {
                $error = "Lỗi hệ thống: Không thể tạo hóa đơn. " . mysqli_error($conn);
            }
        }
    }
}

// --- CHỨC NĂNG 3: TRUY VẤN LẤY DỮ LIỆU ĐỂ ĐỔ LÊN GIAO DIỆN ---
// Lấy danh sách hợp đồng đang có HIỆU LỰC để hiển thị ở mục chọn phòng nhập số điện nước
$r_hop_dong_act = mysqli_query($conn, "SELECT hd.id_hop_dong, pt.ten_phong, kt.ho_ten FROM hop_dong hd
                                       INNER JOIN phong_tro pt ON hd.id_phong = pt.id_phong
                                       INNER JOIN khach_thue kt ON hd.id_khach = kt.id_khach
                                       WHERE hd.trang_thai = 'Hiệu lực' ORDER BY pt.ten_phong ASC");

// Lấy danh sách lịch sử hóa đơn để hiển thị lên bảng bên phải
$query_list = "SELECT hd.*, pt.ten_phong, kt.ho_ten 
               FROM hoa_don hd
               INNER JOIN hop_dong hdo ON hd.id_hop_dong = hdo.id_hop_dong
               INNER JOIN phong_tro pt ON hdo.id_phong = pt.id_phong
               INNER JOIN khach_thue kt ON hdo.id_khach = kt.id_khach
               ORDER BY hd.thang_nam DESC, pt.ten_phong ASC";
$result_list = mysqli_query($conn, $query_list);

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
                <a href="index.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-gauge me-2"></i>Trang tổng quan</a>
                <a href="phongtro.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-door-open me-2"></i>Quản lý phòng trọ</a>
                <a href="khachthue.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-users me-2"></i>Quản lý khách thuê</a>
                <a href="hopdong.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-signature me-2"></i>Quản lý hợp đồng</a>
                <a href="hoadon.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Quản lý hóa đơn</a>
                <a href="phanhoiadmin.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-envelope-open-text me-2"></i>Xử lý phản hồi</a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i>Quản lý Chỉ số Điện nước & Hóa đơn</h4>
        
        <?php if(!empty($error)): ?><div class="alert alert-danger py-2 small"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success py-2 small"><?php echo $success; ?></div><?php endif; ?>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <h6 class="fw-bold mb-3 text-secondary"><i class="fa-solid fa-calculator text-success me-1"></i>Chốt số điện nước</h6>
                    <form action="hoadon.php" method="POST">
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Chọn hợp đồng phòng ở:</label>
                            <select name="id_hop_dong" class="form-select form-select-sm" required>
                                <option value="">-- Chọn phòng chốt số --</option>
                                <?php while($hd = mysqli_fetch_assoc($r_hop_dong_act)): ?>
                                    <option value="<?php echo $hd['id_hop_dong']; ?>">
                                        <?php echo htmlspecialchars($hd['ten_phong']); ?> - Khách: <?php echo htmlspecialchars($hd['ho_ten']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold">Kỳ hóa đơn (Tháng/Năm):</label>
                            <input type="month" name="thang_nam" class="form-control form-control-sm" value="<?php echo date('Y-m'); ?>" required>
                        </div>

                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label style-small fw-bold" style="font-size:12px;">Số ĐIỆN cũ:</label>
                                <input type="number" name="so_dien_cu" class="form-control form-control-sm" min="0" placeholder="0" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label style-small fw-bold" style="font-size:12px;">Số ĐIỆN mới:</label>
                                <input type="number" name="so_dien_moi" class="form-control form-control-sm" min="0" placeholder="0" required>
                            </div>
                        </div>

                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label class="form-label style-small fw-bold" style="font-size:12px;">Số NƯỚC cũ:</label>
                                <input type="number" name="so_nuoc_cu" class="form-control form-control-sm" min="0" placeholder="0" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label style-small fw-bold" style="font-size:12px;">Số NƯỚC mới:</label>
                                <input type="number" name="so_nuoc_moi" class="form-control form-control-sm" min="0" placeholder="0" required>
                            </div>
                        </div>

                        <button type="submit" name="btn_create_bill" class="btn btn-sm btn-success w-100 rounded-pill fw-bold shadow-sm">
                            <i class="fa-solid fa-receipt me-1"></i> Tính và xuất hóa đơn
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Kỳ Tháng</th>
                                    <th>Phòng</th>
                                    <th>Tên Khách thuê</th>
                                    <th>Tổng tiền thu</th>
                                    <th>Tình trạng</th>
                                    <th class="text-center">Thu tiền</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($result_list) == 0): ?>
                                    <tr><td colspan="6" class="text-center text-muted py-4 small">Chưa có hóa đơn nào được kê khai trên hệ thống.</td></tr>
                                <?php else: ?>
                                    <?php while ($row = mysqli_fetch_assoc($result_list)): ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo htmlspecialchars($row['thang_nam']); ?></td>
                                            <td class="text-primary fw-bold"><?php echo htmlspecialchars($row['ten_phong']); ?></td>
                                            <td><?php echo htmlspecialchars($row['ho_ten']); ?></td>
                                            <td class="fw-bold text-danger"><?php echo number_format($row['tong_tien'], 0, ',', '.'); ?>đ</td>
                                            <td>
                                                <?php echo ($row['trang_thai_thanh_toan'] == 'Đã thanh toán') 
                                                    ? '<span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Đã nộp đủ</span>' 
                                                    : '<span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill">Còn nợ</span>'; ?>
                                            </td>
                                            <td class="text-center text-nowrap">
                                                <?php if ($row['trang_thai_thanh_toan'] == 'Chưa thanh toán'): ?>
                                                    <a href="hoadon.php?action=pay&id=<?php echo $row['id_hoa_don']; ?>" class="btn btn-xs btn-success btn-sm rounded-pill px-2.5 fw-bold" onclick="return confirm('Xác nhận thu tiền mặt trực tiếp cho hóa đơn này?');">
                                                        <i class="fa-solid fa-cash-register me-1"></i>Thu ngay
                                                    </a>
                                                <?php else: ?>
                                                    <span class="text-muted small"><i class="fa-solid fa-circle-check text-success"></i> Hoàn tất</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>