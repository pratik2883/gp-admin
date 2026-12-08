<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Modify referrals.status from ENUM to VARCHAR(50) to support 'ipd' and
        // future custom statuses safely. MySQL-only: SQLite has no `MODIFY
        // COLUMN` syntax, and skipping it there keeps the sqlite test schema
        // bootable (SQLite stores enum columns as varchar and does not enforce
        // the enum list).
        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE referrals MODIFY status VARCHAR(50) NOT NULL DEFAULT 'sent'");
        } else {
            Schema::table('referrals', function (Blueprint $table) {
                $table->string('status', 50)->default('sent')->change();
            });
        }

        // 2. Add ipd_at timestamp if not exists
        if (! Schema::hasColumn('referrals', 'ipd_at')) {
            Schema::table('referrals', function (Blueprint $table) {
                $table->timestamp('ipd_at')->nullable()->after('consulted_at');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('referrals', 'ipd_at')) {
            Schema::table('referrals', function (Blueprint $table) {
                $table->dropColumn('ipd_at');
            });
        }

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement("ALTER TABLE referrals MODIFY status ENUM('sent','accepted','consulted','closed') NOT NULL DEFAULT 'sent'");
        }
    }
};
