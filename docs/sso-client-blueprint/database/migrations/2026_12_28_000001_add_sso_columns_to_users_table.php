<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'sso_id')) {
                $table->uuid('sso_id')->nullable()->unique()->after('id');
            }

            if (! Schema::hasColumn('users', 'role')) {
                $table->string('role', 64)->default('staff')->after('email');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'sso_id')) {
                $table->dropUnique(['sso_id']);
                $table->dropColumn('sso_id');
            }

            if (Schema::hasColumn('users', 'role')) {
                $table->dropColumn('role');
            }
        });
    }
};
