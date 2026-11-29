<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 10/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Khai báo dữ liệu hạ tầng và quan hệ cha/con/loại hạ tầng.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AirportInfrastructure extends Model
{
    protected $connection = 'ops';

    protected $table = 'airport_infrastructure';

    protected $guarded = ['id'];

    protected $casts = ['active' => 'boolean'];

    // Khai báo quan hệ tới hạ tầng cha qua parent_id.
    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    // Khai báo quan hệ tới các hạ tầng con qua parent_id.
    public function children()
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    // Khai báo quan hệ tới loại hạ tầng qua type_code/code.
    public function type()
    {
        return $this->belongsTo(InfrastructureType::class, 'type_code', 'code');
    }
}
