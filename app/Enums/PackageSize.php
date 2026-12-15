<?php

namespace App\Enums;

enum PackageSize: string
{
    case OneLiter = '1L';
    case TwoLiter = '2L';

    public function pouchesPerCarton(): int
    {
        return match ($this) {
            self::OneLiter => 12,
            self::TwoLiter => 6,
        };
    }

    public function litersPerPouch(): int
    {
        return match ($this) {
            self::OneLiter => 1,
            self::TwoLiter => 2,
        };
    }

    public function litersPerCarton(): int
    {
        return $this->pouchesPerCarton() * $this->litersPerPouch();
    }
}
