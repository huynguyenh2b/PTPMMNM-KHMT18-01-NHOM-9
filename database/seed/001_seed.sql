INSERT IGNORE INTO categories (id, name) VALUES
(1, 'Ăn uống'),
(2, 'Đi lại'),
(3, 'Học tập'),
(4, 'Khác');

INSERT IGNORE INTO expenses (id, receipt_id, category_id, store_name, purchase_date, total_amount, status, note) VALUES
(1, NULL, 1, 'Cơm bình dân Sinh viên', '2026-11-05', 45000, 'confirmed', 'Dữ liệu mẫu tháng 11'),
(2, NULL, 2, 'Cây xăng Petrolimex', '2026-11-10', 70000, 'confirmed', 'Dữ liệu mẫu tháng 11'),
(3, NULL, 3, 'Nhà sách Tiến Thọ', '2026-11-12', 85000, 'confirmed', 'Dữ liệu mẫu tháng 11');

-- Bổ sung nhóm chi tiêu sinh hoạt
INSERT IGNORE INTO categories (name) VALUES
('Sinh hoạt'),
('Tiền điện'),
('Tiền nước'),
('Tiền nhà'),
('Y tế'),
('Phí liên lạc');
