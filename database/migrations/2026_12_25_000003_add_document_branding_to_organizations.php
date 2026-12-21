<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organizations', function (Blueprint $table): void {
            $table->string('document_template_family', 32)->default('international_trade');
            $table->string('brand_primary_color', 16)->default('#102B46');
            $table->string('brand_accent_color', 16)->default('#087F70');
            $table->string('logo_placement', 16)->default('left');
            $table->string('stamp_object_key', 255)->nullable();
            $table->string('signature_object_key', 255)->nullable();
            $table->string('signatory_name', 160)->nullable();
            $table->string('signatory_designation', 120)->nullable();
            $table->string('default_bank_name', 160)->nullable();
            $table->string('default_bank_account_name', 160)->nullable();
            $table->string('default_bank_account_number', 80)->nullable();
            $table->string('default_bank_ifsc_swift', 80)->nullable();
            $table->string('default_bank_branch', 160)->nullable();
            $table->text('document_header_text')->nullable();
            $table->text('document_footer_text')->nullable();
            $table->text('document_declaration_text')->nullable();
            $table->boolean('show_stamp_on_documents')->default(true);
            $table->boolean('show_signature_on_documents')->default(true);
        });

        Schema::table('document_records', function (Blueprint $table): void {
            $table->string('template_family', 32)->nullable();
            $table->jsonb('branding_snapshot')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('document_records', function (Blueprint $table): void {
            $table->dropColumn(['template_family', 'branding_snapshot']);
        });

        Schema::table('organizations', function (Blueprint $table): void {
            $table->dropColumn([
                'document_template_family',
                'brand_primary_color',
                'brand_accent_color',
                'logo_placement',
                'stamp_object_key',
                'signature_object_key',
                'signatory_name',
                'signatory_designation',
                'default_bank_name',
                'default_bank_account_name',
                'default_bank_account_number',
                'default_bank_ifsc_swift',
                'default_bank_branch',
                'document_header_text',
                'document_footer_text',
                'document_declaration_text',
                'show_stamp_on_documents',
                'show_signature_on_documents',
            ]);
        });
    }
};
