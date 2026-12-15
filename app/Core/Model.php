<?php
namespace App\Core;

/** Lớp cơ sở của các thực thể (Model). Giữ dữ liệu của một dòng bảng. */
abstract class Model
{
    protected array $attrs = [];

    public static function make(array $row): static
    {
        $m = new static();
        $m->attrs = $row;
        return $m;
    }
    /** @return static[] */
    public static function makeAll(array $rows): array
    {
        return array_map(fn($r) => static::make($r), $rows);
    }

    public function __get(string $k) { return $this->attrs[$k] ?? null; }
    public function __isset(string $k): bool { return isset($this->attrs[$k]); }
    public function toArray(): array { return $this->attrs; }
}
