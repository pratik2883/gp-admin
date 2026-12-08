<?php

namespace Tests\Feature;

use App\Models\DiagnosticCenter;
use App\Models\DiagnosticService;
use App\Models\Gp;
use App\Models\Hospital;
use App\Models\Location;
use App\Models\Referral;
use App\Models\Specialist;
use App\Models\Specialty;
use App\Models\User;
use App\Settings\GeneralSettings;
use App\Settings\WorkflowSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EndToEndReferralAndProfileTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedSettings();
    }

    private function seedSettings(): void
    {
        $generalDefaults = [
            'site_name' => 'SpecialistConnectPRO',
            'support_email' => 'support@example.test',
            'support_phone' => '9999999999',
            'default_country' => 'India',
            'default_currency' => 'INR',
            'enable_registration' => true,
            'enable_gp_registration' => true,
            'enable_specialist_registration' => true,
            'require_gp_approval' => false,
            'max_upload_mb' => 10,
            'allowed_mime_types' => ['jpg', 'jpeg', 'png', 'pdf'],
            'allow_profile_videos_for_specialists' => false,
            'allow_profile_certificates_for_specialists' => false,
            'enable_google_address_autocomplete' => false,
            'google_places_api_key' => null,
            'google_places_country_code' => 'IN',
        ];

        foreach ($generalDefaults as $name => $value) {
            DB::table('settings')->updateOrInsert(
                ['group' => 'general', 'name' => $name],
                ['payload' => json_encode($value)],
            );
        }

        $workflowDefaults = [
            'auto_assign_lead_code' => true,
            'lead_code_prefix' => 'REF-',
            'default_referral_status' => 'sent',
            'allow_gp_reopen_closed_referral' => false,
            'require_notes_on_referral' => true,
            'force_strict_status_flow' => false,
            'enable_referral_attachments' => true,
            'max_attachments_per_referral' => 5,
        ];

        foreach ($workflowDefaults as $name => $value) {
            DB::table('settings')->updateOrInsert(
                ['group' => 'workflow', 'name' => $name],
                ['payload' => json_encode($value)],
            );
        }

        app(GeneralSettings::class)->refresh();
        app(WorkflowSettings::class)->refresh();
    }

    public function test_all_user_profiles_fetch_and_update_cleanly(): void
    {
        $location = Location::create(['name' => 'Mumbai', 'status' => 'active']);
        $specialty = Specialty::create(['name' => 'Cardiology', 'code' => 'cardiology', 'is_active' => true]);
        $serviceTypeId = DB::table('diagnostic_service_types')->insertGetId([
            'name' => 'MRI Scan',
            'code' => 'mri',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. GP Profile
        $gpUser = User::create([
            'name' => 'Dr GP',
            'email' => 'gp-prof@example.test',
            'mobile' => '9800000001',
            'role' => 'gp',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        Gp::create(['user_id' => $gpUser->id, 'status' => 'approved', 'default_location_id' => $location->id]);

        Sanctum::actingAs($gpUser);
        $this->getJson('/api/gp/profile')
            ->assertOk()
            ->assertJsonPath('user.id', $gpUser->id)
            ->assertJsonPath('user.role', 'gp');

        $this->putJson('/api/gp/profile', [
            'name' => 'Dr GP Updated',
            'mobile' => '9800000001',
            'clinic_name' => 'Care Clinic',
            'address' => 'MG Road',
            'city' => 'Mumbai',
        ])->assertOk()
            ->assertJsonPath('user.id', $gpUser->id)
            ->assertJsonPath('user.name', 'Dr GP Updated')
            ->assertJsonPath('user.clinic_name', 'Care Clinic')
            ->assertJsonPath('user.address', 'MG Road')
            ->assertJsonPath('user.city', 'Mumbai');

        // 2. Specialist Profile
        $spUser = User::create([
            'name' => 'Dr Specialist',
            'email' => 'sp-prof@example.test',
            'mobile' => '9800000002',
            'role' => 'specialist',
            'role_subtype' => 'specialist',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        Specialist::create([
            'user_id' => $spUser->id,
            'location_id' => $location->id,
            'specialty_id' => $specialty->id,
            'is_active' => true,
        ]);

        Sanctum::actingAs($spUser);
        $this->getJson('/api/specialist/profile')
            ->assertOk()
            ->assertJsonPath('user.id', $spUser->id);

        $this->patchJson('/api/specialist/profile', [
            'name' => 'Dr Specialist Updated',
            'clinic_city' => 'Mumbai',
            'years_of_experience' => 10,
            'specialty_code' => 'cardiology',
        ])->assertOk()
            ->assertJsonPath('profile.name', 'Dr Specialist Updated')
            ->assertJsonPath('user.id', $spUser->id);

        // 3. Hospital Profile (specialist role with hospital subtype)
        $hospUser = User::create([
            'name' => 'City Hospital Admin',
            'email' => 'hosp-prof@example.test',
            'mobile' => '9800000003',
            'role' => 'specialist',
            'role_subtype' => 'hospital',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        Specialist::create([
            'user_id' => $hospUser->id,
            'location_id' => $location->id,
            'hospital_name' => 'City Hospital',
            'is_active' => true,
        ]);

        Sanctum::actingAs($hospUser);
        $this->getJson('/api/specialist/profile')
            ->assertOk()
            ->assertJsonPath('user.id', $hospUser->id);

        $this->patchJson('/api/specialist/profile', [
            'name' => 'City Hospital Updated',
            'hospital_name' => 'City Care Hospital',
            'clinic_city' => 'Mumbai',
        ])->assertOk()
            ->assertJsonPath('profile.hospital_name', 'City Care Hospital');

        // 4. Diagnostic Center Profile
        $dxUser = User::create([
            'name' => 'Metro Diagnostics',
            'email' => 'dx-prof@example.test',
            'mobile' => '9800000004',
            'role' => 'specialist',
            'role_subtype' => 'diagnostic',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        DiagnosticCenter::create([
            'user_id' => $dxUser->id,
            'name' => 'Metro Diagnostics',
            'location_id' => $location->id,
            'status' => 'active',
        ]);

        Sanctum::actingAs($dxUser);
        $this->getJson('/api/diagnostic/profile')
            ->assertOk()
            ->assertJsonPath('profile.center_name', 'Metro Diagnostics');

        $this->patchJson('/api/diagnostic/profile', [
            'center_name' => 'Metro Diagnostics Updated',
            'center_type' => 'imaging',
            'location_id' => $location->id,
            'address' => 'Station Road',
            'micro_area' => 'Andheri',
            'email' => 'dx-prof@example.test',
            'mobile_number' => '9800000004',
            'opening_time' => '09:00',
            'closing_time' => '20:00',
            'authorized_person_name' => 'Dr Metro',
            'authorized_person_role' => 'center_head',
            'authorized_person_mobile' => '9800000004',
            'authorized_person_email' => 'dx-prof@example.test',
            'service_type_ids' => [$serviceTypeId],
        ])->assertOk()
            ->assertJsonPath('profile.center_name', 'Metro Diagnostics Updated');
    }

    public function test_end_to_end_referrals_accept_reject_close_and_stats(): void
    {
        $location = Location::create(['name' => 'Pune', 'status' => 'active']);
        $specialty = Specialty::create(['name' => 'Orthopedics', 'code' => 'ortho', 'is_active' => true]);
        $serviceTypeId = DB::table('diagnostic_service_types')->insertGetId([
            'name' => 'CT Scan',
            'code' => 'ct',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $gpUser = User::create([
            'name' => 'Dr GP Sender',
            'email' => 'gp-ref@example.test',
            'mobile' => '9811111101',
            'role' => 'gp',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        $gp = Gp::create(['user_id' => $gpUser->id, 'status' => 'approved', 'default_location_id' => $location->id]);

        $spUser = User::create([
            'name' => 'Dr Ortho',
            'email' => 'sp-ref@example.test',
            'mobile' => '9811111102',
            'role' => 'specialist',
            'role_subtype' => 'specialist',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        $specialist = Specialist::create([
            'user_id' => $spUser->id,
            'location_id' => $location->id,
            'specialty_id' => $specialty->id,
            'is_active' => true,
        ]);

        $hospital = Hospital::create([
            'name' => 'Sahyadri Hospital',
            'location_id' => $location->id,
            'city' => 'Pune',
            'departments' => ['Cardiology', 'Orthopedics'],
            'is_active' => true,
        ]);

        $dxUser = User::create([
            'name' => 'Apex Scan Center',
            'email' => 'dx-ref@example.test',
            'mobile' => '9811111103',
            'role' => 'specialist',
            'role_subtype' => 'diagnostic',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        $dxCenter = DiagnosticCenter::create([
            'user_id' => $dxUser->id,
            'name' => 'Apex Scan Center',
            'location_id' => $location->id,
            'status' => 'active',
        ]);
        $dxService = DiagnosticService::create([
            'diagnostic_center_id' => $dxCenter->id,
            'diagnostic_service_type_id' => $serviceTypeId,
            'name' => 'CT Scan',
            'is_active' => true,
        ]);

        // 1. GP -> Specialist (create 2 referrals: 1 closed, 1 rejected)
        Sanctum::actingAs($gpUser);
        $r1 = $this->postJson('/api/gp/referrals', [
            'referral_type' => 'specialist',
            'specialist_id' => $specialist->id,
            'patient_name' => 'Patient One',
            'patient_mobile' => '9822222201',
            'patient_age' => 45,
            'patient_gender' => 'male',
            'case_summary' => 'Knee pain',
            'appointment_type' => 'opd',
        ])->assertCreated();
        $r1Id = $r1->json('data.id');

        $r2 = $this->postJson('/api/gp/referrals', [
            'referral_type' => 'specialist',
            'specialist_id' => $specialist->id,
            'patient_name' => 'Patient Two',
            'patient_mobile' => '9822222202',
            'patient_age' => 30,
            'patient_gender' => 'female',
            'case_summary' => 'Back pain',
            'appointment_type' => 'opd',
        ])->assertCreated();
        $r2Id = $r2->json('data.id');

        // Specialist receives and transitions both
        Sanctum::actingAs($spUser);
        $this->getJson('/api/specialist/leads')->assertOk();
        $this->postJson("/api/specialist/referrals/{$r1Id}/accept")->assertOk();
        $this->postJson("/api/specialist/referrals/{$r1Id}/consulted")->assertOk();
        $this->postJson("/api/specialist/referrals/{$r1Id}/ipd")->assertOk();
        $this->postJson("/api/specialist/referrals/{$r1Id}/close")->assertOk();
        $this->patchJson("/api/specialist/leads/{$r2Id}/status", ['status' => 'rejected'])->assertOk();

        // GP verifies stats & conversion rate (1 closed / 2 total = 50%)
        Sanctum::actingAs($gpUser);
        $this->getJson('/api/gp/dashboard')
            ->assertOk()
            ->assertJsonPath('total_referrals', 2)
            ->assertJsonPath('closed_count', 1);

        $this->getJson('/api/gp/referrals?referral_type=specialist')
            ->assertOk()
            ->assertJsonPath('meta.total', 2)
            ->assertJsonPath('meta.closed_count', 1)
            ->assertJsonPath('meta.conversion_rate', 50);

        // 2. GP -> Hospital referral
        $this->postJson('/api/gp/referrals', [
            'referral_type' => 'hospital',
            'hospital_id' => $hospital->id,
            'department' => 'Cardiology',
            'priority' => 'urgent',
            'patient_name' => 'Patient Three',
            'patient_mobile' => '9822222203',
            'case_summary' => 'Chest pain',
            'appointment_type' => 'ipd',
        ])->assertCreated();

        $this->getJson('/api/gp/referrals?referral_type=hospital')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        // 3. GP -> Diagnostic referral -> DX accepts & closes -> GP conversion_rate = 100%
        $dxRef = $this->postJson('/api/gp/referrals', [
            'referral_type' => 'diagnostic',
            'diagnostic_center_id' => $dxCenter->id,
            'diagnostic_service_ids' => [$dxService->id],
            'patient_name' => 'Patient Four',
            'patient_mobile' => '9822222204',
            'case_summary' => 'Brain CT',
            'appointment_type' => 'opd',
        ])->assertCreated();
        $dxRefId = $dxRef->json('data.id');

        Sanctum::actingAs($dxUser);
        $this->getJson('/api/diagnostic/referrals')->assertOk();
        $this->patchJson("/api/diagnostic/referrals/{$dxRefId}/status", ['status' => 'accepted'])->assertOk();
        $this->patchJson("/api/diagnostic/referrals/{$dxRefId}/status", ['status' => 'closed'])->assertOk();

        Sanctum::actingAs($gpUser);
        $this->getJson('/api/gp/referrals?referral_type=diagnostic')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('meta.closed_count', 1)
            ->assertJsonPath('meta.conversion_rate', 100);

        // 4. Specialist -> Diagnostic referral -> DX rejects
        Sanctum::actingAs($spUser);
        $spDx = $this->postJson('/api/specialist/diagnostic-referrals', [
            'diagnostic_center_id' => $dxCenter->id,
            'diagnostic_service_ids' => [$dxService->id],
            'patient_name' => 'Patient Five',
            'patient_mobile' => '9822222205',
            'case_summary' => 'Spine scan',
            'appointment_type' => 'opd',
        ])->assertCreated();
        $spDxId = $spDx->json('id');

        Sanctum::actingAs($dxUser);
        $this->patchJson("/api/diagnostic/referrals/{$spDxId}/status", ['status' => 'rejected'])->assertOk();

        // 5. Specialist -> Hospital referral
        Sanctum::actingAs($spUser);
        $this->postJson('/api/specialist/hospital-referrals', [
            'hospital_id' => $hospital->id,
            'department' => 'Orthopedics',
            'priority' => 'routine',
            'patient_name' => 'Patient Six',
            'patient_mobile' => '9822222206',
            'case_summary' => 'Fracture surgery',
            'appointment_type' => 'ipd',
        ])->assertCreated();

        $this->assertDatabaseHas('referrals', [
            'hospital_id' => $hospital->id,
            'patient_name' => 'Patient Six',
            'referral_type' => 'hospital',
        ]);
    }
}
