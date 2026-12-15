<?php
/** Gửi nhắc lịch cho các lịch hẹn trong 24 giờ tới + gửi lại tin thất bại. Chạy: php cli/send_reminders.php */
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
require APP_PATH . '/Core/helpers.php';
spl_autoload_register(function ($c) {
    if (strpos($c, 'App\\') === 0 && is_file($f = APP_PATH . '/' . str_replace('\\', '/', substr($c, 4)) . '.php')) require $f;
});
$_SERVER['SCRIPT_NAME'] = '/index.php';
date_default_timezone_set(config('app.timezone'));
$n = (new App\Services\NotificationService())->sendDueReminders(24);
echo "Đã xử lý $n thông báo.\n";
