<?php

namespace Database\Seeders;

use App\Models\ChecklistItem;
use App\Models\District;
use App\Models\Scheme;
use App\Models\SchemeRate;
use App\Models\Sector;
use App\Models\Stage;
use App\Models\Taluka;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Districts & Talukas (Category A & B)
        $districtsData = [
            'Ahmedabad' => [
                ['name' => 'Dholera', 'category' => 'A'],
                ['name' => 'Mandal', 'category' => 'A'],
                ['name' => 'Viramgam', 'category' => 'A'],
                ['name' => 'Detroj-Rampura', 'category' => 'A'],
                ['name' => 'Sanand', 'category' => 'B'],
                ['name' => 'Bavla', 'category' => 'B'],
                ['name' => 'Daskroi', 'category' => 'B'],
                ['name' => 'Dholka', 'category' => 'B'],
            ],
            'Rajkot' => [
                ['name' => 'Jasdan', 'category' => 'A'],
                ['name' => 'Vinchhiya', 'category' => 'A'],
                ['name' => 'Rajkot', 'category' => 'B'],
                ['name' => 'Lodhika', 'category' => 'B'],
                ['name' => 'Gondal', 'category' => 'B'],
                ['name' => 'Jetpur', 'category' => 'B'],
            ],
            'Morbi' => [
                ['name' => 'Halvad', 'category' => 'A'],
                ['name' => 'Maliya', 'category' => 'A'],
                ['name' => 'Morbi', 'category' => 'B'],
                ['name' => 'Wankaner', 'category' => 'B'],
                ['name' => 'Tankara', 'category' => 'B'],
            ],
            'Surat' => [
                ['name' => 'Umarpada', 'category' => 'A'],
                ['name' => 'Mandvi', 'category' => 'A'],
                ['name' => 'Mangrol', 'category' => 'A'],
                ['name' => 'Choryasi', 'category' => 'B'],
                ['name' => 'Olpad', 'category' => 'B'],
                ['name' => 'Kamrej', 'category' => 'B'],
            ],
            'Vadodara' => [
                ['name' => 'Desar', 'category' => 'A'],
                ['name' => 'Sinor', 'category' => 'A'],
                ['name' => 'Savli', 'category' => 'B'],
                ['name' => 'Waghodia', 'category' => 'B'],
                ['name' => 'Padra', 'category' => 'B'],
            ],
            'Bharuch' => [
                ['name' => 'Jambusar', 'category' => 'A'],
                ['name' => 'Netrang', 'category' => 'A'],
                ['name' => 'Valia', 'category' => 'A'],
                ['name' => 'Vagra (Dahej)', 'category' => 'B'],
                ['name' => 'Ankleshwar', 'category' => 'B'],
                ['name' => 'Bharuch', 'category' => 'B'],
            ],
            'Kutch' => [
                ['name' => 'Lakhpat', 'category' => 'A'],
                ['name' => 'Abdasa', 'category' => 'A'],
                ['name' => 'Rapar', 'category' => 'A'],
                ['name' => 'Bhachau', 'category' => 'A'],
                ['name' => 'Mundra', 'category' => 'B'],
                ['name' => 'Anjar', 'category' => 'B'],
                ['name' => 'Gandhidham', 'category' => 'B'],
                ['name' => 'Bhuj', 'category' => 'B'],
            ],
            'Mehsana' => [
                ['name' => 'Becharaji', 'category' => 'A'],
                ['name' => 'Satlasana', 'category' => 'A'],
                ['name' => 'Kadi', 'category' => 'B'],
                ['name' => 'Mehsana', 'category' => 'B'],
            ],
            'Gandhinagar' => [
                ['name' => 'Mansa', 'category' => 'A'],
                ['name' => 'Kalol', 'category' => 'B'],
                ['name' => 'Gandhinagar', 'category' => 'B'],
            ],
            'Valsad' => [
                ['name' => 'Dharampur', 'category' => 'A'],
                ['name' => 'Kaprada', 'category' => 'A'],
                ['name' => 'Vapi', 'category' => 'B'],
                ['name' => 'Umbergaon', 'category' => 'B'],
            ],
            'Banaskantha' => [
                ['name' => 'Tharad', 'category' => 'A'],
                ['name' => 'Vav', 'category' => 'A'],
                ['name' => 'Palanpur', 'category' => 'B'],
                ['name' => 'Deesa', 'category' => 'B'],
            ],
            'Bhavnagar' => [
                ['name' => 'Mahuva', 'category' => 'A'],
                ['name' => 'Talaja', 'category' => 'A'],
                ['name' => 'Bhavnagar', 'category' => 'B'],
                ['name' => 'Sihor', 'category' => 'B'],
            ],
        ];

        foreach ($districtsData as $distName => $talukas) {
            $district = District::firstOrCreate(
                ['name' => $distName],
                ['code' => strtoupper(substr($distName, 0, 3)), 'is_active' => true]
            );
            foreach ($talukas as $t) {
                Taluka::firstOrCreate(
                    ['district_id' => $district->id, 'name' => $t['name']],
                    ['category' => $t['category'], 'is_active' => true]
                );
            }
        }

        // 2. Sectors (General, 16 Thrust, Selected Thrust)
        $sectors = [
            ['name' => 'General Manufacturing', 'track' => 'general', 'requires_etp_cetp' => false],
            ['name' => 'Chemicals & Petrochemicals', 'track' => 'thrust', 'requires_etp_cetp' => true],
            ['name' => 'Pharmaceuticals & APIs', 'track' => 'thrust', 'requires_etp_cetp' => true],
            ['name' => 'Ceramics & Sanitaryware', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Auto & Auto Components', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Textiles & Technical Textiles', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Engineering & Capital Goods', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Green Energy & Renewables', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Electronics & Semiconductors', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Food & Agro Processing', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Plastics & Polymers', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Gems & Jewellery', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Medical Devices', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Aerospace & Defence', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Biotechnology', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'Paper, Pulp & Packaging', 'track' => 'thrust', 'requires_etp_cetp' => false],
            ['name' => 'EV & Battery Manufacturing', 'track' => 'thrust', 'requires_etp_cetp' => false],
            // Selected Thrust (applies to ALL sizes including MSME)
            ['name' => 'Sports Goods', 'track' => 'selected_thrust', 'requires_etp_cetp' => false],
            ['name' => 'Toys Manufacturing', 'track' => 'selected_thrust', 'requires_etp_cetp' => false],
            ['name' => 'Footwear', 'track' => 'selected_thrust', 'requires_etp_cetp' => false],
            ['name' => 'Robots & Automation', 'track' => 'selected_thrust', 'requires_etp_cetp' => false],
            ['name' => 'Drones & UAVs', 'track' => 'selected_thrust', 'requires_etp_cetp' => false],
        ];
        foreach ($sectors as $s) {
            Sector::firstOrCreate(['name' => $s['name']], $s);
        }

        // 3. Schemes
        $vgip = Scheme::firstOrCreate(
            ['code' => 'VGIP26'],
            [
                'name' => 'Viksit Gujarat Industrial Policy 2026 (Choose Your Incentive)',
                'description' => 'Main capital, interest & power tariff assistance scheme under GIP 2026.',
                'is_addon' => false,
                'effective_from' => '2026-06-01',
                'effective_to' => '2031-05-31',
                'is_active' => true,
            ]
        );

        $addons = [
            'ADD_EPF' => 'EPF Reimbursement',
            'ADD_ZED' => 'Quality Certification (incl. ZED)',
            'ADD_ERP' => 'ERP & Industry 4.0',
            'ADD_TECH' => 'Technology Acquisition',
            'ADD_PATENT' => 'Patents / IP Registration',
            'ADD_AUDIT' => 'Energy & Water Audit',
            'ADD_SME' => 'SME Exchange Listing',
            'ADD_CGTMSE' => 'CGTMSE Guarantee Fee',
            'ADD_POWER_CONN' => 'Power Connection Charges',
            'ADD_SHED' => 'GIDC Shed Rent Assistance',
            'ADD_STAMP' => 'Stamp Duty & Training (Thrust Extras)',
        ];
        foreach ($addons as $code => $name) {
            Scheme::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'is_addon' => true, 'effective_from' => '2026-06-01', 'effective_to' => '2031-05-31', 'is_active' => true]
            );
        }

        // 4. Scheme Rates (PDF Pages 4-5)
        $rates = [
            // Micro - General
            ['micro', 'general', 'A', 35, 1, true, 7, 1, 5, 10, 2, 5, 25, 0, 37, 2, null, 45],
            ['micro', 'general', 'B', 25, 1, true, 7, 1, 5, 10, 1, 5, 25, 0, 27, 2, null, 35],
            // Small & Medium - General
            ['small', 'general', 'A', 35, 5, false, 7, 1, 5, 10, 2, 5, 25, 9, null, null, null, 45],
            ['small', 'general', 'B', 25, 5, false, 7, 1, 5, 10, 1, 5, 25, 7, null, null, null, 35],
            ['medium', 'general', 'A', 35, 5, false, 7, 1, 5, 10, 2, 5, 25, 9, null, null, null, 45],
            ['medium', 'general', 'B', 25, 5, false, 7, 1, 5, 10, 1, 5, 25, 7, null, null, null, 35],
            // MSME - Selected Thrust
            ['micro', 'selected_thrust', 'A', 35, 1, true, 7, 1, 5, 20, 2, 5, 20, 10, null, null, null, 50],
            ['micro', 'selected_thrust', 'B', 30, 1, true, 7, 1, 5, 20, 1, 5, 20, 9, null, null, null, 45],
            ['small', 'selected_thrust', 'A', 35, 5, false, 7, 1, 5, 20, 2, 5, 20, 10, null, null, null, 50],
            ['small', 'selected_thrust', 'B', 30, 5, false, 7, 1, 5, 20, 1, 5, 20, 9, null, null, null, 45],
            ['medium', 'selected_thrust', 'A', 35, 5, false, 7, 1, 5, 20, 2, 5, 20, 10, null, null, null, 50],
            ['medium', 'selected_thrust', 'B', 30, 5, false, 7, 1, 5, 20, 1, 5, 20, 9, null, null, null, 45],
            // Large - General
            ['large', 'general', 'A', 15, 10, false, 7, 1, 5, 10, 2, 5, 10, 2.0, null, null, 150, 20],
            ['large', 'general', 'B', 10, 10, false, 7, 1, 5, 10, 1, 5, 10, 1.5, null, null, 150, 15],
            // Large - Thrust
            ['large', 'thrust', 'A', 25, 8, false, 7, 1, 5, 15, 2, 5, 15, 4.5, null, null, 300, 35],
            ['large', 'thrust', 'B', 15, 8, false, 7, 1, 5, 15, 1, 5, 15, 3.5, null, null, 300, 25],
            // Mega - Thrust
            ['mega', 'thrust', 'A', 25, 10, false, 7, 1, 5, 15, 2, 5, 15, 3.5, null, null, 750, 35],
            ['mega', 'thrust', 'B', 20, 10, false, 7, 1, 5, 15, 1, 5, 15, 3.0, null, null, 750, 30],
            // Ultra-Mega - Thrust
            ['ultra_mega', 'thrust', 'A', 30, 12, false, 7, 1, 5, 15, 2, 5, 15, 3.5, null, null, 1250, 40],
            ['ultra_mega', 'thrust', 'B', 25, 12, false, 7, 1, 5, 15, 1, 5, 15, 3.0, null, null, 1250, 35],
            // Large/Mega/Ultra-Mega - Selected Thrust
            ['large', 'selected_thrust', 'A', 35, 8, false, 7, 1, 5, 20, 2, 5, 20, 6.25, null, null, 300, 50],
            ['large', 'selected_thrust', 'B', 30, 8, false, 7, 1, 5, 20, 1, 5, 20, 5.60, null, null, 300, 45],
            ['mega', 'selected_thrust', 'A', 35, 10, false, 7, 1, 5, 20, 2, 5, 20, 5.00, null, null, 750, 50],
            ['mega', 'selected_thrust', 'B', 30, 10, false, 7, 1, 5, 20, 1, 5, 20, 4.50, null, null, 750, 45],
            ['ultra_mega', 'selected_thrust', 'A', 35, 12, false, 7, 1, 5, 20, 2, 5, 20, 4.20, null, null, 1250, 50],
            ['ultra_mega', 'selected_thrust', 'B', 30, 12, false, 7, 1, 5, 20, 1, 5, 20, 3.75, null, null, 1250, 45],
        ];

        foreach ($rates as $r) {
            SchemeRate::updateOrCreate(
                [
                    'scheme_id' => $vgip->id,
                    'unit_type' => $r[0],
                    'sector_track' => $r[1],
                    'taluka_category' => $r[2],
                ],
                [
                    'capital_subsidy_pct' => $r[3],
                    'capital_paid_over_years' => $r[4],
                    'capital_lump_sum_year1' => $r[5],
                    'interest_subsidy_pct' => $r[6],
                    'interest_extra_special_pct' => $r[7],
                    'interest_years' => $r[8],
                    'interest_cap_pct' => $r[9],
                    'power_rate_per_unit' => $r[10],
                    'power_years' => $r[11],
                    'power_cap_pct' => $r[12],
                    'annual_ceiling_pct' => $r[13],
                    'annual_ceiling_year1_pct' => $r[14],
                    'annual_ceiling_subsequent_pct' => $r[15],
                    'annual_ceiling_max_cr' => $r[16],
                    'overall_ceiling_pct' => $r[17],
                ]
            );
        }

        // 5. Stages (11 standard + 3 side states)
        $stages = [
            ['S01', 'Enquiry / lead', 1, 'partner', 2, 'Client, contact and project basics captured', false, false, false],
            ['S02', 'Eligibility assessment', 2, 'file_executive', 5, 'Sector, MSME class, taluka category, thrust-sector flag, eFCI estimate, recommended incentive mix', false, false, false],
            ['S03', 'Engagement and fees', 3, 'partner', 3, 'Agreement signed, fee terms and advance recorded', false, false, true],
            ['S04', 'Document collection', 4, 'document_staff', 15, 'Document checklist 100% received and verified', false, false, false],
            ['S05', 'Application preparation', 5, 'file_executive', 7, 'Forms, CA certificate, eFCI working and bank sanction ready', false, false, false],
            ['S06', 'Application filed', 6, 'file_executive', 1, 'Portal acknowledgement / application number and filing date saved', false, false, false],
            ['S07', 'Scrutiny and queries', 7, 'file_executive', 15, 'Every query logged with a reply date; none open', false, true, false],
            ['S08', 'Inspection / verification', 8, 'file_executive', null, 'Inspection date and outcome recorded', false, false, false],
            ['S09', 'PEC / FEC (eligibility certificates)', 9, 'partner', null, 'Letter number, date and sanctioned amount per component saved', false, false, true],
            ['S10', 'Claims and disbursement', 10, 'accounts', null, 'Each claim filed and each amount received is logged per component', false, true, false],
            ['S11', 'Closed', 11, 'partner', null, 'All instalments received and final fee collected', false, false, true],
            ['ON_HOLD', 'On hold', 91, 'partner', null, 'Reason required', true, false, false],
            ['REJECTED', 'Rejected', 92, 'partner', null, 'Reason required', true, false, false],
            ['DROPPED', 'Dropped', 93, 'partner', null, 'Reason required', true, false, false],
        ];

        foreach ($stages as $st) {
            Stage::updateOrCreate(
                ['code' => $st[0]],
                [
                    'name' => $st[1],
                    'sort_order' => $st[2],
                    'owner_role' => $st[3],
                    'sla_days' => $st[4],
                    'exit_criteria_summary' => $st[5],
                    'is_side_state' => $st[6],
                    'is_repeatable' => $st[7],
                    'requires_partner_approval' => $st[8],
                ]
            );
        }

        // 6. Checklist Items for VGIP 2026
        $checklist = [
            ['Udyam Registration / IEM Certificate', 'Registration', true, false, 1],
            ['GST Registration Certificate', 'Registration', true, false, 2],
            ['PAN, Incorporation / Partnership Deed & MOA/AOA', 'Entity', true, false, 3],
            ['Land Ownership / GIDC Allotment / Registered Lease Deed', 'Land & Premises', true, false, 4],
            ['Term Loan Sanction Letter & Disbursement Statement', 'Finance', true, false, 5],
            ['Fixed Asset Register & Invoices/Payment Proofs (>= 01.01.2026)', 'EFCI', true, false, 6],
            ['CA Certificate for EFCI & Project Completion Certificate (PCC)', 'EFCI', true, false, 7],
            ['First Commercial Sale Invoice (DoCP Proof)', 'Commencement', true, false, 8],
            ['DISCOM Power Connection & Sub-meter Details', 'Power', true, false, 9],
            ['GPCB CTE / CCA & Captive ETP / CETP Membership', 'Compliance', false, true, 10],
            ['Workforce Domicile Declaration (85% General / 60% Managerial)', 'Compliance', true, true, 11],
        ];

        foreach ($checklist as $ci) {
            ChecklistItem::firstOrCreate(
                ['scheme_id' => $vgip->id, 'name' => $ci[0]],
                [
                    'category' => $ci[1],
                    'mandatory' => $ci[2],
                    'has_expiry' => $ci[3],
                    'sort_order' => $ci[4],
                ]
            );
        }

        // 7. Users across all roles
        $users = [
            ['name' => 'Rajesh Patel (Super Admin)', 'email' => 'admin@vgipmis.in', 'role' => User::ROLE_SUPER_ADMIN, 'phone' => '9825000001'],
            ['name' => 'Meera Shah (Partner)', 'email' => 'partner@vgipmis.in', 'role' => User::ROLE_PARTNER, 'phone' => '9825000002'],
            ['name' => 'Karan Desai (File Executive)', 'email' => 'exec1@vgipmis.in', 'role' => User::ROLE_FILE_EXECUTIVE, 'phone' => '9825000003'],
            ['name' => 'Priya Joshi (Document Staff)', 'email' => 'docs@vgipmis.in', 'role' => User::ROLE_DOCUMENT_STAFF, 'phone' => '9825000004'],
            ['name' => 'Amit Mehta (Accounts)', 'email' => 'accounts@vgipmis.in', 'role' => User::ROLE_ACCOUNTS, 'phone' => '9825000005'],
        ];

        foreach ($users as $u) {
            User::firstOrCreate(
                ['email' => $u['email']],
                [
                    'name' => $u['name'],
                    'password' => Hash::make('password'),
                    'role' => $u['role'],
                    'phone' => $u['phone'],
                    'is_active' => true,
                ]
            );
        }
    }
}
