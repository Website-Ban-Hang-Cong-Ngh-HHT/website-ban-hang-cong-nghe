-- Mở rộng cột role trong bảng users để hỗ trợ thêm tài khoản Nhân viên (staff)
-- Không xóa hay thay đổi bất kỳ tài khoản nào đang có trong bảng users.
ALTER TABLE `users`
    MODIFY COLUMN `role` ENUM('admin', 'staff', 'customer') NOT NULL DEFAULT 'customer';
