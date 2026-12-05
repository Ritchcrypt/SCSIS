<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // MariaDB/MySQL with explicit_defaults_for_timestamp disabled may add
        // ON UPDATE CURRENT_TIMESTAMP to the first TIMESTAMP implicitly.
        // Inspect the live definition; never rewrite existing event values.
        if (!in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) return;
        $column = DB::selectOne("SELECT EXTRA AS extra, DATA_TYPE AS data_type, DATETIME_PRECISION AS precision_value FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mobile_emergency_alerts' AND COLUMN_NAME = 'triggered_at'");
        if ($column && stripos((string) $column->extra, 'on update') !== false) {
            if ($column->data_type !== 'timestamp') throw new RuntimeException('Unexpected triggered_at column type; inspect manually.');
            $precision = (int) $column->precision_value;
            if ($precision < 0 || $precision > 6) throw new RuntimeException('Unexpected timestamp precision.');
            $type = $precision ? "TIMESTAMP($precision)" : 'TIMESTAMP';
            $default = $precision ? "CURRENT_TIMESTAMP($precision)" : 'CURRENT_TIMESTAMP';
            DB::statement("ALTER TABLE `mobile_emergency_alerts` MODIFY `triggered_at` $type NOT NULL DEFAULT $default");
            $check = DB::selectOne("SELECT EXTRA AS extra FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mobile_emergency_alerts' AND COLUMN_NAME = 'triggered_at'");
            if (!$check || stripos((string) $check->extra, 'on update') !== false) throw new RuntimeException('SOS timestamp auto-update remains enabled.');
        }
    }
    public function down(): void
    {
        // Do not reintroduce automatic overwriting of original report times.
    }
};
