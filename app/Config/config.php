<?php
/**
 * Cấu hình chung. Có thể ghi đè bằng biến môi trường (HAIRSALON_*).
 */
return [
    'app' => [
        'name'     => 'Hair Salon',
        'timezone' => 'Asia/Ho_Chi_Minh',
    ],
    'db' => [
        // 'mysql' (mặc định, theo báo cáo) hoặc 'sqlite' (chỉ để chạy thử nhanh)
        'driver'   => getenv('HAIRSALON_DB_DRIVER') ?: 'mysql',
        'host'     => getenv('HAIRSALON_DB_HOST') ?: '127.0.0.1',
        'port'     => getenv('HAIRSALON_DB_PORT') ?: '3306',
        'name'     => getenv('HAIRSALON_DB_NAME') ?: 'hairsalon',
        'user'     => getenv('HAIRSALON_DB_USER') ?: 'root',
        'password' => getenv('HAIRSALON_DB_PASS') ?: '',
        'sqlite'   => getenv('HAIRSALON_SQLITE') ?: dirname(__DIR__, 2) . '/storage/hairsalon.sqlite',
    ],
    'mail' => [
        // 'log' = chỉ ghi vào storage/logs/mail.log (demo); 'mail' = gửi bằng hàm mail() của PHP/máy chủ
        'driver' => getenv('HAIRSALON_MAIL_DRIVER') ?: 'log',
        'from'   => getenv('HAIRSALON_MAIL_FROM') ?: 'no-reply@hairsalon.local',
    ],
    // Quy tắc nghiệp vụ (lấy từ báo cáo)
    'rules' => [
        'slot_step_minutes'     => 30,  // bước khung giờ
        'change_min_minutes'    => 60,  // UC04: đổi/hủy phải trước giờ hẹn >= 1 giờ
        'late_limit_minutes'    => 15,  // UC05: trễ quá 15 phút -> Vắng mặt
        'max_login_failures'    => 5,   // UC02: sai 5 lần -> tạm khóa
        'booking_days_ahead'    => 30,
        'points_per_vnd'        => 10000, // 1 điểm / 10.000đ
    ],
];
