<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_partners', function (Blueprint $table): void {
            $table->string('preferred_template_family', 32)->nullable();
            $table->jsonb('document_preferences')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('business_partners', function (Blueprint $table): void {
            $table->dropColumn(['preferred_template_family', 'document_preferences']);
        });
    }
};
