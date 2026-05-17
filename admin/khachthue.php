<?php
// File: admin/khachthue.php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Admin') { header("Location: ../auth/login.php"); exit(); }
require_once '../config/database.php';

$error = ''; $success = '';

// --- 1. XỬ LÝ XÓA KHÁCH THUÊ ---
if (isset($_GET['delete'])) {
    $id_xoa = (int)$_GET['delete'];
    if (mysqli_query($conn, "DELETE FROM khach_thue WHERE id_khach = $id_xoa")) { $success = "Xóa hồ sơ khách thuê thành công!"; } 
    else { $error = "Lỗi: Không thể xóa do khách hàng đang có ràng buộc hợp đồng!"; }
}

// --- 2. XỬ LÝ THÊM / CẬP NHẬT ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_save_khach'])) {
    $ho_ten = mysqli_real_escape_string($conn, trim($_POST['ho_ten']));
    $cccd = mysqli_real_escape_string($conn, trim($_POST['cccd']));
    $so_dien_thoai = mysqli_real_escape_string($conn, trim($_POST['so_dien_thoai']));
    $que_quan = mysqli_real_escape_string($conn, trim($_POST['que_quan']));
    $id_khach_sua = isset($_POST['id_khach_sua']) ? (int)$_POST['id_khach_sua'] : 0;

    if (empty($ho_ten) || empty($cccd) || empty($so_dien_thoai)) {
        $error = "Vui lòng nhập đầy đủ các trường thông tin bắt buộc!";
    } else {
        if ($id_khach_sua > 0) {
            $sql = "UPDATE khach_thue SET ho_ten='$ho_ten', cccd='$cccd', so_dien_thoai='$so_dien_thoai', que_quan='$que_quan' WHERE id_khach=$id_khach_sua";
            $msg = "Cập nhật thông tin khách thuê thành công!";
        } else {
            $sql = "INSERT INTO khach_thue (ho_ten, cccd, so_dien_thoai, que_quan) VALUES ('$ho_ten', '$cccd', '$so_dien_thoai', '$que_quan')";
            $msg = "Thêm hồ sơ khách thuê mới thành công!";
        }
        if (mysqli_query($conn, $sql)) { $success = $msg; } else { $error = "Lỗi xử lý hệ thống: " . mysqli_error($conn); }
    }
}

// --- 3. ĐỌC LOAD DỮ LIỆU ---
$result_list = mysqli_query($conn, "SELECT * FROM khach_thue ORDER BY id_khach DESC");

$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $edit_data = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM khach_thue WHERE id_khach = $id_edit LIMIT 1"));
}

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden"><div class="bg-dark text-white p-3 text-center"><i class="fa-solid fa-user-gear fa-2x mb-2"></i><h6 class="mb-0 fw-bold">QUẢN TRỊ VIÊN</h6></div>
            <div class="list-group list-group-flush p-2">
                <a href="index.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-gauge me-2"></i>Trang tổng quan</a>
                <a href="phongtro.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-door-open me-2"></i>Quản lý phòng trọ</a>
                <a href="khachthue.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-users me-2"></i>Quản lý khách thuê</a>
                <a href="hopdong.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-signature me-2"></i>Quản lý hợp đồng</a>
                <a href="hoadon.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Quản lý hóa đơn</a>
                <a href="phanhoiadmin.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-envelope-open-text me-2"></i>Xử lý phản hồi</a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-users text-primary me-2"></i>Hồ sơ thông tin khách thuê phòng</h4>
        
        <?php if(!empty($error)): ?><div class="alert alert-danger py-2 small"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success py-2 small"><?php echo $success; ?></div><?php endif; ?>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <h6 class="fw-bold mb-3 text-secondary"><i class="fa-solid fa-user-pen me-1"></i><?php echo $edit_data ? 'Sửa thông tin khách' : 'Thêm hồ sơ khách'; ?></h6>
                    <form action="khachthue.php" method="POST">
                        <?php if($edit_data): ?><input type="hidden" name="id_khach_sua" value="<?php echo $edit_data['id_khach']; ?>"><?php endif; ?>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Họ và tên khách:</label>
                            <input type="text" name="ho_ten" class="form-control form-control-sm" value="<?php echo $edit_data ? htmlspecialchars($edit_data['ho_ten']) : ''; ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Số CMND / CCCD:</label>
                            <input type="text" name="cccd" class="form-control form-control-sm font-monospace" value="<?php echo $edit_data ? htmlspecialchars($edit_data['cccd']) : ''; ?>" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Số điện thoại:</label>
                            <input type="text" name="so_dien_thoai" class="form-control form-control-sm" value="<?php echo $edit_data ? htmlspecialchars($edit_data['so_dien_thoai']) : ''; ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Quê quán:</label>
                            <input type="text" name="que_quan" class="form-control form-control-sm" value="<?php echo $edit_data ? htmlspecialchars($edit_data['que_quan']) : ''; ?>">
                        </div>
                        <button type="submit" name="btn_save_khach" class="btn btn-sm btn-primary w-100 rounded-pill fw-bold">Lưu thông tin</button>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Họ và Tên</th>
                                    <th>Mã Định Danh (CCCD)</th>
                                    <th>Số liên lạc</th>
                                    <th>Quê quán</th>
                                    <th class="text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($result_list)): ?>
                                    <tr>
                                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['ho_ten']); ?></td>
                                        <td class="font-monospace"><?php echo htmlspecialchars($row['cccd']); ?></td>
                                        <td><?php echo htmlspecialchars($row['so_dien_thoai']); ?></td>
                                        <td><?php echo htmlspecialchars($row['que_quan']); ?></td>
                                        <td class="text-center text-nowrap">
                                            <a href="khachthue.php?edit=<?php echo $row['id_khach']; ?>" class="text-warning me-3 text-decoration-none"><i class="fa-solid fa-pen"></i> Sửa</a>
                                            <a href="khachthue.php?delete=<?php echo $row['id_khach']; ?>" class="text-danger text-decoration-none" onclick="return confirm('Xác nhận xóa khách hàng này?');"><i class="fa-solid fa-trash"></i> Xóa</a>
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