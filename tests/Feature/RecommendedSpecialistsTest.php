<?php

namespace Tests\Feature;

use App\Filament\Resources\Specialists\SpecialistResource;
use App\Models\Gp;
use App\Models\Location;
use App\Models\Specialist;
use App\Models\Specialty;
use App\Models\User;
use App\Settings\GeneralSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RecommendedSpecialistsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach ([
            'allow_profile_videos_for_specialists' => false,
            'allow_profile_certificates_for_specialists' => false,
            'show_recommended_specialists' => true,
            'enable_google_address_autocomplete' => false,
            'google_places_api_key_android' => null,
            'google_places_api_key_ios' => null,
            'google_places_country_code' => 'IN',
            'enable_ccavenue_payments' => false,
            'enable_razorpay_payments' => false,
        ] as $name => $value) {
            DB::table('settings')->updateOrInsert(
                ['group' => 'general', 'name' => $name],
                ['payload' => json_encode($value)],
            );
        }

        app(GeneralSettings::class)->refresh();
    }

    public function test_one_recommended_doctor_per_area_and_specialty_conflict_check(): void
    {
        $area = Location::create(['name' => 'Andheri', 'status' => 'active']);
        $cardio = Specialty::create(['name' => 'Cardiology', 'code' => 'cardio', 'is_active' => true]);
        $ortho = Specialty::create(['name' => 'Orthopedics', 'code' => 'ortho', 'is_active' => true]);

        $u1 = User::create([
            'name' => 'Dr Cardio One',
            'email' => 'cardio1@example.test',
            'mobile' => '9833330001',
            'role' => 'specialist',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        $sp1 = Specialist::create([
            'user_id' => $u1->id,
            'location_id' => $area->id,
            'specialty_id' => $cardio->id,
            'is_premium' => true,
            'is_active' => true,
        ]);

        $u2 = User::create([
            'name' => 'Dr Cardio Two',
            'email' => 'cardio2@example.test',
            'mobile' => '9833330002',
            'role' => 'specialist',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        $sp2 = Specialist::create([
            'user_id' => $u2->id,
            'location_id' => $area->id,
            'specialty_id' => $cardio->id,
            'is_premium' => false,
            'is_active' => true,
        ]);

        // Same Area + Same Specialty => conflict found (sp1)
        $conflict = SpecialistResource::findConflictingRecommendedSpecialist($area->id, $cardio->id, $sp2->id);
        $this->assertNotNull($conflict);
        $this->assertSame($sp1->id, $conflict->id);

        // Ignoring sp1 itself => no conflict
        $this->assertNull(SpecialistResource::findConflictingRecommendedSpecialist($area->id, $cardio->id, $sp1->id));

        // Same Area + Different Specialty (Orthopedics) => no conflict
        $this->assertNull(SpecialistResource::findConflictingRecommendedSpecialist($area->id, $ortho->id, $sp2->id));
    }

    public function test_recommended_specialists_visibility_toggle_and_filtering(): void
    {
        $area = Location::create(['name' => 'Bandra', 'status' => 'active']);
        $cardio = Specialty::create(['name' => 'Cardiology', 'code' => 'cardio', 'is_active' => true]);

        $gpUser = User::create([
            'name' => 'Dr GP',
            'email' => 'gp-rec@example.test',
            'mobile' => '9833330010',
            'role' => 'gp',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        Gp::create(['user_id' => $gpUser->id, 'status' => 'approved', 'default_location_id' => $area->id]);

        $activeSpUser = User::create([
            'name' => 'Dr Active Specialist',
            'email' => 'sp-rec1@example.test',
            'mobile' => '9833330011',
            'role' => 'specialist',
            'role_subtype' => 'specialist',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        Specialist::create([
            'user_id' => $activeSpUser->id,
            'location_id' => $area->id,
            'specialty_id' => $cardio->id,
            'is_premium' => true,
            'is_active' => true,
        ]);

        $blockedSpUser = User::create([
            'name' => 'Dr Blocked Specialist',
            'email' => 'sp-rec2@example.test',
            'mobile' => '9833330012',
            'role' => 'specialist',
            'role_subtype' => 'specialist',
            'status' => 'blocked',
            'password' => bcrypt('Secret123'),
        ]);
        Specialist::create([
            'user_id' => $blockedSpUser->id,
            'location_id' => $area->id,
            'specialty_id' => $cardio->id,
            'is_premium' => false,
            'is_active' => true,
        ]);

        $hospitalUser = User::create([
            'name' => 'City Hospital',
            'email' => 'hosp-rec@example.test',
            'mobile' => '9833330013',
            'role' => 'specialist',
            'role_subtype' => 'hospital',
            'status' => 'active',
            'password' => bcrypt('Secret123'),
        ]);
        Specialist::create([
            'user_id' => $hospitalUser->id,
            'location_id' => $area->id,
            'specialty_id' => $cardio->id,
            'is_premium' => false,
            'is_active' => true,
        ]);

        Sanctum::actingAs($gpUser);

        $this->getJson('/api/public/feature-flags')
            ->assertOk()
            ->assertJsonPath('show_recommended_specialists', true);

        $res = $this->getJson('/api/gp/dashboard/recommended-specialists')
            ->assertOk()
            ->assertJsonPath('enabled', true);

        $names = collect($res->json('recommended_specialists'))->pluck('name')->all();
        $this->assertSame(['Dr Active Specialist'], $names);

        // Turn OFF in Admin General Settings
        DB::table('settings')->updateOrInsert(
            ['group' => 'general', 'name' => 'show_recommended_specialists'],
            ['payload' => json_encode(false)],
        );
        app(GeneralSettings::class)->refresh();

        $this->getJson('/api/public/feature-flags')
            ->assertOk()
            ->assertJsonPath('show_recommended_specialists', false);

        $this->getJson('/api/gp/dashboard/recommended-specialists')
            ->assertOk()
            ->assertJsonPath('enabled', false)
            ->assertJsonCount(0, 'recommended_specialists');
    }
}
