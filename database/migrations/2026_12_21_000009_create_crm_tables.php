<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Multi-role business partners: one company record can be buyer, consignee, supplier, etc.
        Schema::create('business_partners', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->string('company_name', 200);
            $table->string('legal_name', 200)->nullable();
            $table->char('country_code', 2)->default('IN');
            $table->string('email', 200)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website', 255)->nullable();
            $table->string('tax_id', 60)->nullable();
            $table->string('registration_number', 80)->nullable();
            $table->char('preferred_currency', 3)->default('USD');
            $table->string('payment_terms', 80)->nullable();
            $table->decimal('credit_limit', 18, 4)->nullable();
            $table->string('lead_status', 32)->default('active'); // lead, prospect, active, inactive
            $table->uuid('assigned_user_id')->nullable();
            $table->text('bank_details_encrypted')->nullable(); // Restricted access field
            $table->string('bank_last4', 4)->nullable();
            $table->text('internal_notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->softDeletesTz();
            $table->timestampsTz();

            $table->unique(['tenant_id', 'id'], 'uq_partners_tenant_id');
            $table->index(['tenant_id', 'company_name'], 'idx_partners_tenant_name');
            $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
        });

        Schema::create('partner_roles', function (Blueprint $table): void {
            $table->uuid('tenant_id');
            $table->uuid('partner_id');
            $table->string('role_code', 32); // lead, prospect, buyer, customer, supplier, manufacturer, consignee, notify_party, agent, forwarder, customs_broker, transporter, inspection_agency, bank
            $table->primary(['partner_id', 'role_code']);
            $table->foreign(['tenant_id', 'partner_id'])
                ->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
        });

        Schema::create('partner_contacts', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('partner_id');
            $table->string('full_name', 160);
            $table->string('designation', 120)->nullable();
            $table->string('email', 200)->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'partner_id'])
                ->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
        });

        Schema::create('partner_addresses', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('partner_id');
            $table->string('address_type', 24)->default('billing'); // billing, shipping, registered, factory
            $table->text('address_line');
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('postal_code', 24)->nullable();
            $table->char('country_code', 2)->default('IN');
            $table->boolean('is_default')->default(false);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'partner_id'])
                ->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
        });

        Schema::create('partner_activities', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->uuid('partner_id');
            $table->uuid('actor_user_id')->nullable();
            $table->string('activity_type', 32); // note, call, email, meeting, follow_up
            $table->text('summary');
            $table->date('follow_up_on')->nullable();
            $table->boolean('is_completed')->default(false);
            $table->timestampsTz();

            $table->foreign(['tenant_id', 'partner_id'])
                ->references(['tenant_id', 'id'])->on('business_partners')->cascadeOnDelete();
            $table->index(['tenant_id', 'partner_id', 'created_at'], 'idx_partner_act_lookup');
        });

        if (DB::connection()->getDriverName() === 'pgsql') {
            foreach (['business_partners', 'partner_roles', 'partner_contacts', 'partner_addresses', 'partner_activities'] as $tbl) {
                DB::statement("ALTER TABLE {$tbl} ENABLE ROW LEVEL SECURITY");
                DB::statement("ALTER TABLE {$tbl} FORCE ROW LEVEL SECURITY");
                DB::statement("CREATE POLICY tenant_isolation_{$tbl} ON {$tbl}
                    USING (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)
                    WITH CHECK (tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid)");
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('partner_activities');
        Schema::dropIfExists('partner_addresses');
        Schema::dropIfExists('partner_contacts');
        Schema::dropIfExists('partner_roles');
        Schema::dropIfExists('business_partners');
    }
};
