<?php

declare(strict_types=1);

namespace App\Modules\Tenancy\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Concurrency-safe tenant document sequence allocator using SELECT ... FOR UPDATE.
 */
final class DocumentSequenceService
{
    public function nextNumber(
        string $tenantId,
        string $financialYearId,
        string $documentType,
        string $prefix,
        ?string $branchId = null,
        int $padding = 4,
    ): string {
        return DB::transaction(function () use ($tenantId, $financialYearId, $documentType, $prefix, $branchId, $padding): string {
            $query = DB::table('document_sequences')
                ->where('tenant_id', $tenantId)
                ->where('financial_year_id', $financialYearId)
                ->where('document_type', $documentType)
                ->where('prefix', $prefix);

            if ($branchId === null) {
                $query->whereNull('branch_id');
            } else {
                $query->where('branch_id', $branchId);
            }

            $sequence = $query->lockForUpdate()->first();

            if ($sequence === null) {
                $id = (string) Str::uuid7();
                // Atomic insert avoids cold-start race when 50+ callers lock 0 rows simultaneously.
                DB::table('document_sequences')->insertOrIgnore([
                    'id' => $id,
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'financial_year_id' => $financialYearId,
                    'document_type' => $documentType,
                    'prefix' => $prefix,
                    'suffix' => '',
                    'padding' => $padding,
                    'next_number' => 1,
                    'created_at' => now('UTC'),
                    'updated_at' => now('UTC'),
                ]);

                $sequence = $query->lockForUpdate()->first();
                if ($sequence === null) {
                    throw new \RuntimeException('Failed to initialize document sequence lock.');
                }
            }

            $allocated = (int) $sequence->next_number;
            $padding = (int) $sequence->padding;
            $suffix = (string) $sequence->suffix;

            DB::table('document_sequences')
                ->where('id', $sequence->id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'next_number' => $allocated + 1,
                    'updated_at' => now('UTC'),
                ]);

            return $prefix.str_pad((string) $allocated, $padding, '0', STR_PAD_LEFT).$suffix;
        });
    }
}
