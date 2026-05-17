<?php
// File: admin/phongtro.php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Admin') {
    header("Location: ../auth/login.php"); exit();
}
require_once '../config/database.php';

$error = ''; $success = '';

// --- CHỨC NĂNG 1: XỬ LÝ XÓA PHÒNG ---
if (isset($_GET['delete'])) {
    $id_xoa = (int)$GET['delete'];
    $sql_delete = "DELETE FROM phong_tro WHERE id_phong = $id_xoa";
    if (mysqli_query($conn, $sql_delete)) {
        $success = "Xóa phòng trọ thành công!";
    } else {
        $error = "Không thể xóa phòng này do đang dính dữ liệu hợp đồng lịch sử!";
    }
}

// --- CHỨC NĂNG 2: XỬ LÝ THÊM HOẶC CẬP NHẬT (SỬA) ---
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_save'])) {
    $ten_phong = mysqli_real_escape_string($conn, trim($_POST['ten_phong']));
    $id_loai_phong = (int)$_POST['id_loai_phong'];
    $trang_thai = mysqli_real_escape_string($conn, $_POST['trang_thai']);
    $id_phong_sua = isset($_POST['id_phong_sua']) ? (int)$_POST['id_phong_sua'] : 0;

    if (empty($ten_phong)) {
        $error = "Vui lòng nhập tên phòng!";
    } else {
        if ($id_phong_sua > 0) {
            // Lệnh Sửa
            $sql_action = "UPDATE phong_tro SET ten_phong='$ten_phong', id_loai_phong=$id_loai_phong, trang_thai='$trang_thai' WHERE id_phong=$id_phong_sua";
            $msg = "Cập nhật thông tin phòng thành công!";
        } else {
            // Lệnh Thêm
            $sql_action = "INSERT INTO phong_tro (ten_phong, id_loai_phong, trang_thai) VALUES ('$ten_phong', $id_loai_phong, '$trang_thai')";
            $msg = "Thêm phòng trọ mới thành công!";
        }

        if (mysqli_query($conn, $sql_action)) { $success = $msg; } else { $error = "Lỗi xử lý dữ liệu: " . mysqli_error($conn); }
    }
}

// --- CHỨC NĂNG 3: ĐỌC DỮ LIỆU ĐỂ HIỂN THỊ ---
$r_loai = mysqli_query($conn, "SELECT * FROM loai_phong");
$query_list = "SELECT pt.*, lp.ten_loai_phong, lp.gia_phong FROM phong_tro pt 
               LEFT JOIN loai_phong lp ON pt.id_loai_phong = lp.id_loai_phong ORDER BY pt.ten_phong ASC";
$result_list = mysqli_query($conn, $query_list);

// Kiểm tra xem Admin có bấm vào nút Sửa của phòng nào không để load dữ liệu lên Form
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_edit = (int)$_GET['edit'];
    $res_edit = mysqli_query($conn, "SELECT * FROM phong_tro WHERE id_phong = $id_edit LIMIT 1");
    $edit_data = mysqli_fetch_assoc($res_edit);
}

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden">
            <div class="bg-dark text-white p-3 text-center"><i class="fa-solid fa-user-gear fa-2x mb-2"></i><h6 class="mb-0 fw-bold">QUẢN TRỊ VIÊN</h6></div>
            <div class="list-group list-group-flush p-2">
                <a href="index.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-gauge me-2"></i>Trang tổng quan</a>
                <a href="phongtro.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-door-open me-2"></i>Quản lý phòng trọ</a>
                <a href="khachthue.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-users me-2"></i>Quản lý khách thuê</a>
                <a href="hopdong.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-signature me-2"></i>Quản lý hợp đồng</a>
                <a href="hoadon.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Quản lý hóa đơn</a>
                <a href="phanhoiadmin.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-envelope-open-text me-2"></i>Xử lý phản hồi</a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-door-open text-primary me-2"></i>Hệ thống Quản lý Phòng trọ</h4>
        
        <?php if(!empty($error)): ?><div class="alert alert-danger py-2 small"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!empty($success)): ?><div class="alert alert-success py-2 small"><?php echo $success; ?></div><?php endif; ?>

        <div class="row g-3">
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <h6 class="fw-bold mb-3 text-secondary">
                        <i class="fa-solid <?php echo $edit_data ? 'fa-pen-to-square' : 'fa-plus'; ?> me-1"></i>
                        <?php echo $edit_data ? 'Cập nhật thông tin' : 'Thêm phòng mới'; ?>
                    </h6>
                    <form action="phongtro.php" method="POST">
                        <?php if($edit_data): ?>
                            <input type="hidden" name="id_phong_sua" value="<?php echo $edit_data['id_phong']; ?>">
                        <?php endif; ?>
                        
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Tên phòng:</label>
                            <input type="text" name="ten_phong" class="form-control form-control-sm" value="<?php echo $edit_data ? htmlspecialchars($edit_data['ten_phong']) : ''; ?>" placeholder="Ví dụ: Phòng 104" required>
                        </div>
                        <div class="mb-2">
                            <label class="form-label small fw-bold">Loại cấu hình:</label>
                            <select name="id_loai_phong" class="form-select form-select-sm">
                                <?php 
                                mysqli_data_seek($r_loai, 0);
                                while($l = mysqli_fetch_assoc($r_loai)): 
                                ?>
                                    <option value="<?php echo $l['id_loai_phong']; ?>" <?php echo ($edit_data && $edit_data['id_loai_phong'] == $l['id_loai_phong']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($l['ten_loai_phong']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Trạng thái:</label>
                            <select name="trang_thai" class="form-select form-select-sm">
                                <option value="Trống" <?php echo ($edit_data && $edit_data['trang_thai'] == 'Trống') ? 'selected' : ''; ?>>Trống</option>
                                <option value="Đã thuê" <?php echo ($edit_data && $edit_data['trang_thai'] == 'Đã thuê') ? 'selected' : ''; ?>>Đã thuê</option>
                            </select>
                        </div>
                        <button type="submit" name="btn_save" class="btn btn-sm btn-primary w-100 rounded-pill fw-bold">
                            <i class="fa-solid fa-cloud-arrow-up me-1"></i> Thực hiện lưu
                        </button>
                        <?php if($edit_data): ?>
                            <a href="phongtro.php" class="btn btn-sm btn-light border w-100 rounded-pill mt-2">Hủy chế độ sửa</a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card border-0 shadow-sm p-3 bg-white rounded-3">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th>Tên Phòng</th>
                                    <th>Cấu hình</th>
                                    <th>Giá thuê gốc</th>
                                    <th>Hiện trạng</th>
                                    <th class="text-center">Hành động</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($row = mysqli_fetch_assoc($result_list)): ?>
                                    <tr>
                                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['ten_phong']); ?></td>
                                        <td><?php echo htmlspecialchars($row['ten_loai_phong']); ?></td>
                                        <td class="fw-semibold"><?php echo number_format($row['gia_phong'], 0, ',', '.'); ?>đ</td>
                                        <td>
                                            <?php echo ($row['trang_thai'] == 'Trống') ? '<span class="badge bg-success-subtle text-success">Trống</span>' : '<span class="badge bg-danger-subtle text-danger">Đã ở</span>'; ?>
                                        </td>
                                        <td class="text-center text-nowrap">
                                            <a href="phongtro.php?edit=<?php echo $row['id_phong']; ?>" class="text-warning me-3 text-decoration-none"><i class="fa-solid fa-pen"></i> Sửa</a>
                                            <a href="phongtro.php?delete=<?php echo $row['id_phong']; ?>" class="text-danger text-decoration-none" onclick="return confirm('Bạn thực sự có chắc chắn muốn xóa phòng này chứ?');"><i class="fa-solid fa-trash"></i> Xóa</a>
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