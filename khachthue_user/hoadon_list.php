<?php
// File: khachthue_user/hoadon_list.php
session_start();

// Kiểm tra quyền bảo mật hệ thống tài khoản khách thuê
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Người dùng') {
    header("Location: ../auth/login.php");
    exit();
}

// Chống lưu bộ nhớ đệm để bảo mật thông tin
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once '../config/database.php';

// Lấy tên khách thuê từ Session
$ho_ten_login = mysqli_real_escape_string($conn, $_SESSION['ho_ten']);

// Tìm hợp đồng và tên phòng đang hoạt động của khách này
$query_khach = "SELECT hd.id_hop_dong, pt.ten_phong
                FROM khach_thue kt
                INNER JOIN hop_dong hd ON kt.id_khach = hd.id_khach
                INNER JOIN phong_tro pt ON hd.id_phong = pt.id_phong
                WHERE kt.ho_ten = '$ho_ten_login' AND hd.trang_thai = 'Hiệu lực' LIMIT 1";

$result_khach = mysqli_query($conn, $query_khach);
$thong_tin = mysqli_fetch_assoc($result_khach);
$has_contract = ($thong_tin) ? true : false;
$id_hop_dong = $has_contract ? $thong_tin['id_hop_dong'] : 0;

// Lấy danh sách tất cả hóa đơn
$hoa_don_list = [];
if ($has_contract) {
    $query_bills = "SELECT * FROM hoa_don WHERE id_hop_dong = $id_hop_dong ORDER BY thang_nam DESC";
    $result_bills = mysqli_query($conn, $query_bills);
    if ($result_bills) {
        while ($row = mysqli_fetch_assoc($result_bills)) {
            $hoa_don_list[] = $row;
        }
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
                <a href="index.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-chart-pie me-2"></i>Bảng điều khiển
                </a>
                <a href="hopdong_view.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-contract me-2"></i>Thông tin hợp đồng
                </a>
                <a href="hoadon_list.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>Lịch sử hóa đơn
                </a>
                <a href="phanhoi.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-comment-dots me-2"></i>Gửi phản hồi y/c
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-receipt text-primary me-2"></i>Tra cứu lịch sử hóa đơn nộp tiền</h4>

        <?php if (!$has_contract): ?>
            <div class="alert alert-light border shadow-sm p-4 text-center rounded-3">
                <i class="fa-solid fa-folder-open text-muted mb-2 fa-lg"></i>
                <p class="mb-0 small text-muted">Không tìm thấy thông tin phòng ở để truy xuất hóa đơn.</p>
            </div>
        <?php else: ?>
            <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                <div class="table-responsive">
                    <table class="table table-hover align-middle border-0 mb-0">
                        <thead class="table-primary text-nowrap">
                            <tr class="small text-uppercase">
                                <th>Kỳ Tháng</th>
                                <th>Tiền Phòng</th>
                                <th>Chi tiết Điện (Số cũ ➔ Mới)</th>
                                <th>Chi tiết Nước (Số cũ ➔ Mới)</th>
                                <th>Tổng Cộng</th>
                                <th>Trạng Thái</th>
                                <th class="text-center">Phiếu chi tiết</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($hoa_don_list)): ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4 small">Khu trọ hiện chưa nhập hóa đơn tháng nào cho phòng của bạn.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($hoa_don_list as $hd): ?>
                                    <?php
                                    // TRUY VẤN LẤY ĐIỆN (id_dich_vu = 1) TỪ BẢNG CHI TIẾT
                                    $id_hd = $hd['id_hoa_don'];
                                    $q_dien = "SELECT * FROM chi_tiet_hoa_don WHERE id_hoa_don = $id_hd AND id_dich_vu = 1 LIMIT 1";
                                    $r_dien = mysqli_query($conn, $q_dien);
                                    $d_dien = mysqli_fetch_assoc($r_dien);
                                    
                                    $dien_cu = $d_dien ? $d_dien['so_cu'] : 0;
                                    $dien_moi = $d_dien ? $d_dien['so_moi'] : 0;
                                    $dien_tien = $d_dien ? $d_dien['thanh_tien'] : 0;

                                    // TRUY VẤN LẤY NƯỚC (id_dich_vu = 2) TỪ BẢNG CHI TIẾT
                                    $q_nuoc = "SELECT * FROM chi_tiet_hoa_don WHERE id_hoa_don = $id_hd AND id_dich_vu = 2 LIMIT 1";
                                    $r_nuoc = mysqli_query($conn, $q_nuoc);
                                    $d_nuoc = mysqli_fetch_assoc($r_nuoc);
                                    
                                    $nuoc_cu = $d_nuoc ? $d_nuoc['so_cu'] : 0;
                                    $nuoc_moi = $d_nuoc ? $d_nuoc['so_moi'] : 0;
                                    $nuoc_tien = $d_nuoc ? $d_nuoc['thanh_tien'] : 0;
                                    ?>
                                    <tr>
                                        <td class="fw-bold text-dark"><?php echo htmlspecialchars($hd['thang_nam']); ?></td>
                                        <td class="fw-semibold text-secondary"><?php echo number_format($hd['tien_phong'], 0, ',', '.'); ?>đ</td>
                                        
                                        <td class="small text-muted">
                                            <span class="d-block text-dark font-monospace"><?php echo $dien_cu; ?> ➔ <?php echo $dien_moi; ?></span>
                                            <small>(<?php echo $dien_moi - $dien_cu; ?> số x 3.500đ)</small>
                                        </td>
                                        
                                        <td class="small text-muted">
                                            <span class="d-block text-dark font-monospace"><?php echo $nuoc_cu; ?> ➔ <?php echo $nuoc_moi; ?></span>
                                            <small>(<?php echo $nuoc_moi - $nuoc_cu; ?> khối x 15.000đ)</small>
                                        </td>
                                        
                                        <td class="fw-bold text-danger"><?php echo number_format($hd['tong_tien'], 0, ',', '.'); ?>đ</td>
                                        <td>
                                            <?php if ($hd['trang_thai_thanh_toan'] == 'Đã thanh toán'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5"><i class="fa-solid fa-circle-check me-1"></i>Đã thanh toán</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1.5"><i class="fa-solid fa-clock me-1"></i>Chưa đóng tiền</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalHD<?php echo $hd['id_hoa_don']; ?>">
                                                <i class="fa-solid fa-file-invoice"></i> Phiếu thu
                                            </button>
                                        </td>
                                    </tr>

                                    <div class="modal fade" id="modalHD<?php echo $hd['id_hoa_don']; ?>" tabindex="-1" aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered">
                                            <div class="modal-content border-0 shadow-lg rounded-3">
                                                <div class="modal-header bg-primary text-white py-3 border-0">
                                                    <h6 class="modal-title fw-bold"><i class="fa-solid fa-receipt me-2"></i>CHI TIẾT PHIẾU THU TIỀN NHÀ</h6>
                                                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="text-center mb-4 border-bottom pb-2">
                                                        <h5 class="fw-bold text-dark text-uppercase mb-0">Hóa đơn tháng <?php echo htmlspecialchars($hd['thang_nam']); ?></h5>
                                                        <span class="badge bg-secondary-subtle text-secondary px-3 py-1 rounded-pill mt-1 small">Mã phòng: <?php echo htmlspecialchars($thong_tin['ten_phong']); ?></span>
                                                    </div>
                                                    <ul class="list-group list-group-flush mb-4 small">
                                                        <li class="list-group-item d-flex justify-content-between py-2.5">
                                                            <span class="text-muted">Tiền thuê phòng cố định:</span>
                                                            <span class="fw-bold text-dark"><?php echo number_format($hd['tien_phong'], 0, ',', '.'); ?>đ</span>
                                                        </li>
                                                        <li class="list-group-item d-flex justify-content-between py-2.5">
                                                            <span class="text-muted">Tiền điện phát sinh (<?php echo $dien_moi - $dien_cu; ?> số):</span>
                                                            <span class="text-dark"><?php echo number_format($dien_tien, 0, ',', '.'); ?>đ</span>
                                                        </li>
                                                        <li class="list-group-item d-flex justify-content-between py-2.5">
                                                            <span class="text-muted">Tiền nước phát sinh (<?php echo $nuoc_moi - $nuoc_cu; ?> khối):</span>
                                                            <span class="text-dark"><?php echo number_format($nuoc_tien, 0, ',', '.'); ?>đ</span>
                                                        </li>
                                                        <li class="list-group-item d-flex justify-content-between py-3 bg-light rounded-3 mt-2 border-top border-bottom">
                                                            <strong class="text-danger">TỔNG SỐ TIỀN CẦN THANH TOÁN:</strong>
                                                            <strong class="text-danger fs-5"><?php echo number_format($hd['tong_tien'], 0, ',', '.'); ?> VNĐ</strong>
                                                        </li>
                                                    </ul>
                                                    <div class="p-3 bg-light rounded border border-dashed text-secondary style-small" style="font-size: 12px; line-height: 1.5;">
                                                        ℹ️ <b>Ghi chú chuyển khoản:</b> Vui lòng thanh toán bằng hình thức Internet Banking đến số tài khoản của quản lý khu trọ, nội dung ghi rõ: <code class="text-primary fw-bold">"Tien phong <?php echo htmlspecialchars($thong_tin['ten_phong']); ?> Thang <?php echo $hd['thang_nam']; ?>"</code>.
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>