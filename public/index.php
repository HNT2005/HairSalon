<?php
/** Front controller: mọi request đi qua đây. */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');

spl_autoload_register(function (string $class) {
    if (strpos($class, 'App\\') !== 0) return;
    $file = APP_PATH . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) require $file;
});
require APP_PATH . '/Core/helpers.php';

date_default_timezone_set(config('app.timezone'));

use App\Core\{Request, Router, Session};

Session::start();

$router = new Router();
require APP_PATH . '/Config/routes.php';

try {
    $router->dispatch(new Request());
} catch (PDOException $e) {
    http_response_code(500);
    echo App\Core\View::render('errors', [
        'code' => 500, 'user' => null, 'title' => 'Lỗi cơ sở dữ liệu',
        'message' => 'Không kết nối/truy vấn được cơ sở dữ liệu. Hãy kiểm tra app/Config/config.php và đã import database/schema.sql chưa. (' . $e->getMessage() . ')',
    ]);
}
