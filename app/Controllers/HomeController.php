<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Services\CatalogService;

class HomeController extends Controller
{
    public function index(): void
    {
        $cat = new CatalogService();
        $this->view('home/index', [
            'title' => 'Trang chủ',
            'services' => $cat->active(),
            'stylists' => $cat->stylists(),
            'ratings' => $cat->ratings(),
        ]);
    }
}
