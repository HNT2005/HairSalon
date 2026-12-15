<?php
/** Bản đồ route: [phương thức, đường dẫn, [Controller, hành động], vai trò được phép]. */
use App\Controllers\{HomeController, AuthController, BookingController, AccountController,
    ReceptionController, StylistController, AdminController};

/** @var App\Core\Router $router */
$any = [];                       // chỉ cần đăng nhập
$kh = ['KhachHang'];
$lt = ['LeTan'];
$tho = ['ThoCatToc'];
$ql = ['QuanLy'];

// Công khai
$router->get('/', [HomeController::class, 'index']);
$router->get('/dang-ky', [AuthController::class, 'registerForm']);
$router->post('/dang-ky', [AuthController::class, 'register']);
$router->get('/dang-nhap', [AuthController::class, 'loginForm']);
$router->post('/dang-nhap', [AuthController::class, 'login']);
$router->post('/dang-xuat', [AuthController::class, 'logout'], $any);

// Khách hàng: UC03, UC04, UC08
$router->get('/dat-lich', [BookingController::class, 'form'], $kh);
$router->post('/dat-lich', [BookingController::class, 'store'], $kh);
$router->get('/khung-gio', [BookingController::class, 'slots'], ['KhachHang', 'LeTan']);
$router->get('/lich-hen', [AccountController::class, 'appointments'], $kh);
$router->get('/lich-hen/{id}/doi', [AccountController::class, 'rescheduleForm'], $kh);
$router->post('/lich-hen/{id}/doi', [AccountController::class, 'reschedule'], $kh);
$router->post('/lich-hen/{id}/huy', [AccountController::class, 'cancel'], $kh);
$router->post('/lich-hen/{id}/danh-gia', [AccountController::class, 'review'], $kh);
$router->get('/thong-bao', [AccountController::class, 'notifications'], $kh);
$router->post('/thong-bao/doc-het', [AccountController::class, 'markRead'], $kh);
$router->get('/tai-khoan', [AccountController::class, 'profile'], $kh);
$router->post('/tai-khoan', [AccountController::class, 'saveProfile'], $kh);

// Lễ tân: UC03 (đặt hộ), UC04, UC05, UC07
$router->get('/le-tan', [ReceptionController::class, 'index'], $lt);
$router->post('/le-tan/lich/{id}/den', [ReceptionController::class, 'checkIn'], $lt);
$router->post('/le-tan/lich/{id}/vang', [ReceptionController::class, 'absent'], $lt);
$router->post('/le-tan/lich/{id}/huy', [ReceptionController::class, 'cancel'], $lt);
$router->get('/le-tan/lich/{id}/doi', [ReceptionController::class, 'rescheduleForm'], $lt);
$router->post('/le-tan/lich/{id}/doi', [ReceptionController::class, 'reschedule'], $lt);
$router->get('/le-tan/dat-ho', [ReceptionController::class, 'bookForm'], $lt);
$router->post('/le-tan/dat-ho', [ReceptionController::class, 'bookStore'], $lt);
$router->get('/le-tan/hoa-don', [ReceptionController::class, 'invoices'], $lt);
$router->get('/le-tan/hoa-don/{id}', [ReceptionController::class, 'invoice'], $lt);
$router->post('/le-tan/hoa-don/{id}/san-pham', [ReceptionController::class, 'addProduct'], $lt);
$router->post('/le-tan/hoa-don/{id}/xoa-dong', [ReceptionController::class, 'removeLine'], $lt);
$router->post('/le-tan/hoa-don/{id}/khuyen-mai', [ReceptionController::class, 'promo'], $lt);
$router->post('/le-tan/hoa-don/{id}/thanh-toan', [ReceptionController::class, 'pay'], $lt);

// Thợ: UC06
$router->get('/tho', [StylistController::class, 'index'], $tho);
$router->get('/tho/lich/{id}', [StylistController::class, 'show'], $tho);
$router->post('/tho/lich/{id}/bat-dau', [StylistController::class, 'start'], $tho);
$router->post('/tho/lich/{id}/them-dich-vu', [StylistController::class, 'addService'], $tho);
$router->post('/tho/lich/{id}/hoan-thanh', [StylistController::class, 'complete'], $tho);

// Quản lý: UC09–UC14
$router->get('/quan-ly', [AdminController::class, 'dashboard'], $ql);
$router->get('/quan-ly/dich-vu', [AdminController::class, 'services'], $ql);
$router->post('/quan-ly/dich-vu', [AdminController::class, 'serviceSave'], $ql);
$router->post('/quan-ly/dich-vu/{id}/trang-thai', [AdminController::class, 'serviceToggle'], $ql);
$router->get('/quan-ly/nhan-vien', [AdminController::class, 'staff'], $ql);
$router->post('/quan-ly/nhan-vien', [AdminController::class, 'staffSave'], $ql);
$router->post('/quan-ly/nhan-vien/{id}/khoa', [AdminController::class, 'staffLock'], $ql);
$router->get('/quan-ly/ca-lam', [AdminController::class, 'shifts'], $ql);
$router->post('/quan-ly/ca-lam', [AdminController::class, 'shiftAdd'], $ql);
$router->post('/quan-ly/ca-lam/tu-dong', [AdminController::class, 'shiftGenerate'], $ql);
$router->post('/quan-ly/ca-lam/{id}/xoa', [AdminController::class, 'shiftDelete'], $ql);
$router->get('/quan-ly/kho', [AdminController::class, 'inventory'], $ql);
$router->post('/quan-ly/kho', [AdminController::class, 'inventoryCreate'], $ql);
$router->post('/quan-ly/kho/{id}/nhap-xuat', [AdminController::class, 'inventoryMove'], $ql);
$router->post('/quan-ly/kho/{id}/kiem-ke', [AdminController::class, 'inventoryStocktake'], $ql);
$router->get('/quan-ly/khuyen-mai', [AdminController::class, 'promotions'], $ql);
$router->post('/quan-ly/khuyen-mai', [AdminController::class, 'promotionSave'], $ql);
$router->post('/quan-ly/khuyen-mai/ket-thuc', [AdminController::class, 'promotionEnd'], $ql);
$router->get('/quan-ly/thong-ke', [AdminController::class, 'report'], $ql);
$router->get('/quan-ly/thong-bao', [AdminController::class, 'notifications'], $ql);
$router->post('/quan-ly/thong-bao/gui', [AdminController::class, 'notificationsSend'], $ql);
