<?php

use App\Services\UrlNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('public_scans', function (Blueprint $table) {
            $table->string('normalized_url', 2048)->nullable()->after('url');
            $table->index(['strategy', 'status', 'created_at'], 'public_scans_dedup_lookup_idx');
        });

        $normalizer = app(UrlNormalizer::class);

        DB::table('public_scans')
            ->select(['id', 'url'])
            ->whereNull('normalized_url')
            ->orderBy('id')
            ->chunkById(100, static function ($rows) use ($normalizer): void {
                foreach ($rows as $row) {
                    DB::table('public_scans')
                        ->where('id', $row->id)
                        ->update([
                            'normalized_url' => $normalizer->normalize((string) $row->url, false),
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('public_scans', function (Blueprint $table) {
            $table->dropIndex('public_scans_dedup_lookup_idx');
            $table->dropColumn('normalized_url');
        });
    }
};
