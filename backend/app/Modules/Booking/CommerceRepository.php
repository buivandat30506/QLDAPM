<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày ghi nhận đóng góp: 06/11/2026.
 * Module: Module 2 – Hành khách/Booking/Vé và phụ thuộc.
 * Chức năng: Tra cứu đặt chỗ theo chủ sở hữu và khóa tồn chỗ/bản ghi.
 */

namespace App\Modules\Booking;

use Illuminate\Support\Facades\DB;

class CommerceRepository
{
    // Lấy đặt chỗ thuộc người dùng đang thao tác.
    public function owned(string $id, int $user): object
    {
        return DB::table('bookings')->where('id', $id)->where('user_id', $user)->first() ?? abort(404);
    }

    // Khóa tồn chỗ của chuyến trước khi cập nhật đặt chỗ.
    public function lockInventory(int $flight, bool $allowFrozen = false): object
    {
        $stock = DB::table('inventory')->where('flight_id', $flight)->lockForUpdate()->first() ?? abort(409, 'Chuyến chưa mở bán.');
        abort_if(! $allowFrozen && ($stock->frozen_change_id ?? null), 409, 'Chuyến đang đổi tàu; vui lòng chờ hoàn tất.');

        return $stock;
    }

    // Lấy và khóa đặt chỗ để cập nhật.
    public function locked(string $id): object
    {
        return DB::table('bookings')->where('id', $id)->lockForUpdate()->first() ?? abort(404);
    }

    // Tra danh sách đặt chỗ theo người sở hữu, trạng thái và chuỗi tìm kiếm.
    public function list(int $user, ?string $status = null, ?string $query = null)
    {
        return DB::table('bookings')
            ->where('user_id', $user)
            ->whereNull('reservation_id')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($query, fn ($q) => $q->where('reference', 'like', '%'.addcslashes($query, '\\%_').'%'))
            ->latest()
            ->paginate(10)
            ->withQueryString();
    }
}
