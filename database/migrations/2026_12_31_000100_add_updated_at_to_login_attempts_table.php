<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('login_attempts') && ! Schema::hasColumn('login_attempts', 'updated_at')) {
            Schema::table('login_attempts', function (Blueprint $table): void {
                $table->timestamp('updated_at')->nullable()->after('created_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('login_attempts') && Schema::hasColumn('login_attempts', 'updated_at')) {
            Schema::table('login_attempts', function (Blueprint $table): void {
                $table->dropColumn('updated_at');
            });
        }
    }
};
