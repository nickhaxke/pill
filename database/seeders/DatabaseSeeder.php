<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Admission;
use App\Models\BehaviorIncident;
use App\Models\Centre;
use App\Models\Client;
use App\Models\ClientBelonging;
use App\Models\ClientGuardian;
use App\Models\DailyCentreHandover;
use App\Models\DailyRollCall;
use App\Models\Inquiry;
use App\Models\OpdConsultation;
use App\Models\ProgramSession;
use App\Models\RoomBed;
use App\Models\SessionAttendance;
use App\Models\SystemNotification;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $password = Hash::make('password');

        // 1. Seed 4 Sober House Centres
        $centresData = [
            [
                'code' => 'KIG-VIP',
                'name' => 'Kigamboni VIP Sober House',
                'tier' => 'vip',
                'region' => 'Dar es Salaam',
                'address' => 'Kigamboni, Dar es Salaam',
                'phone' => '+255 715 744 464',
                'bed_capacity' => 8,
            ],
            [
                'code' => 'KIG-ME',
                'name' => "Kigamboni Flagship Men's Centre",
                'tier' => 'standard_men',
                'region' => 'Dar es Salaam',
                'address' => 'Kibada, Kigamboni, Dar es Salaam',
                'phone' => '+255 715 744 464',
                'bed_capacity' => 12,
            ],
            [
                'code' => 'KIG-KE',
                'name' => "Kigamboni Women's Sanctuary",
                'tier' => 'standard_women',
                'region' => 'Dar es Salaam',
                'address' => 'Kigamboni, Dar es Salaam',
                'phone' => '+255 715 744 464',
                'bed_capacity' => 8,
            ],
            [
                'code' => 'MWZ-ME',
                'name' => 'Mwanza Lake Zone Centre',
                'tier' => 'standard_men',
                'region' => 'Mwanza',
                'address' => 'Mkolani / Buguku, Mwanza',
                'phone' => '+255 757 858 563',
                'bed_capacity' => 10,
            ],
        ];

        $centres = [];
        foreach ($centresData as $cData) {
            $centres[$cData['code']] = Centre::updateOrCreate(['code' => $cData['code']], $cData);
        }

        // 2. Seed Rooms & Beds per Centre
        foreach ($centres as $code => $centre) {
            $count = $centre->bed_capacity;
            for ($i = 1; $i <= $count; $i++) {
                $roomName = $code === 'KIG-VIP' ? sprintf('Suite %02d', $i) : 'Room '.(int) ceil($i / 2);
                $bedLabel = $code === 'KIG-VIP' ? 'Private Bed' : ($i % 2 === 1 ? 'Bed A' : 'Bed B');

                RoomBed::updateOrCreate(
                    [
                        'centre_id' => $centre->id,
                        'room_name' => $roomName,
                        'bed_label' => $bedLabel,
                    ],
                    [
                        'status' => 'available',
                        'is_active' => true,
                    ]
                );
            }
        }

        // 3. Seed Staff Across All 12 Roles (Global, Single-Centre & Rotating Multi-Centre)
        $staffSpecs = [
            [
                'name' => 'Bi. Pilli Director',
                'email' => 'director@shms.local',
                'phone' => '+255 715 744 464',
                'role' => UserRole::TopDirector,
                'lang' => 'en',
                'centres' => [],
            ],
            [
                'name' => 'Amina M. (Manager)',
                'email' => 'manager@shms.local',
                'phone' => '+255 712 100 200',
                'role' => UserRole::Manager,
                'lang' => 'en',
                'centres' => [],
            ],
            [
                'name' => 'Daniel M. (Program Manager)',
                'email' => 'program@shms.local',
                'phone' => '+255 712 150 250',
                'role' => UserRole::ProgramManager,
                'lang' => 'en',
                'centres' => [],
            ],
            [
                'name' => 'Salum K. (Asst Manager)',
                'email' => 'asst.manager@shms.local',
                'phone' => '+255 713 200 300',
                'role' => UserRole::AssistantManager,
                'lang' => 'en',
                'centres' => [],
            ],
            [
                'name' => 'Faraja N. (Accountant)',
                'email' => 'accountant@shms.local',
                'phone' => '+255 713 250 350',
                'role' => UserRole::Accountant,
                'lang' => 'en',
                'centres' => [],
            ],
            [
                'name' => 'Hassan J. (Head Supervisor)',
                'email' => 'sup.kigmen@shms.local',
                'phone' => '+255 714 300 400',
                'role' => UserRole::HeadSupervisor,
                'lang' => 'en',
                'centres' => ['KIG-ME'],
            ],
            [
                'name' => 'Grace L. (VIP Supervisor)',
                'email' => 'sup.kigvip@shms.local',
                'phone' => '+255 714 300 401',
                'role' => UserRole::HeadSupervisor,
                'lang' => 'en',
                'centres' => ['KIG-VIP'],
            ],
            [
                'name' => 'Zainab H. (Women Supervisor)',
                'email' => 'sup.kigwomen@shms.local',
                'phone' => '+255 714 300 402',
                'role' => UserRole::HeadSupervisor,
                'lang' => 'en',
                'centres' => ['KIG-KE'],
            ],
            [
                'name' => 'Joseph M. (Mwanza Supervisor)',
                'email' => 'sup.mwanza@shms.local',
                'phone' => '+255 757 858 563',
                'role' => UserRole::HeadSupervisor,
                'lang' => 'en',
                'centres' => ['MWZ-ME'],
            ],
            [
                'name' => 'Ibrahim T. (Asst Supervisor)',
                'email' => 'asst.sup@shms.local',
                'phone' => '+255 716 400 500',
                'role' => UserRole::AssistantSupervisor,
                'lang' => 'en',
                'centres' => ['KIG-ME'],
            ],
            [
                'name' => 'Mama Amina (Cook)',
                'email' => 'cook.kigmen@shms.local',
                'phone' => '+255 717 500 600',
                'role' => UserRole::Cook,
                'lang' => 'en',
                'centres' => ['KIG-ME'],
            ],
            [
                'name' => 'Dr. Mwamba (Doctor)',
                'email' => 'doctor@shms.local',
                'phone' => '+255 718 600 700',
                'role' => UserRole::Doctor,
                'lang' => 'en',
                'centres' => ['KIG-VIP', 'KIG-ME'],
            ],
            [
                'name' => 'Nurse Rehema (Mwanza)',
                'email' => 'nurse.mwanza@shms.local',
                'phone' => '+255 755 700 800',
                'role' => UserRole::Nurse,
                'lang' => 'en',
                'centres' => ['MWZ-ME'],
            ],
            [
                'name' => 'Dr. Neema K. (Psychologist)',
                'email' => 'psych@shms.local',
                'phone' => '+255 719 800 900',
                'role' => UserRole::Psychologist,
                'lang' => 'en',
                'centres' => ['KIG-VIP', 'KIG-ME', 'KIG-KE'],
            ],
            [
                'name' => 'Peter S. (Counsellor)',
                'email' => 'counsellor@shms.local',
                'phone' => '+255 719 900 950',
                'role' => UserRole::Counsellor,
                'lang' => 'en',
                'centres' => ['KIG-ME', 'KIG-VIP'],
            ],
        ];

        $users = [];
        foreach ($staffSpecs as $spec) {
            $user = User::updateOrCreate(
                ['email' => $spec['email']],
                [
                    'name' => $spec['name'],
                    'phone' => $spec['phone'],
                    'password' => $password,
                    'role_key' => $spec['role']->value,
                    'scope_mode' => $spec['role']->scopeMode(),
                    'preferred_lang' => $spec['lang'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $pivotData = [];
            foreach ($spec['centres'] as $idx => $code) {
                $pivotData[$centres[$code]->id] = ['is_primary' => $idx === 0];
            }
            $user->centres()->sync($pivotData);
            $users[$spec['email']] = $user;
        }

        // 4. Seed Sample Clients, Guardians, Admissions & Belongings
        $kigMen = $centres['KIG-ME'];
        $kigVip = $centres['KIG-VIP'];
        $kigWomen = $centres['KIG-KE'];
        $mwanza = $centres['MWZ-ME'];

        $sampleAdmissions = [
            [
                'code' => 'SH-KIG-2026-014',
                'name' => 'Juma M.',
                'alias' => 'KIG-014',
                'gender' => 'Male',
                'substance' => 'Alcohol & Cannabis',
                'allergies' => 'Penicillin',
                'centre' => $kigMen,
                'days_ago' => 46,
                'months' => 6,
                'guardian' => ['Mama Juma', 'Mother', '+255 715 331 014'],
                'belongings' => ['Tecno Smartphone (Safe)', 'TZS 45,000 Cash Deposit', 'NIDA National ID'],
            ],
            [
                'code' => 'SH-KIG-2026-022',
                'name' => 'Ali K.',
                'alias' => null,
                'gender' => 'Male',
                'substance' => 'Heroin (Unga)',
                'allergies' => null,
                'centre' => $kigMen,
                'days_ago' => 18,
                'months' => 6,
                'guardian' => ['Bakari K.', 'Uncle', '+255 714 442 022'],
                'belongings' => ['Wristwatch', 'Backpack & Clothes'],
            ],
            [
                'code' => 'SH-KIG-2026-027',
                'name' => 'Baraka J.',
                'alias' => null,
                'gender' => 'Male',
                'substance' => 'Cannabis (Bangi)',
                'allergies' => null,
                'centre' => $kigMen,
                'days_ago' => 29,
                'months' => 3,
                'guardian' => ['Joyce J.', 'Sister', '+255 754 881 027'],
                'belongings' => ['Samsung Phone (Safe)'],
            ],
            [
                'code' => 'SH-VIP-2026-004',
                'name' => 'David R.',
                'alias' => 'VIP-004',
                'gender' => 'Male',
                'substance' => 'Alcohol Dependency',
                'allergies' => 'Sulfa Drugs',
                'centre' => $kigVip,
                'days_ago' => 34,
                'months' => 3,
                'guardian' => ['Dr. Sarah R.', 'Spouse', '+255 784 990 004'],
                'belongings' => ['iPhone 15 (Safe)', 'Passport'],
            ],
            [
                'code' => 'SH-Wom-2026-009',
                'name' => 'Mariam S.',
                'alias' => 'KE-009',
                'gender' => 'Female',
                'substance' => 'Tramadol & Alcohol',
                'allergies' => null,
                'centre' => $kigWomen,
                'days_ago' => 21,
                'months' => 6,
                'guardian' => ['Halima S.', 'Mother', '+255 715 771 009'],
                'belongings' => ['Silver Ring (Safe)', 'Mobile Phone'],
            ],
            [
                'code' => 'SH-MWZ-2026-011',
                'name' => 'Emmanuel N.',
                'alias' => null,
                'gender' => 'Male',
                'substance' => 'Alcohol & Cannabis',
                'allergies' => null,
                'centre' => $mwanza,
                'days_ago' => 12,
                'months' => 3,
                'guardian' => ['Petro N.', 'Father', '+255 757 221 011'],
                'belongings' => ['Voter ID', 'Cash TZS 20,000'],
            ],
        ];

        $kigMenAdmissions = [];
        $headSupKigMen = $users['sup.kigmen@shms.local'];

        foreach ($sampleAdmissions as $idx => $item) {
            $client = Client::updateOrCreate(
                ['client_code' => $item['code']],
                [
                    'full_name' => $item['name'],
                    'alias_name' => $item['alias'],
                    'gender' => $item['gender'],
                    'phone' => '+255 700 000 10'.$idx,
                    'primary_substance' => $item['substance'],
                    'allergies' => $item['allergies'],
                    'status' => 'active',
                    'created_by' => $headSupKigMen->id,
                ]
            );

            ClientGuardian::updateOrCreate(
                ['client_id' => $client->id, 'is_primary' => true],
                [
                    'full_name' => $item['guardian'][0],
                    'relationship' => $item['guardian'][1],
                    'phone' => $item['guardian'][2],
                    'email' => 'guardian'.($idx + 1).'@example.tz',
                    'can_receive_reports' => true,
                    'can_authorize_discharge' => true,
                ]
            );

            $bed = RoomBed::where('centre_id', $item['centre']->id)
                ->where('status', 'available')
                ->orderBy('id')
                ->first();

            $admission = Admission::updateOrCreate(
                ['admission_code' => 'ADM-'.$item['code']],
                [
                    'client_id' => $client->id,
                    'centre_id' => $item['centre']->id,
                    'bed_id' => $bed?->id,
                    'admitted_at' => now()->subDays($item['days_ago'])->toDateString(),
                    'planned_months' => $item['months'],
                    'expected_discharge_at' => now()->subDays($item['days_ago'])->addMonths($item['months'])->toDateString(),
                    'admission_status' => 'active',
                    'screening_hiv' => 'done',
                    'screening_hep_b' => 'done',
                    'screening_tb_general' => 'done',
                    'intake_notes' => 'Confidential intake completed cleanly with authorized family orientation.',
                    'admitted_by' => $headSupKigMen->id,
                ]
            );

            if ($bed) {
                $bed->update(['status' => 'occupied']);
            }

            if ($admission->belongings()->count() === 0) {
                foreach ($item['belongings'] as $bName) {
                    ClientBelonging::create([
                        'admission_id' => $admission->id,
                        'item_name' => $bName,
                        'quantity' => 1,
                        'custody_status' => 'held_in_safe',
                        'logged_by' => $headSupKigMen->id,
                    ]);
                }
            }

            if ($item['centre']->id === $kigMen->id) {
                $kigMenAdmissions[] = $admission;
            }
        }

        // 5. Seed Inquiries & OPD Queue
        $inquiry = Inquiry::updateOrCreate(
            ['ref_code' => 'INQ-2026-089'],
            [
                'centre_id' => $kigMen->id,
                'caller_name' => 'Mzee Said',
                'caller_phone' => '+255 715 901 234',
                'relationship' => 'Father',
                'client_alias' => 'Nasri S.',
                'substance_concern' => 'Cannabis & Tramadol',
                'status' => 'consulted',
                'handled_by' => $headSupKigMen->id,
                'notes' => 'Family requested discreet intake assessment today.',
            ]
        );

        $opdClient = Client::updateOrCreate(
            ['client_code' => 'SH-OPD-2026-089'],
            [
                'full_name' => 'Nasri S.',
                'alias_name' => 'OPD-089',
                'gender' => 'Male',
                'primary_substance' => 'Cannabis & Tramadol',
                'status' => 'prospect',
                'created_by' => $headSupKigMen->id,
            ]
        );

        ClientGuardian::updateOrCreate(
            ['client_id' => $opdClient->id, 'is_primary' => true],
            [
                'full_name' => 'Mzee Said',
                'relationship' => 'Father',
                'phone' => '+255 715 901 234',
                'can_receive_reports' => true,
            ]
        );

        OpdConsultation::updateOrCreate(
            ['visit_no' => 'OPD-2026-089'],
            [
                'centre_id' => $kigMen->id,
                'client_id' => $opdClient->id,
                'inquiry_id' => $inquiry->id,
                'visit_date' => today()->toDateString(),
                'consultation_status' => 'in_consultation',
                'billing_clearance_status' => 'paid',
                'consultation_fee_amount' => 50000,
                'triage_notes' => 'BP 124/80, cooperative, ready for residential placement.',
                'attending_user_id' => $users['doctor@shms.local']->id,
                'created_by' => $headSupKigMen->id,
            ]
        );

        // 6. Seed Today's Morning Roll Call, Session & Behavior Log for Kigamboni Men
        foreach ($kigMenAdmissions as $adm) {
            DailyRollCall::updateOrCreate(
                [
                    'admission_id' => $adm->id,
                    'roll_date' => today()->toDateString(),
                    'shift' => 'morning',
                ],
                [
                    'centre_id' => $kigMen->id,
                    'client_id' => $adm->client_id,
                    'status' => 'present',
                    'recorded_by' => $headSupKigMen->id,
                ]
            );
        }

        if (ProgramSession::where('centre_id', $kigMen->id)->count() === 0 && ! empty($kigMenAdmissions)) {
            $session = ProgramSession::create([
                'centre_id' => $kigMen->id,
                'session_date' => today()->toDateString(),
                'start_time' => '10:00',
                'end_time' => '11:30',
                'session_type' => 'twelve_step',
                'topic' => 'Relapse Triggers & Peer Accountability',
                'facilitator_user_id' => $headSupKigMen->id,
                'facilitator_name' => $headSupKigMen->name,
                'summary_notes' => 'Strong group openness and peer encouragement.',
                'logged_by' => $headSupKigMen->id,
            ]);

            foreach ($kigMenAdmissions as $adm) {
                SessionAttendance::create([
                    'program_session_id' => $session->id,
                    'admission_id' => $adm->id,
                    'client_id' => $adm->client_id,
                    'attended' => true,
                    'participation_level' => 'active',
                ]);
            }

            BehaviorIncident::create([
                'centre_id' => $kigMen->id,
                'admission_id' => $kigMenAdmissions[0]->id,
                'client_id' => $kigMenAdmissions[0]->client_id,
                'occurred_at' => now()->subHours(2),
                'category' => 'milestone',
                'severity' => 'info',
                'title' => 'Completed 45 Days Clean & Mentored New Peer',
                'description' => 'Led morning reflection and assisted newcomer during orientation.',
                'action_taken' => 'Commended in morning circle.',
                'share_with_parent' => true,
                'reported_by' => $headSupKigMen->id,
            ]);
        }

        // Seed yesterday's closed handover for Kigamboni Men
        DailyCentreHandover::updateOrCreate(
            [
                'centre_id' => $kigMen->id,
                'log_date' => today()->subDay()->toDateString(),
            ],
            [
                'summary_notes' => 'All residents calm; evening 12-Step completed cleanly.',
                'submitted_by' => $headSupKigMen->id,
                'submitted_at' => now()->subDay(),
            ]
        );

        // Welcome notification for Top Director
        if (SystemNotification::count() === 0) {
            SystemNotification::create([
                'user_id' => $users['director@shms.local']->id,
                'centre_id' => $kigMen->id,
                'severity' => 'info',
                'category' => 'system_ready',
                'title' => 'SHMS Full Operations Initialized',
                'message' => 'All 4 centres are configured with Clinical, Billing, 4-Store Stock, Maintenance & Marejesho controls.',
                'action_url' => '/dashboard',
            ]);
        }

        $this->call([
            SettingsSeeder::class,
            PhaseTwoSeeder::class,
            OrganizationSeeder::class,
        ]);
    }
}
