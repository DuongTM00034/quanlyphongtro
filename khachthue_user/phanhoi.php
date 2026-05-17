<?php
// File: khachthue_user/phanhoi.php
session_start();

// Kiểm tra quyền bảo mật hệ thống tài khoản khách thuê
if (!isset($_SESSION['username']) || $_SESSION['quyen'] !== 'Người dùng') {
    header("Location: ../auth/login.php");
    exit();
}

require_once '../config/database.php';

$ho_ten_login = mysqli_real_escape_string($conn, $_SESSION['ho_ten']);

// Tìm thông tin id phòng hiện tại của khách thuê để chèn khóa ngoại khi lưu phản hồi
$query_khach = "SELECT hd.id_hop_dong, pt.id_phong, pt.ten_phong
                FROM khach_thue kt
                INNER JOIN hop_dong hd ON kt.id_khach = hd.id_khach
                INNER JOIN phong_tro pt ON hd.id_phong = pt.id_phong
                WHERE kt.ho_ten = '$ho_ten_login' AND hd.trang_thai = 'Hiệu lực' LIMIT 1";

$result_khach = mysqli_query($conn, $query_khach);
$thong_tin = mysqli_fetch_assoc($result_khach);
$has_contract = ($thong_tin) ? true : false;

$success = ''; 
$error = '';

// Xử lý gửi Form phản hồi sự cố lên CSDL
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['btn_feedback'])) {
    if (!$has_contract) {
        $error = "Hệ thống từ chối: Tài khoản của bạn hiện chưa được cấu hình vào phòng trọ nào nên không thể gửi phản hồi.";
    } else {
        $id_phong = $thong_tin['id_phong'];
        $tieu_de = mysqli_real_escape_string($conn, $_POST['tieu_de']);
        $noi_dung = mysqli_real_escape_string($conn, trim($_POST['noi_dung']));
        $ngay_gui = date('Y-m-d H:i:s');
        
        if (empty($noi_dung)) {
            $error = "Vui lòng nhập thông tin mô tả chi tiết sự cố cần báo cáo!";
        } else {
            // Câu lệnh chèn dữ liệu trực tiếp vào bảng phan_hoi_gop_y
            $sql_insert = "INSERT INTO phan_hoi_gop_y (id_phong, tieu_de, noi_dung, ngay_gui, trang_thai) 
                           VALUES ($id_phong, '$tieu_de', '$noi_dung', '$ngay_gui', 'Chưa xử lý')";
            
            if (mysqli_query($conn, $sql_insert)) {
                $success = "🚀 Gửi phiếu sự cố thành công! Ban quản lý khu trọ đã nhận được thông tin phản hồi của bạn.";
            } else {
                $error = "Lỗi hệ thống cơ sở dữ liệu: " . mysqli_error($conn);
            }
        }
    }
}

// Truy xuất toàn bộ lịch sử phản hồi sự cố trước đây của phòng trọ này để khách tiện theo dõi tiến độ
$feedback_history = [];
if ($has_contract) {
    $id_phong = $thong_tin['id_phong'];
    $query_fb = "SELECT * FROM phan_hoi_gop_y WHERE id_phong = $id_phong ORDER BY ngay_gui DESC";
    $result_fb = mysqli_query($conn, $query_fb);
    if ($result_fb) {
        while ($row = mysqli_fetch_assoc($result_fb)) {
            $feedback_history[] = $row;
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
                <a href="hoadon_list.php" class="list-group-item list-group-item-action rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-file-invoice-dollar me-2"></i>Lịch sử hóa đơn
                </a>
                <a href="phanhoi.php" class="list-group-item list-group-item-action active rounded-2 mb-1 border-0 py-2.5">
                    <i class="fa-solid fa-comment-dots me-2"></i>Gửi phản hồi y/c
                </a>
            </div>
        </div>
    </div>

    <div class="col-md-9">
        <h4 class="fw-bold text-dark mb-4"><i class="fa-solid fa-envelope-open-text text-primary me-2"></i>Báo cáo sự cố thiết bị & Đóng góp ý kiến</h4>

        <?php if(!empty($success)): ?>
            <div class="alert alert-success border-0 shadow-sm rounded-3 p-3 mb-3"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if(!empty($error)): ?>
            <div class="alert alert-danger border-0 shadow-sm rounded-3 p-3 mb-3"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="row g-4">
            <div class="col-12 col-lg-5">
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-pen-to-square text-warning me-2"></i>Tạo yêu cầu sửa chữa</h6>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Hạng mục sự cố gặp phải:</label>
                            <select name="tieu_de" class="form-select text-dark" style="font-size: 14px;">
                                <option value="Sự cố hệ thống Điện">⚡ Sự cố Hệ thống Điện (Chập ổ cắm, hỏng bóng đèn)</option>
                                <option value="Sự cố đường Nước">💧 Sự cố Đường Nước (Tắc thoát sàn, rò rỉ vòi hoa sen)</option>
                                <option value="Hạ tầng Mạng Internet">🌐 Mạng Internet Wifi bị mất kết nối / tín hiệu kém</option>
                                <option value="An ninh & Trật tự chung">🔊 Ý kiến về Trật tự / An ninh công cộng khu trọ</option>
                                <option value="Góp ý xây dựng khác">📝 Ý kiến đóng góp cải tiến khác...</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold text-secondary">Nội dung giải trình chi tiết:</label>
                            <textarea name="noi_dung" rows="5" class="form-control" placeholder="Vui lòng ghi rõ vị trí hỏng hóc hoặc tình trạng sự cố để chủ nhà điều động thợ kỹ thuật qua xử lý chuẩn xác..." required></textarea>
                        </div>
                        <button type="submit" name="btn_feedback" class="btn btn-primary w-100 rounded-pill fw-bold py-2 shadow-sm">
                            <i class="fa-solid fa-paper-plane me-1"></i> Gửi phiếu phản hồi
                        </button>
                    </form>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="card border-0 shadow-sm rounded-3 p-4 bg-white">
                    <h6 class="fw-bold text-dark mb-3"><i class="fa-solid fa-clock-rotate-left text-secondary me-2"></i>Tiến độ phê duyệt từ ban quản lý</h6>
                    <div class="table-responsive" style="max-height: 350px; overflow-y: auto;">
                        <table class="table table-striped align-middle mb-0">
                            <thead class="table-light position-sticky top-0 small text-uppercase">
                                <tr>
                                    <th>Thời gian gửi</th>
                                    <th>Nội dung báo cáo</th>
                                    <th class="text-center">Trạng thái</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($feedback_history)): ?>
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4 small">Phòng của bạn chưa gửi phiếu yêu cầu nào từ trước tới nay.</td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($feedback_history as $fb): ?>
                                        <tr class="small">
                                            <td class="text-muted font-monospace text-nowrap"><?php echo date('d/m H:i', strtotime($fb['ngay_gui'])); ?></td>
                                            <td>
                                                <strong class="text-dark d-block mb-0" style="font-size: 13px;"><?php echo htmlspecialchars($fb['tieu_de']); ?></strong>
                                                <small class="text-muted d-inline-block text-truncate" style="max-width: 240px;"><?php echo htmlspecialchars($fb['noi_dung']); ?></small>
                                            </td>
                                            <td class="text-center">
                                                <?php if ($fb['trang_thai'] == 'Đã xử lý'): ?>
                                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5">Đã xử lý xong</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5">Đang tiếp nhận</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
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