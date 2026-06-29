<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            if (! Schema::hasColumn('company_settings', 'primary_phone_number')) {
                $table->string('primary_phone_number')->nullable()->after('phone_number');
            }

            if (! Schema::hasColumn('company_settings', 'secondary_phone_number')) {
                $table->string('secondary_phone_number')->nullable()->after('primary_phone_number');
            }

            if (! Schema::hasColumn('company_settings', 'toll_free_number')) {
                $table->string('toll_free_number')->nullable()->after('secondary_phone_number');
            }

            if (! Schema::hasColumn('company_settings', 'primary_whatsapp_number')) {
                $table->string('primary_whatsapp_number')->nullable()->after('whatsapp_number');
            }

            if (! Schema::hasColumn('company_settings', 'secondary_whatsapp_number')) {
                $table->string('secondary_whatsapp_number')->nullable()->after('primary_whatsapp_number');
            }
        });

        DB::table('company_settings')
            ->whereNotNull('phone_number')
            ->where(function ($query): void {
                $query->whereNull('primary_phone_number')
                    ->orWhere('primary_phone_number', '');
            })
            ->update(['primary_phone_number' => DB::raw('phone_number')]);

        DB::table('company_settings')
            ->whereNotNull('whatsapp_number')
            ->where(function ($query): void {
                $query->whereNull('primary_whatsapp_number')
                    ->orWhere('primary_whatsapp_number', '');
            })
            ->update(['primary_whatsapp_number' => DB::raw('whatsapp_number')]);
    }

    public function down(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            foreach ([
                'secondary_whatsapp_number',
                'primary_whatsapp_number',
                'toll_free_number',
                'secondary_phone_number',
                'primary_phone_number',
            ] as $column) {
                if (Schema::hasColumn('company_settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
