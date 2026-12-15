<?php
namespace App\Repositories;

use App\Core\Database;

/** Cơ sở của tầng dữ liệu: mọi truy vấn SQL nằm ở các Repository. */
abstract class Repository
{
    protected Database $db;
    public function __construct() { $this->db = Database::get(); }
    public function transaction(callable $fn) { return $this->db->transaction($fn); }
}
