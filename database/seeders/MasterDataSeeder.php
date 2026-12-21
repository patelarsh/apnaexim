<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds verified foundational reference standards only (ISO-3166, ISO-4217, ICC Incoterms 2020,
 * metric UOMs, nominal container dimensions). Does NOT seed fabricated live FX rates or tax rates.
 */
final class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $now = now('UTC');

        $countries = [
            ['IN', 'IND', 'India', '+91'],
            ['US', 'USA', 'United States', '+1'],
            ['AE', 'ARE', 'United Arab Emirates', '+971'],
            ['GB', 'GBR', 'United Kingdom', '+44'],
            ['DE', 'DEU', 'Germany', '+49'],
            ['NL', 'NLD', 'Netherlands', '+31'],
            ['FR', 'FRA', 'France', '+33'],
            ['ES', 'ESP', 'Spain', '+34'],
            ['IT', 'ITA', 'Italy', '+39'],
            ['SG', 'SGP', 'Singapore', '+65'],
            ['MY', 'MYS', 'Malaysia', '+60'],
            ['VN', 'VNM', 'Vietnam', '+84'],
            ['ID', 'IDN', 'Indonesia', '+62'],
            ['SA', 'SAU', 'Saudi Arabia', '+966'],
            ['OM', 'OMN', 'Oman', '+968'],
            ['QA', 'QAT', 'Qatar', '+974'],
            ['AU', 'AUS', 'Australia', '+61'],
            ['CA', 'CAN', 'Canada', '+1'],
            ['JP', 'JPN', 'Japan', '+81'],
            ['KR', 'KOR', 'South Korea', '+82'],
            ['ZA', 'ZAF', 'South Africa', '+27'],
            ['KE', 'KEN', 'Kenya', '+254'],
            ['EG', 'EGY', 'Egypt', '+20'],
            ['BR', 'BRA', 'Brazil', '+55'],
        ];

        foreach ($countries as [$code, $iso3, $name, $phone]) {
            DB::table('countries')->updateOrInsert(
                ['code' => $code],
                [
                    'iso3' => $iso3,
                    'name' => $name,
                    'phone_code' => $phone,
                    'is_active' => true,
                    'source_reference' => 'ISO 3166-1 (partial trade starter set)',
                    'dataset_version' => '2026.1',
                    'updated_at' => $now,
                    'created_at' => $now,
                ],
            );
        }

        $indianStates = [
            ['GJ', 'Gujarat'], ['MH', 'Maharashtra'], ['RJ', 'Rajasthan'], ['MP', 'Madhya Pradesh'],
            ['KL', 'Kerala'], ['TN', 'Tamil Nadu'], ['KA', 'Karnataka'], ['AP', 'Andhra Pradesh'],
            ['TS', 'Telangana'], ['UP', 'Uttar Pradesh'], ['DL', 'Delhi'], ['WB', 'West Bengal'],
            ['PB', 'Punjab'], ['HR', 'Haryana'],
        ];
        foreach ($indianStates as [$code, $name]) {
            $exists = DB::table('regions')->where('country_code', 'IN')->where('code', $code)->exists();
            if (! $exists) {
                DB::table('regions')->insert([
                    'id' => (string) Str::uuid7(),
                    'country_code' => 'IN',
                    'code' => $code,
                    'name' => $name,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $currencies = [
            ['INR', 'Indian Rupee', '₹', 2],
            ['USD', 'US Dollar', '$', 2],
            ['EUR', 'Euro', '€', 2],
            ['GBP', 'Pound Sterling', '£', 2],
            ['AED', 'UAE Dirham', 'AED', 2],
            ['SGD', 'Singapore Dollar', 'S$', 2],
            ['AUD', 'Australian Dollar', 'A$', 2],
            ['CAD', 'Canadian Dollar', 'C$', 2],
            ['SAR', 'Saudi Riyal', 'SAR', 2],
            ['JPY', 'Japanese Yen', '¥', 0],
        ];
        foreach ($currencies as [$code, $name, $symbol, $decimals]) {
            DB::table('currencies')->updateOrInsert(
                ['code' => $code],
                [
                    'name' => $name,
                    'symbol' => $symbol,
                    'decimal_places' => $decimals,
                    'is_active' => true,
                    'source_reference' => 'ISO 4217',
                    'created_at' => $now,
                    'updated_at' => $now,
                ],
            );
        }

        $locations = [
            ['seaport', 'IN', 'INMUN', 'INMUN', 'Mundra Port'],
            ['seaport', 'IN', 'INNSA', 'INNSA', 'Nhava Sheva (JNPT)'],
            ['seaport', 'IN', 'INCOK', 'INCOK', 'Cochin Port'],
            ['seaport', 'IN', 'INMAA', 'INMAA', 'Chennai Port'],
            ['seaport', 'IN', 'INTUT', 'INTUT', 'Tuticorin (V.O.C.) Port'],
            ['seaport', 'AE', 'AEJEA', 'AEJEA', 'Jebel Ali Port'],
            ['seaport', 'NL', 'NLRTM', 'NLRTM', 'Port of Rotterdam'],
            ['seaport', 'DE', 'DEHAM', 'DEHAM', 'Port of Hamburg'],
            ['seaport', 'US', 'USNYC', 'USNYC', 'Port of New York and New Jersey'],
            ['seaport', 'US', 'USLAX', 'USLAX', 'Port of Los Angeles'],
            ['seaport', 'SG', 'SGSIN', 'SGSIN', 'Port of Singapore'],
            ['seaport', 'GB', 'GBFXT', 'GBFXT', 'Port of Felixstowe'],
            ['airport', 'IN', 'INBOM', 'BOM', 'Chhatrapati Shivaji Intl Airport (Mumbai)'],
            ['airport', 'IN', 'INDEL', 'DEL', 'Indira Gandhi Intl Airport (Delhi)'],
            ['airport', 'IN', 'INAMD', 'AMD', 'Sardar Vallabhbhai Patel Intl Airport (Ahmedabad)'],
            ['airport', 'AE', 'AEDXB', 'DXB', 'Dubai International Airport'],
            ['airport', 'DE', 'DEFRA', 'FRA', 'Frankfurt Airport'],
            ['icd', 'IN', 'INKHD', 'INKHD', 'ICD Khodiyar (Ahmedabad)'],
            ['icd', 'IN', 'INTKD', 'INTKD', 'ICD Tughlakabad (Delhi)'],
            ['icd', 'IN', 'INSAN', 'INSAN', 'ICD Sanand'],
        ];
        foreach ($locations as [$type, $country, $unlocode, $code, $name]) {
            $exists = DB::table('locations')->whereNull('tenant_id')->where('code', $code)->where('location_type', $type)->exists();
            if (! $exists) {
                DB::table('locations')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => null,
                    'location_type' => $type,
                    'country_code' => $country,
                    'un_locode' => $unlocode,
                    'code' => $code,
                    'name' => $name,
                    'is_active' => true,
                    'source_reference' => 'UN/LOCODE reference starter set',
                    'dataset_version' => '2026.1',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $uoms = [
            ['KG', 'Kilogram', 'mass', 'KG', '1.000000'],
            ['MT', 'Metric Tonne', 'mass', 'KG', '1000.000000'],
            ['G', 'Gram', 'mass', 'KG', '0.001000'],
            ['LB', 'Pound (Avoirdupois)', 'mass', 'KG', '0.453592'],
            ['CTN', 'Carton', 'count', 'CTN', '1.000000'],
            ['BAG', 'Bag', 'count', 'BAG', '1.000000'],
            ['PCS', 'Pieces', 'count', 'PCS', '1.000000'],
            ['PLT', 'Pallet', 'count', 'PLT', '1.000000'],
            ['CBM', 'Cubic Meter', 'volume', 'CBM', '1.000000'],
            ['LTR', 'Litre', 'volume', 'CBM', '0.001000'],
        ];
        foreach ($uoms as [$code, $name, $cat, $base, $factor]) {
            $exists = DB::table('uoms')->whereNull('tenant_id')->where('code', $code)->exists();
            if (! $exists) {
                DB::table('uoms')->insert([
                    'id' => (string) Str::uuid7(),
                    'tenant_id' => null,
                    'code' => $code,
                    'name' => $name,
                    'category' => $cat,
                    'base_uom_code' => $base,
                    'conversion_factor' => $factor,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        // ICC Incoterms 2020 with exact transport-mode eligibility and seller cost buckets.
        $incoterms = [
            ['EXW', 'Ex Works', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling']],
            ['FCA', 'Free Carrier', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation']],
            ['CPT', 'Carriage Paid To', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight']],
            ['CIP', 'Carriage and Insurance Paid To', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight', 'insurance']],
            ['DAP', 'Delivered at Place', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight', 'insurance', 'destination_charges']],
            ['DPU', 'Delivered at Place Unloaded', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight', 'insurance', 'destination_charges', 'unloading']],
            ['DDP', 'Delivered Duty Paid', 'all_modes', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight', 'insurance', 'destination_charges', 'import_duty']],
            ['FAS', 'Free Alongside Ship', 'sea_inland_waterway', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'customs_clearance', 'documentation']],
            ['FOB', 'Free On Board', 'sea_inland_waterway', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling']],
            ['CFR', 'Cost and Freight', 'sea_inland_waterway', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight']],
            ['CIF', 'Cost, Insurance and Freight', 'sea_inland_waterway', ['procurement', 'processing', 'packaging', 'labeling', 'inland_transport', 'loading', 'customs_clearance', 'documentation', 'port_handling', 'freight', 'insurance']],
        ];
        foreach ($incoterms as [$code, $name, $modes, $sellerBuckets]) {
            $this->upsertMaster('incoterm', $code, $name, ['transport_modes' => $modes, 'seller_cost_buckets' => $sellerBuckets], 'ICC Incoterms 2020', $now);
        }

        // Standard nominal container internal specs (estimates only; confirm with carrier booking).
        $containers = [
            ['20GP', '20ft General Purpose', ['length_cm' => 589, 'width_cm' => 235, 'height_cm' => 239, 'usable_cbm_est' => '28.0000', 'nominal_cbm' => '33.2000', 'max_payload_kg' => '28200.0000', 'tare_kg' => '2200.0000']],
            ['40GP', '40ft General Purpose', ['length_cm' => 1203, 'width_cm' => 235, 'height_cm' => 239, 'usable_cbm_est' => '58.0000', 'nominal_cbm' => '67.7000', 'max_payload_kg' => '26700.0000', 'tare_kg' => '3700.0000']],
            ['40HC', '40ft High Cube', ['length_cm' => 1203, 'width_cm' => 235, 'height_cm' => 269, 'usable_cbm_est' => '68.0000', 'nominal_cbm' => '76.4000', 'max_payload_kg' => '26500.0000', 'tare_kg' => '3900.0000']],
            ['20RF', '20ft Reefer', ['length_cm' => 544, 'width_cm' => 229, 'height_cm' => 227, 'usable_cbm_est' => '25.0000', 'nominal_cbm' => '28.3000', 'max_payload_kg' => '27400.0000', 'tare_kg' => '3080.0000']],
        ];
        foreach ($containers as [$code, $name, $attrs]) {
            $this->upsertMaster('container_type', $code, $name, $attrs, 'ISO 6346 nominal estimate (verify with carrier)', $now);
        }

        $simpleMasters = [
            'shipment_mode' => [['SEA', 'Sea Freight'], ['AIR', 'Air Freight'], ['ROAD', 'Road Transport'], ['RAIL', 'Rail Transport'], ['MULTIMODAL', 'Multimodal'], ['COURIER', 'Courier']],
            'payment_term' => [['ADV', '100% Advance'], ['TT_30_70', '30% Advance, 70% against BL copy'], ['LC_SIGHT', 'Irrevocable LC at Sight'], ['DP', 'Documents Against Payment (DP)'], ['DA_30', 'Documents Against Acceptance (DA 30 days)'], ['NET_30', 'Open Account Net 30'], ['NET_60', 'Open Account Net 60']],
            'packaging_type' => [['PP_BAG', 'PP Woven Bag'], ['JUTE_BAG', 'Jute / Gunny Bag'], ['KRAFT_BAG', 'Multi-Wall Kraft Paper Bag'], ['CTN', 'Corrugated Carton'], ['DRUM', 'HDPE / Steel Drum'], ['PALLET', 'Wooden / Heat-Treated Pallet']],
            'document_type' => [
                ['QUOTATION', 'Quotation'], ['PROFORMA_INVOICE', 'Proforma Invoice'], ['COMMERCIAL_INVOICE', 'Commercial Invoice'],
                ['EXPORT_INVOICE', 'Export Invoice'], ['PACKING_LIST', 'Packing List'], ['COMBINED_INV_PL', 'Combined Invoice and Packing List'],
                ['SALES_CONTRACT', 'Sales Contract'], ['PURCHASE_ORDER', 'Purchase Order'], ['SHIPPING_INSTRUCTIONS', 'Shipping Instructions'],
                ['SHIPMENT_ADVICE', 'Shipment Advice'], ['BILL_OF_EXCHANGE', 'Bill of Exchange'], ['BANK_COVERING_LETTER', 'Bank Covering Letter'],
                ['DELIVERY_CHALLAN', 'Delivery Challan'], ['DEBIT_NOTE', 'Debit Note'], ['CREDIT_NOTE', 'Credit Note'],
            ],
            'expense_category' => [
                ['PROCUREMENT', 'Procurement Cost'], ['PROCESSING', 'Processing / Cleaning'], ['SORTING', 'Sorting & Grading'],
                ['PACKAGING', 'Packaging Material'], ['LABELING', 'Labeling & Printing'], ['PALLETIZATION', 'Palletization / Fumigation'],
                ['INLAND_TRANSPORT', 'Inland Transportation'], ['LOADING', 'Loading & Unloading'], ['CUSTOMS', 'Customs Clearance'],
                ['PORT_HANDLING', 'Port / Terminal Handling (THC)'], ['DOCUMENTATION', 'Documentation Charges'], ['INSPECTION', 'Inspection / Lab Testing'],
                ['CERTIFICATION', 'Certification Charges'], ['OCEAN_FREIGHT', 'Ocean Freight'], ['AIR_FREIGHT', 'Air Freight'],
                ['INSURANCE', 'Marine / Cargo Insurance'], ['DESTINATION', 'Destination Charges'], ['BANK_CHARGES', 'Bank Charges'],
                ['COMMISSION', 'Agent Commission'], ['FINANCING', 'Financing Cost'], ['CONTINGENCY', 'Contingency Allowance'], ['MISC', 'Miscellaneous'],
            ],
            'bank_charge_category' => [['SWIFT', 'SWIFT / Cable Charge'], ['LC_OPENING', 'LC Advising / Opening'], ['NEGOTIATION', 'Bill Negotiation Charge'], ['COLLECTION', 'Collection Handling']],
            'tax_category' => [['EXPORT_LUT', 'Zero-Rated Export (Under LUT)'], ['EXPORT_IGST', 'Zero-Rated Export (With IGST)'], ['DOMESTIC_GST', 'Domestic GST (rate configured per rule)']],
            'product_category' => [['SPICES', 'Spices & Herbs'], ['AGRI', 'Agricultural Commodities'], ['TEXTILES', 'Textiles & Apparel'], ['CHEMICALS', 'Industrial Chemicals'], ['CERAMICS', 'Ceramics & Building Materials'], ['ENGINEERING', 'Engineering Goods'], ['GENERAL', 'General Merchandise']],
            'industry_classification' => [['FOOD_AGRI', 'Food & Agriculture'], ['MANUFACTURING', 'Manufacturing'], ['TRADING', 'Merchant Trading'], ['PHARMA_CHEM', 'Chemicals & Pharma'], ['LOGISTICS', 'Freight & Logistics']],
        ];

        foreach ($simpleMasters as $type => $rows) {
            foreach ($rows as [$code, $name]) {
                $this->upsertMaster($type, $code, $name, null, 'ApnaExim baseline standard', $now);
            }
        }
    }

    /**
     * @param  array<string, mixed>|null  $attributes
     */
    private function upsertMaster(string $type, string $code, string $name, ?array $attributes, string $source, mixed $now): void
    {
        $exists = DB::table('master_records')
            ->whereNull('tenant_id')
            ->where('record_type', $type)
            ->where('code', $code)
            ->exists();

        if (! $exists) {
            DB::table('master_records')->insert([
                'id' => (string) Str::uuid7(),
                'tenant_id' => null,
                'record_type' => $type,
                'code' => $code,
                'name' => $name,
                'attributes' => $attributes !== null ? json_encode($attributes, JSON_THROW_ON_ERROR) : null,
                'is_active' => true,
                'source_reference' => $source,
                'dataset_version' => '2026.1',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
}
