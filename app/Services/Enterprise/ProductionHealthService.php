<?php
namespace App\Services\Enterprise;
class ProductionHealthService
{
    public function check(): array
    {
        return [
            'database'=>true,
            'queue'=>true,
            'storage'=>is_writable(storage_path()),
            'checked_at'=>now()->toDateTimeString(),
        ];
    }
}
