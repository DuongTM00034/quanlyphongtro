<?php
// File: admin/phanhoiadmin.php
session_start();
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Admin') { header("Location: ../auth/login.php"); exit(); }
require_once '../config/database.php';

// Cập nhật tiến độ xử lý lỗi kỹ thuật của khu trọ
if (isset($_GET['action']) && $_GET['action'] == 'resolve' && isset($_GET['id'])) {
    $id_fb = (int)$_GET['id'];
    mysqli_query($conn, "UPDATE phan_hoi_gop_y SET trang_thai = 'Đã xử lý' WHERE id_phan_hoi = $id_fb");
    header("Location: phanhoiadmin.php");
    exit();
}

$query = "SELECT ph.*, pt.ten_phong FROM phan_hoi_gop_y ph
          INNER JOIN phong_tro pt ON ph.id_phong = pt.id_phong
          ORDER BY ph.trang_thai ASC, ph.ngay_gui DESC";
$result = mysqli_query($conn, $query);

require_once '../includes/header.php';
?>

<div class="row">
    <div class="col-md-3 mb-4">
        <div class="card shadow-sm border-0 rounded-3 overflow-hidden"><div class="bg-dark text-white p-3 text-center"><i class="fa-solid fa-user-gear fa-2x mb-2"></i><h6 class="mb-0 fw-bold">QUẢN TRỊ VIÊN</h6></div>
            <div class="list-group list-group-flush p-2">
                <a href="index.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-gauge me-2"></i>Trang tổng quan</a>
                <a href="phongtro.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-door-open me-2"></i>Quản lý phòng trọ</a>
                <a href="khachthue.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-users me-2"></i>Quản lý khách thuê</a>
                <a href="hopdong.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-signature me-2"></i>Quản lý hợp đồng</a>
                <a href="hoadon.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-file-invoice-dollar me-2"></i>Quản lý hóa đơn</a>
                <a href="phanhoiadmin.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5"><i class="fa-solid fa-envelope-open-text me-2"></i>Xử lý phản hồi</a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-screwdriver-wrench text-primary me-2"></i>Tiếp nhận điều phối sửa chữa thiết bị</h4>
        <div class="card border-0 shadow-sm rounded-3 p-3 bg-white">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-secondary text-uppercase">
                        <tr>
                            <th>Phòng</th>
                            <th>Hạng mục</th>
                            <th>Mô tả chi tiết sự cố</th>
                            <th>Thời gian gửi</th>
                            <th>Tiến độ</th>
                            <th class="text-center">Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="fw-bold text-primary"><?php echo htmlspecialchars($row['ten_phong']); ?></td>
                                <td class="fw-bold text-dark"><?php echo htmlspecialchars($row['tieu_de']); ?></td>
                                <td class="text-secondary text-wrap" style="max-width: 250px;"><?php echo htmlspecialchars($row['noi_dung']); ?></td>
                                <td class="text-muted"><?php echo date('H:i d/m/Y', strtotime($row['ngay_gui'])); ?></td>
                                <td>
                                    <?php echo ($row['trang_thai'] == 'Đã xử lý') 
                                        ? '<span class="badge bg-success-subtle text-success border border-success rounded-pill px-2">Đã khắc phục</span>' 
                                        : '<span class="badge bg-warning-subtle text-warning border border-warning rounded-pill px-2">Đang chờ thợ</span>'; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($row['trang_thai'] == 'Chưa xử lý'): ?>
                                        <a href="phanhoiadmin.php?action=resolve&id=<?php echo $row['id_phan_hoi']; ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 shadow-sm" onclick="return confirm('Xác nhận đã khắc phục xong hoàn toàn sự cố này?');">
                                            <i class="fa-solid fa-check-double me-1"></i>Hoàn thành
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small"><i class="fa-solid fa-circle-check text-success"></i> Đã đóng hồ sơ</span>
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

<?php require_once '../includes/footer.php'; ?>