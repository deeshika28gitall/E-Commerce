<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $prefixPattern = '/^\[(HI|TA|TE|KN|ML|BN|MR)\]\s*/i';

        DB::table('translations')
            ->select(['id', 'value'])
            ->whereNotNull('value')
            ->where('value', 'like', '[%')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($prefixPattern): void {
                foreach ($rows as $row) {
                    $value = is_string($row->value) ? trim($row->value) : '';

                    if ($value === '') {
                        continue;
                    }

                    $cleanValue = preg_replace($prefixPattern, '', $value);

                    if (! is_string($cleanValue) || $cleanValue === $value) {
                        continue;
                    }

                    DB::table('translations')
                        ->where('id', $row->id)
                        ->update([
                            'value' => $cleanValue,
                            'updated_at' => now(),
                        ]);
                }
            });
    }

    public function down(): void
    {
        //
    }
};
