<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('orientation_programmes')->where('status', 'open')->count() > 1) {
            throw new RuntimeException('Resolve duplicate open orientation programmes before running this migration.');
        }

        if (! Schema::hasColumn('orientation_programmes', 'open_slot')) {
            Schema::table('orientation_programmes', function (Blueprint $table): void {
                $table->boolean('open_slot')->nullable()->after('status');
            });
        }

        DB::table('orientation_programmes')
            ->where('status', 'open')
            ->update(['open_slot' => true]);

        $hasUniqueIndex = collect(Schema::getIndexes('orientation_programmes'))
            ->contains(fn (array $index): bool => ($index['name'] ?? null) === 'orientation_programmes_one_open_unique');

        if (! $hasUniqueIndex) {
            Schema::table('orientation_programmes', function (Blueprint $table): void {
                $table->unique('open_slot', 'orientation_programmes_one_open_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('orientation_programmes', function (Blueprint $table): void {
            $table->dropUnique('orientation_programmes_one_open_unique');
            $table->dropColumn('open_slot');
        });
    }
};
