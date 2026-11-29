<?php
/**
 * Người phụ trách: Lê Đức Toàn.
 * Ngày thực hiện: 13/11/2026.
 * Module: Module 1 – Quản lý cốt lõi/Khai thác.
 * Chức năng: Kiểm tra và chuẩn hóa ánh xạ hạ tầng cũ sang danh mục dùng chung.
 */

namespace App\Console\Commands;

use App\Modules\Operations\InfrastructureNormalizer;
use Illuminate\Console\Command;

class NormalizeInfrastructure extends Command
{
    protected $signature = 'airline:normalize-infrastructure {--apply : Apply a conflict-free verified one-to-one mapping}';

    protected $description = 'Inspect legacy infrastructure mappings; never infer parents or merge ambiguous identities';

    // Kiểm tra và chuẩn hóa ánh xạ hạ tầng cũ sang danh mục dùng chung.
    public function handle(InfrastructureNormalizer $normalizer): int
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Only local/test environments are supported.');

            return self::FAILURE;
        }
        $report = $normalizer->inspect();
        $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        if ($report['conflicts']) {
            return self::FAILURE;
        }
        if ($this->option('apply')) {
            $this->line(json_encode($normalizer->apply(), JSON_PRETTY_PRINT));
        }

        return self::SUCCESS;
    }
}
