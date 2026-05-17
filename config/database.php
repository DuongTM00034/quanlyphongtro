<?php

$conn = mysqli_connect("localhost", "root", "", "quanlyphongtro_db");
if (!$conn) {
    die("Kết nối thất bại: " . mysqli_connect_error());
}

mysqli_set_charset($conn, "utf8mb4");
?>