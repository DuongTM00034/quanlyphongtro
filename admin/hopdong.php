<?php
// File: admin/hopdong.php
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

// --- CHỨC NĂNG 1: XỬ LÝ THANH LÝ HỢP ĐỒNG (CẬP NHẬT TRẠNG THÁI & GIẢI PHÓNG PHÒNG) ---
if (isset($_GET['action']) && $_GET['action'] == 'terminate' && isset($_GET['id'])) {
    $id_hd = (int)$_GET['id'];
    
    // Tìm id_phong của hợp đồng này trước khi thanh lý
    $q_find = mysqli_query($conn, "SELECT id_phong FROM hop_dong WHERE id_hop_dong = $id_hd LIMIT 1");
    $hd_data = mysqli_fetch_assoc($q_find);
    
    if ($hd_data) {
        $id_phong_trong = $hd_data['id_phong'];
        
        // Cập nhật trạng thái hợp đồng thành 'Đã thanh lý'
        mysqli_query($conn, "UPDATE hop_dong SET trang_thai = 'Đã thanh lý' WHERE id_hop_dong = $id_hd");
        
        // Cập nhật lại trạng thái phòng trọ thành 'Trống' để sẵn sàng cho người khác thuê
        mysqli_query($conn, "UPDATE phong_tro SET trang_thai = 'Trống' WHERE id_phong = $id_phong_trong");
        
        $success = "Thanh lý hợp đồng và giải phóng phòng thành công!";
    }
}

// --- CHỨC NĂNG 2: XỬ LÝ TẠO HỢP ĐỒNG MỚI (LẬP HỢP ĐỒNG ĐIỆN TỬ) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_create_contract'])) {
    $id_phong = (int)$_POST['id_phong'];
    $id_khach = (int)$_POST['id_khach'];
    $ngay_bat_dau = mysqli_real_escape_string($conn, $_POST['ngay_bat_dau']);
    $ngay_ket_thuc = mysqli_real_escape_string($conn, $_POST['ngay_ket_thuc']);
    $tien_coc = (float)$_POST['tien_coc'];

    if ($id_phong == 0 || $id_khach == 0 || empty($ngay_bat_dau) || empty($ngay_ket_thuc)) {
        $error = "Vui lòng điền đầy đủ các thông tin hợp đồng bắt buộc!";
    } else {
        // Chèn hợp đồng mới vào CSDL
        $sql_insert = "INSERT INTO hop_dong (id_phong, id_khach, ngay_bat_dau, ngay_ket_thuc, tien_coc, trang_thai) 
                       VALUES ($id_phong, $id_khach, '$ngay_bat_dau', '$ngay_ket_thuc', $tien_coc, 'Hiệu lực')";
        
        if (mysqli_query($conn, $sql_insert)) {
            // Cập nhật trạng thái phòng trọ sang 'Đã thuê' để không ai chọn trùng nữa
            mysqli_query($conn, "UPDATE phong_tro SET trang_thai = 'Đã thuê' WHERE id_phong = $id_phong");
            $success = "Lập hợp đồng thuê trọ điện tử mới thành công!";
        } else {
            $error = "Lỗi hệ thống: Không thể khởi tạo hợp đồng. " . mysqli_error($conn);
        }
    }
}

// --- CHỨC NĂNG 3: TRUY VẤN LẤY DỮ LIỆU ĐỂ HIỂN THỊ ---
// Lấy danh sách phòng đang TRỐNG để cho vào form chọn lập hợp đồng
$r_phong_trong = mysqli_query($conn, "SELECT id_phong, ten_phong FROM phong_tro WHERE trang_thai = 'Trống' ORDER BY ten_phong ASC");

// Lấy danh sách khách thuê để chọn người làm hợp đồng
$r_khach_thue = mysqli_query($conn, "SELECT id_khach, ho_ten FROM khach_thue ORDER BY ho_ten ASC");

// Lấy danh sách tất cả các hợp đồng hiện có trong hệ thống
$query_list = "SELECT hd.*, pt.ten_phong, kt.ho_ten 
               FROM hop_dong hd
               LEFT JOIN phong_tro pt ON hd.id_phong = pt.id_phong
               LEFT JOIN khach_thue kt ON hd.id_khach = kt.id_khach
               ORDER BY hd.trang_thai ASC, hd.id_hop_dong DESC";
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
                <a href="hopdong.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-signature me-2"></i>Quản lý hợp đồng</a>
                <a href="hoadon.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Quản lý hóa đơn</a>
                <a href="phanhoiadmin.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-envelope-open-text me-2"></i>Xử lý phản hồi</a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-file-contract text-primary me-2"></i>Quản lý Hợp đồng Thuê trọ Điện tử</h4>
        
        <?php if(!empty($error)): ?><div class="alert alert-danger py-2 small"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success py-2 small"><?php echo $success; ?></div><?php endif; ?>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <h6 class="fw-bold mb-3 text-secondary"><i class="fa-solid fa-file-circle-plus text-primary me-1"></i>Lập hợp đồng mới</h6>
                    <form action="hopdong.php" method="POST">
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Chọn phòng trống:</label>
                            <select name="id_phong" class="form-select form-select-sm" required>
                                <option value="">-- Chọn phòng trọ --</option>
                                <?php while($pt = mysqli_fetch_assoc($r_phong_trong)): ?>
                                    <option value="<?php echo $pt['id_phong']; ?>"><?php echo htmlspecialchars($pt['ten_phong']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold">Chọn khách hàng thuê:</label>
                            <select name="id_khach" class="form-select form-select-sm" required>
                                <option value="">-- Chọn khách thuê --</option>
                                <?php while($kt = mysqli_fetch_assoc($r_khach_thue)): ?>
                                    <option value="<?php echo $kt['id_khach']; ?>"><?php echo htmlspecialchars($kt['ho_ten']); ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold">Ngày bắt đầu thuê:</label>
                            <input type="date" name="ngay_bat_dau" class="form-control form-control-sm" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-bold">Ngày hết hạn hợp đồng:</label>
                            <input type="date" name="ngay_ket_thuc" class="form-control form-control-sm" required>
                        </div>

                        <div class="mb-3">
                            <label class="form-label small fw-bold">Số tiền đặt cọc (VNĐ):</label>
                            <input type="number" name="tien_coc" class="form-control form-control-sm" placeholder="Ví dụ: 2000000" min="0" required>
                        </div>

                        <button type="submit" name="btn_create_contract" class="btn btn-sm btn-primary w-100 rounded-pill fw-bold shadow-sm">
                            <i class="fa-solid fa-signature me-1"></i> Kích hoạt hợp đồng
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
                                    <th>Mã HĐ</th>
                                    <th>Vị trí phòng</th>
                                    <th>Khách đứng tên</th>
                                    <th>Thời hạn hợp đồng</th>
                                    <th>Tiền cọc</th>
                                    <th>Trạng thái</th>
                                    <th class="text-center">Xử lý</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($result_list)): ?>
                                    <tr>
                                        <td class="fw-bold text-secondary">#HĐ-00<?php echo $row['id_hop_dong']; ?></td>
                                        <td class="fw-bold text-primary"><?php echo htmlspecialchars($row['ten_phong'] ?? 'Đã xóa/Giải phóng'); ?></td>
                                        <td class="fw-semibold text-dark"><?php echo htmlspecialchars($row['ho_ten'] ?? 'Chưa xác định'); ?></td>
                                        <td class="small text-muted text-nowrap">
                                            <?php echo date('d/m/Y', strtotime($row['ngay_bat_dau'])); ?> ➔ <?php echo date('d/m/Y', strtotime($row['ngay_ket_thuc'])); ?>
                                        </td>
                                        <td class="fw-bold text-success"><?php echo number_format($row['tien_coc'], 0, ',', '.'); ?>đ</td>
                                        <td>
                                            <?php if($row['trang_thai'] == 'Hiệu lực'): ?>
                                                <span class="badge bg-success rounded-pill px-2 py-1">Đang chạy</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary text-muted rounded-pill px-2 py-1"><?php echo htmlspecialchars($row['trang_thai']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <?php if($row['trang_thai'] == 'Hiệu lực'): ?>
                                                <a href="hopdong.php?action=terminate&id=<?php echo $row['id_hop_dong']; ?>" class="btn btn-xs btn-outline-danger btn-sm rounded-pill px-2.5 fw-bold" onclick="return confirm('Xác nhận thanh lý hợp đồng này và đưa trạng thái phòng về trống?');">
                                                    <i class="fa-solid fa-file-circle-xmark me-1"></i>Thanh lý
                                                </a>
                                            <?php else: ?>
                                                <span class="text-muted small"><i class="fa-solid fa-lock text-secondary"></i> Khóa hồ sơ</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<?php require_once '../includes/footer.php'; ?>