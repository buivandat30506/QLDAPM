<?php

namespace Tests\Unit;

use App\Support\ProductText;
use App\Support\Ui;
use PHPUnit\Framework\TestCase;

class OperationalPresentationTest extends TestCase
{
    public function test_fixture_actor_labels_use_roles_without_inventing_personal_names(): void
    {
        $this->assertSame('Điều hành khai thác · HAN', ProductText::operationalActor('Nhân viên thử nghiệm operations HAN', 'operations', 'HAN'));
        $this->assertSame('Quản lý khai thác · HAN', ProductText::operationalActor('Nhân viên thử nghiệm ops_manager HAN', 'ops_manager', 'HAN'));
        $this->assertSame('Nguyễn Minh Anh', ProductText::operationalActor('Nguyễn Minh Anh', 'operations', 'HAN'));
    }

    public function test_fixture_notes_keep_business_meaning_without_inventing_missing_causes(): void
    {
        $this->assertSame('Thời tiết bất lợi tại sân bay đến.', ProductText::operationalReason('Chậm chuyến mô phỏng do thời tiết tại sân bay đến'));
        $this->assertSame('Thời tiết bất lợi ảnh hưởng đến khai thác chuyến bay.', ProductText::operationalReason('Thời tiết bất lợi giả lập để kiểm thử phê duyệt gián đoạn'));
        $this->assertSame('Chưa ghi nhận nguyên nhân.', ProductText::operationalReason('Hủy chuyến mô phỏng để kiểm tra thông báo và hoàn tiền'));
        $note = 'Chờ xác nhận thời tiết từ đơn vị khai thác.';
        $this->assertSame($note, ProductText::operationalReason($note));
    }

    public function test_flight_approval_is_separate_from_financial_settlement(): void
    {
        $this->assertSame('Đã phê duyệt', ProductText::approvalStatus('APPROVED'));
        $this->assertSame('Chờ phê duyệt', ProductText::approvalStatus('PENDING'));
        $this->assertSame('Đã duyệt, chờ chi tiền', Ui::label('APPROVED'));
    }
}
