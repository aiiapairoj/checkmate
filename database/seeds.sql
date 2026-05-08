-- =====================================================
-- File: database/seeds.sql
-- System: CheckMate
-- Purpose: ข้อมูลตั้งต้น (admin, ทีม) + ตัวอย่าง checklist จากไฟล์งานประจำปี 2569
-- Author: AI Pairoj (BUGpairoj Group)
-- Updated: 2026-05-08
-- =====================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================
-- 1. teams (5 ทีมหลักจาก checklist ที่ผู้ใช้ส่งมา)
-- =====================================================
INSERT INTO `teams` (`id`, `code`, `name`, `color`, `icon`, `description`, `status`) VALUES
(1, 'HR',  'HR / ฝ่ายบุคคล',     '#3B82F6', 'briefcase', 'ดูแลสถานที่ จัดเตรียมอุปกรณ์ทั่วไป', 1),
(2, 'IT',  'IT / ฝ่ายเทคโนโลยี',  '#7C3AED', 'monitor',   'อุปกรณ์ IT, กล้อง, อินเทอร์เน็ต, POS',   1),
(3, 'MDT', 'MDT / Marketing',     '#DB2777', 'megaphone', 'ป้ายราคา, เบิกของ, สินค้า',              1),
(4, 'WH',  'คลังสินค้า',          '#059669', 'warehouse', 'พาเลท, สินค้า, เบิก-จ่าย',                1),
(5, 'FIX', 'ซ่อมบำรุง',           '#D97706', 'wrench',    'ระบบไฟฟ้า, น้ำ, ซ่อมแซม',                 1);

-- =====================================================
-- 2. users (admin + manager + 5 user หัวหน้าทีม)
--    Password เริ่มต้น: admin1234 (ทุกคน)
--    Hash: password_hash('admin1234', PASSWORD_BCRYPT)
-- =====================================================
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `phone`, `role`, `team_id`, `status`) VALUES
(1, 'admin',      '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'ผู้ดูแลระบบ',          'admin@bugpairoj.local',   '0812345678', 'admin',   NULL, 1),
(2, 'manager',    '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'ผู้จัดการโครงการ',     'manager@bugpairoj.local', '0823456789', 'manager', NULL, 1),
(3, 'hr_lead',    '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'หัวหน้าฝ่าย HR',      'hr@bugpairoj.local',      '0834567890', 'user',    1,    1),
(4, 'it_lead',    '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'หัวหน้าฝ่าย IT',      'it@bugpairoj.local',      '0845678901', 'user',    2,    1),
(5, 'mdt_lead',   '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'หัวหน้าฝ่าย MDT',     'mdt@bugpairoj.local',     '0856789012', 'user',    3,    1),
(6, 'wh_lead',    '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'หัวหน้าคลังสินค้า',   'wh@bugpairoj.local',      '0867890123', 'user',    4,    1),
(7, 'fix_lead',   '$2y$10$wJ6sGZHL3lZjBJTYzWGKGuP8xYV8qFp9nQWmBQWg7KDxXr0VqJZUu', 'หัวหน้าซ่อมบำรุง',   'fix@bugpairoj.local',     '0878901234', 'user',    5,    1);

-- =====================================================
-- 3. projects (ตัวอย่างงานประจำปี 2569)
-- =====================================================
INSERT INTO `projects` (`id`, `code`, `name`, `description`, `start_date`, `deadline`, `event_date`, `location`, `default_view`, `status`, `cover_color`, `created_by`) VALUES
(1, 'PRJ-2569-001', 'งานประจำปี 2569', 'งานเปิดตัวสินค้าและกิจกรรมสำหรับลูกค้า ประจำปี 2569',
 '2026-04-01', '2026-06-29', '2026-07-01', 'ลานหน้าโรงอาหาร + ออฟฟิศชั้น 1',
 'cards', 'active', '#FF6B35', 2);

-- =====================================================
-- 4. categories (หมวดหมู่จาก checklist)
-- =====================================================
INSERT INTO `categories` (`id`, `project_id`, `name`, `icon`, `color`, `sort_order`) VALUES
(1, 1, 'สถานที่',           'map-pin',  '#FF6B35', 1),
(2, 1, 'อุปกรณ์ภายในงาน',   'package',  '#7C3AED', 2);

-- =====================================================
-- 5. checklist_items (รายการเช็คลิสต์จากรูปที่ส่งมา)
-- =====================================================
INSERT INTO `checklist_items`
  (`id`, `category_id`, `item_no`, `detail`, `quantity_label`, `quantity_target`, `quantity_current`, `unit`,
   `deadline`, `remark`, `warning_flag`, `warning_text`, `priority`, `status`, `sort_order`, `completed_at`, `completed_by`)
VALUES
-- หมวด 1: สถานที่
(1,  1, '1.1',  'ทำความสะอาดพื้นที่โรงอาหาร + โต๊ะเก้าอี้ที่อยู่ในพื้นที่นั้น',                    NULL,             NULL, 0,  NULL,    '2026-06-29', NULL,                                          0, NULL,        'normal', 'done',  1, '2026-06-28 10:00:00', 3),
(2,  1, '1.2',  'ทำความสะอาดลานจอดรถ + พื้นที่โดยรอบทั้งหมด',                                       NULL,             NULL, 0,  NULL,    '2026-06-29', NULL,                                          0, NULL,        'normal', 'done',  2, '2026-06-28 11:00:00', 3),
(3,  1, '1.3',  'ทำความสะอาดพื้นที่ชั้น 1 ออฟฟิศ (โซน HR เก่า)',                                    NULL,             NULL, 0,  NULL,    '2026-06-29', NULL,                                          0, NULL,        'normal', 'todo',  3, NULL, NULL),
(4,  1, '1.4',  'ทำความสะอาดห้องน้ำ โรงอาหาร และห้องน้ำออฟฟิศชั้น 1 และ 3',                          NULL,             NULL, 0,  NULL,    '2026-06-29', 'แก้ไขห้องน้ำขาย-ดื่ม',                       0, NULL,        'normal', 'todo',  4, NULL, NULL),
(5,  1, '1.5',  'เช็คระบบไฟฟ้า ปลั๊กไฟ และแสงสว่างทุกจุด ในข้อ 1.1 - 1.4',                          NULL,             NULL, 0,  NULL,    '2026-06-29', NULL,                                          0, NULL,        'high',   'doing', 5, NULL, NULL),
(6,  1, '1.6',  'เช็คระบบน้ำ ก๊อกน้ำ ชักโครก สายฉีด ทุกจุดที่เปิดใช้ สิ่งใดชำรุดหรือไม่',          NULL,             NULL, 0,  NULL,    '2026-06-29', 'ดำน้ำของเสีย / ชำรุด list รายการมาแจ้งทีอป๋อก่อน', 0, NULL,    'high',   'todo',  6, NULL, NULL),
(7,  1, '1.7',  'ตรวจสอบ Inkjet เดิมที่เก็บไว้ (ที่สามารถใช้ได้ / ที่เสื่อมสภาพ) ถ่ายรูปส่ง',     NULL,             NULL, 0,  NULL,    '2026-05-16', NULL,                                          0, NULL,        'normal', 'doing', 7, NULL, NULL),
(8,  1, '1.8',  'จัดเตรียมโต๊ะสำหรับไว้จัดสินค้า + โต๊ะโรงอาหาร + เก้าอี้ยาวโรงอาหาร',             'โต๊ะ 26 ตัว / เก้าอี้ 40 ตัว', 40, 26, 'ตัว',   '2026-06-29', '- โต๊ะขายอาหาร, โต๊ะโรงอาหาร, เก้าอี้ยาวโรงอาหาร\n- ออฟฟิศชั้น 1 จุดกินข้าวพนักงาน เตรียมโต๊ะ 3 ตัว เก้าอี้ 10 ตัว', 0, NULL, 'normal', 'doing', 8, NULL, NULL),
(9,  1, '1.9',  'สแลมเขียว (ของเก่า) ล้อมรอบโรงอาหาร + พลาสติกใส หรือผ้าใบ กางกันฝนตามจุดกำหนด',  NULL,             NULL, 0,  NULL,    '2026-06-29', 'ซื้อใหม่',                                    0, NULL,        'normal', 'doing', 9, NULL, NULL),
(10, 1, '1.10', 'ปลั๊กพ่วง 20 ชุด + พัดลมเล็ก 15 ตัว',                                              '20 ชุด',         20,   0,  'ชุด',   '2026-06-29', NULL,                                          1, 'ห้ามซื้อ',  'high',   'todo',  10, NULL, NULL),
(11, 1, '1.11', 'ไฟสปอตไลท์ / ไฟนีออน สำหรับติดเต็นท์ + ทางเดิน',                                  '2-5 ชุด',        5,    0,  'ชุด',   '2026-06-29', NULL,                                          0, NULL,        'normal', 'todo',  11, NULL, NULL),
(12, 1, '1.12', 'เช่าพัดลมใหญ่ สำหรับใช้ในงาน (ตัวละ 300 บาท)',                                    '10 ตัว',         10,   0,  'ตัว',   '2026-06-29', NULL,                                          0, NULL,        'urgent', 'todo',  12, NULL, NULL),
(13, 1, '1.13', 'เช่าเต็นท์ สำหรับใช้ในงาน',                                                        '2 ชุด',          2,    0,  'ชุด',   '2026-06-29', NULL,                                          0, NULL,        'urgent', 'todo',  13, NULL, NULL),

-- หมวด 2: อุปกรณ์ภายในงาน
(14, 2, '2.1',  'กล้องวงจรปิด (ตามจุดที่กำหนด เน้นจุดแคชเชียร์)',                                  'ตามความเหมาะสม', NULL, 0,  NULL,    '2026-06-30', NULL,                                          0, NULL,        'high',   'done',  1, '2026-06-27 14:00:00', 4),
(15, 2, '2.2',  'อินเทอร์เน็ต สำหรับพื้นที่โรงอาหาร',                                              'ตามความเหมาะสม', NULL, 0,  NULL,    '2026-06-30', NULL,                                          0, NULL,        'high',   'todo',  2, NULL, NULL),
(16, 2, '2.3',  'ชุดคอมพิวเตอร์ สำหรับจุดคิดเงิน + ออกใบกำกับ',                                    '2 ชุด',          2,    0,  'ชุด',   '2026-06-30', NULL,                                          0, NULL,        'high',   'todo',  3, NULL, NULL),
(17, 2, '2.4',  'ปริ้นเตอร์ ธรรมดา 1 + ปริ้นเตอร์ถ่ายเอกสารได้ 1 + หัวยิงบาร์โค้ด',                '2 ตัว',          2,    1,  'ตัว',   '2026-06-30', NULL,                                          0, NULL,        'normal', 'doing', 4, NULL, NULL),
(18, 2, '2.5',  'โน้ตบุ๊กสำหรับทำป้ายราคา เบิกของเดิมของ',                                        '1 ชุด',          1,    0,  'ชุด',   '2026-06-30', NULL,                                          0, NULL,        'normal', 'todo',  5, NULL, NULL),
(19, 2, '2.6',  'พาเลท สำหรับวางสินค้า',                                                           '50 พาเลท',       50,   0,  'พาเลท', '2026-06-30', 'เตรียมไว้ข้าง โรงอาหาร',                     0, NULL,        'normal', 'todo',  6, NULL, NULL),
(20, 2, '2.7',  'ชุดเป๋าลม + ผ้า 2 ชุด (เช็คสภาพก่อน ภายใน)',                                      NULL,             NULL, 0,  NULL,    '2026-06-30', 'คลังเช็คสภาพให้ก่อน',                        0, NULL,        'normal', 'todo',  7, NULL, NULL),
(21, 2, '2.8',  'ตู้ลิ้นชักแบบมีกุญแจ สภาพดี สำหรับแคชเชียร์',                                     '2 ตู้',          2,    0,  'ตู้',   '2026-06-30', 'ในห้องท๊อป / HR',                            0, NULL,        'normal', 'todo',  8, NULL, NULL),
(22, 2, '2.9',  'ลำโพง + ไมค์',                                                                     '1 ชุด',          1,    0,  'ชุด',   '2026-06-30', NULL,                                          0, NULL,        'normal', 'todo',  9, NULL, NULL),
(23, 2, '2.10', 'เครื่องรูดบัตรเครดิต + QR สำหรับสแกนจ่ายเงินสด',                                  '2 เครื่อง',      2,    0,  'เครื่อง', '2026-06-30', NULL,                                       0, NULL,        'high',   'todo',  10, NULL, NULL),
(24, 2, '2.11', 'โทรศัพท์ สำหรับเช็คยอดเข้า กรณีเงินโอน + สำหรับถ่ายสลิป',                          NULL,             NULL, 0,  NULL,    '2026-06-30', NULL,                                          0, NULL,        'normal', 'todo',  11, NULL, NULL),
(25, 2, '2.12', 'เตรียมเงินทอน สำหรับเงินสด',                                                       NULL,             NULL, 0,  NULL,    '2026-06-30', 'สรุปยอดที่จะให้เตรียมอีกครั้งหนึ่ง',         0, NULL,        'high',   'todo',  12, NULL, NULL);

-- =====================================================
-- 6. item_assignments (ผู้รับผิดชอบของแต่ละ item)
--    HR=1, IT=2, MDT=3, WH=4, FIX=5
-- =====================================================
INSERT INTO `item_assignments` (`item_id`, `team_id`, `assigned_by`) VALUES
-- หมวดสถานที่ HR ทั้งหมด ยกเว้น 1.5 + 1.6 มี FIX ร่วม
(1, 1, 2), (2, 1, 2), (3, 1, 2), (4, 1, 2),
(5, 1, 2), (5, 5, 2),  -- 1.5 = HR + ซ่อมบำรุง
(6, 1, 2), (6, 5, 2),  -- 1.6 = HR + ซ่อมบำรุง
(7, 1, 2), (8, 1, 2), (9, 1, 2), (10, 1, 2),
(11, 1, 2), (12, 1, 2), (13, 1, 2),
-- หมวดอุปกรณ์
(14, 2, 2), (15, 2, 2), (16, 2, 2), (17, 2, 2),
(18, 3, 2),       -- 2.5 MDT
(19, 4, 2),       -- 2.6 คลังสินค้า
(20, 4, 2),       -- 2.7 คลังสินค้า
(21, 1, 2),       -- 2.8 HR
(22, 1, 2),       -- 2.9 HR
(23, 2, 2),       -- 2.10 IT
(24, 2, 2),       -- 2.11 IT
(25, 2, 2);       -- 2.12 IT (เตรียมเงินทอน — ใช้ระบบ POS ของ IT)

-- =====================================================
-- 7. settings (ค่าเริ่มต้น)
-- =====================================================
INSERT INTO `settings` (`setting_key`, `setting_value`, `description`) VALUES
('site_name',                  'CheckMate',                          'ชื่อระบบ'),
('site_tagline',               'โปรแกรมเช็คลิสต์งานอีเวนต์',          'คำขวัญสั้นๆ'),
('company_name',               'BUGpairoj Group',                    'ชื่อบริษัท'),
('default_timezone',           'Asia/Bangkok',                       'Timezone'),
('items_per_page',             '20',                                 'จำนวนแถวต่อหน้า'),
('enable_line_notify',         '0',                                  '1=เปิดใช้ LINE notify'),
('line_channel_token',         '',                                   'LINE Messaging API Token'),
('line_channel_secret',        '',                                   'LINE Channel Secret (verify webhook)'),
('enable_email',               '0',                                  '1=เปิดใช้ส่งอีเมล'),
('smtp_host',                  '',                                   'SMTP host'),
('smtp_port',                  '587',                                'SMTP port'),
('smtp_user',                  '',                                   'SMTP username'),
('smtp_pass',                  '',                                   'SMTP password (encrypt)'),
('reminder_days_before',       '3',                                  'ส่งเตือนกี่วันก่อน deadline'),
('default_view',               'cards',                              'มุมมอง default ของระบบ');

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================
-- หมายเหตุ:
-- รหัสผ่านเริ่มต้นทุก user คือ "admin1234"
-- กรุณาเปลี่ยนรหัสผ่านทันทีหลังเข้าสู่ระบบครั้งแรก
-- =====================================================
