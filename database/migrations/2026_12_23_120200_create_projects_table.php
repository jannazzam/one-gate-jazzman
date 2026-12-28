<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table): void {
            $table->uuidPrimary();
            $table->string('name', 120);
            $table->string('slug', 100)->unique();
            $table->string('base_url', 255);
            $table->string('sso_callback_url', 255);
            $table->string('client_key', 100)->unique();
            $table->text('client_secret');
            $table->string('icon', 255)->nullable();
            $table->string('description', 255)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->auditable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
