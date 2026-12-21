<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('public_inquiries', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('inquiry_type', 32); // demo | sales | partnership | contact | support
            $table->string('full_name', 120);
            $table->string('company_name', 160)->nullable();
            $table->string('email', 160);
            $table->string('phone', 40)->nullable();
            $table->string('country', 80)->nullable();
            $table->text('message');
            $table->boolean('privacy_consent')->default(false);
            $table->string('status', 24)->default('new'); // new | reviewed | scheduled | closed
            $table->string('ip_address', 45)->nullable();
            $table->timestampsTz();

            $table->index(['inquiry_type', 'status'], 'idx_public_inquiries_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('public_inquiries');
    }
};
