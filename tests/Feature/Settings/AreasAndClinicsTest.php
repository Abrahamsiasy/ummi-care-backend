<?php

namespace Tests\Feature\Settings;

use App\Enums\AreaLevel;
use App\Enums\FacilityOwnership;
use App\Models\Area;
use App\Models\Facility;
use App\Models\FacilityType;
use App\Models\PartnerOrganization;
use App\Models\ServiceType;
use App\Services\AreaService;
use App\Services\FacilityService;
use App\Services\Settings;
use Database\Seeders\SampleLocationsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;

class AreasAndClinicsTest extends SettingsTestCase
{
    public function test_admin_can_create_state_county_payam_boma_and_payam_under_state_fails(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('settings.areas.store'), [
            'name' => 'Central',
            'level' => 'state',
            'is_active' => 1,
        ])->assertRedirect();

        $state = Area::query()->where('name', 'Central')->firstOrFail();

        $this->actingAs($admin)->post(route('settings.areas.store'), [
            'name' => 'Juba',
            'level' => 'county',
            'parent_id' => $state->id,
            'is_active' => 1,
        ])->assertRedirect();

        $county = Area::query()->where('name', 'Juba')->firstOrFail();

        $this->actingAs($admin)->post(route('settings.areas.store'), [
            'name' => 'Kator',
            'level' => 'payam',
            'parent_id' => $county->id,
            'is_active' => 1,
        ])->assertRedirect();

        $payam = Area::query()->where('name', 'Kator')->firstOrFail();

        $this->actingAs($admin)->post(route('settings.areas.store'), [
            'name' => 'Atlabara',
            'level' => 'boma',
            'parent_id' => $payam->id,
            'is_active' => 1,
        ])->assertRedirect();

        $this->actingAs($admin)->from(route('settings.areas.create'))->post(route('settings.areas.store'), [
            'name' => 'Bad Payam',
            'level' => 'payam',
            'parent_id' => $state->id,
            'is_active' => 1,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_disabling_boma_makes_payam_the_lowest_level_for_new_clinics(): void
    {
        Settings::set('areas.enabled_levels', ['state', 'county', 'payam']);

        $this->assertSame('payam', app(AreaService::class)->lowestEnabledLevel());

        $payam = Area::factory()->create(['level' => AreaLevel::Payam, 'name' => 'Lowest Payam']);
        $warning = app(FacilityService::class)->areaWarning($payam->id);
        $this->assertNull($warning);
    }

    public function test_area_with_child_or_clinic_cannot_be_deleted_but_can_be_deactivated_and_hidden_from_pick_lists(): void
    {
        $admin = $this->admin();
        $state = Area::factory()->create(['name' => 'Parent State']);
        $county = Area::factory()->create(['name' => 'Child County', 'level' => AreaLevel::County, 'parent_id' => $state->id]);

        $this->actingAs($admin)->delete(route('settings.areas.destroy', $state))->assertRedirect();
        $this->assertDatabaseHas('areas', ['id' => $state->id, 'deleted_at' => null]);

        $this->actingAs($admin)->post(route('settings.areas.deactivate', $county))->assertRedirect();
        $this->assertFalse($county->fresh()->is_active);
        $this->assertFalse(app(AreaService::class)->pickList()->contains('id', $county->id));

        $boma = Area::factory()->create(['name' => 'Clinic Boma', 'level' => AreaLevel::Boma]);
        Facility::factory()->create(['area_id' => $boma->id, 'facility_type_id' => FacilityType::query()->first()->id]);

        $this->actingAs($admin)->delete(route('settings.areas.destroy', $boma))->assertRedirect();
        $this->assertDatabaseHas('areas', ['id' => $boma->id, 'deleted_at' => null]);
    }

    public function test_descendant_ids_include_the_area_and_cache_clears_when_an_area_is_added(): void
    {
        $state = Area::factory()->create(['name' => 'Cache State']);
        $county = Area::factory()->create(['name' => 'Cache County', 'level' => AreaLevel::County, 'parent_id' => $state->id]);

        $this->assertEqualsCanonicalizing([$state->id, $county->id], $state->descendantIds());
        $this->assertTrue(Cache::has('area.descendants.'.$state->id));

        Area::factory()->create(['name' => 'Cache Payam', 'level' => AreaLevel::Payam, 'parent_id' => $county->id]);

        $this->assertFalse(Cache::has('area.descendants.'.$state->id));
        $this->assertCount(3, $state->fresh()->descendantIds());
    }

    public function test_clinic_requires_name_unique_code_type_and_area(): void
    {
        $admin = $this->admin();
        $area = Area::factory()->create();
        $type = FacilityType::query()->first();

        $this->actingAs($admin)->post(route('settings.facilities.store'), [])->assertSessionHasErrors(['name', 'code', 'facility_type_id', 'area_id']);

        $this->actingAs($admin)->post(route('settings.facilities.store'), [
            'name' => 'Clinic One',
            'code' => 'CLN001',
            'facility_type_id' => $type->id,
            'area_id' => $area->id,
            'ownership' => FacilityOwnership::Government->value,
        ])->assertRedirect();

        $this->actingAs($admin)->post(route('settings.facilities.store'), [
            'name' => 'Clinic Two',
            'code' => 'CLN001',
            'facility_type_id' => $type->id,
            'area_id' => $area->id,
            'ownership' => FacilityOwnership::Government->value,
        ])->assertSessionHasErrors('code');
    }

    public function test_clinic_can_link_many_services_and_one_partner(): void
    {
        $admin = $this->admin();
        $area = Area::factory()->create();
        $partner = PartnerOrganization::factory()->create();
        $services = ServiceType::query()->take(2)->pluck('id')->all();

        $this->actingAs($admin)->post(route('settings.facilities.store'), [
            'name' => 'Linked Clinic',
            'code' => 'LNK001',
            'facility_type_id' => FacilityType::query()->first()->id,
            'area_id' => $area->id,
            'ownership' => FacilityOwnership::Ngo->value,
            'partner_organization_id' => $partner->id,
            'service_type_ids' => $services,
        ])->assertRedirect();

        $facility = Facility::query()->where('code', 'LNK001')->firstOrFail();
        $this->assertSame($partner->id, $facility->partner_organization_id);
        $this->assertCount(2, $facility->services);
    }

    public function test_csv_import_with_bad_row_saves_nothing_clean_file_imports_and_second_import_changes_nothing(): void
    {
        $admin = $this->admin();

        $bad = UploadedFile::fake()->createWithContent('areas.csv', "level,name,code,parent_code,latitude,longitude\nstate,SAMPLE - Import State,SMPIMP,,,\ncounty,Bad County,SMPBAD,MISSING,,\n");

        $this->actingAs($admin)->post(route('settings.areas.import'), ['file' => $bad])->assertOk()->assertSee('Row 3');
        $this->assertDatabaseMissing('areas', ['code' => 'SMPIMP']);

        $good = "level,name,code,parent_code,parent_name,parent_level,latitude,longitude\nstate,Import State,IMPST,,,,,\ncounty,Import County,IMPCO,IMPST,,,,\n";
        $file = UploadedFile::fake()->createWithContent('areas.csv', $good);

        $this->actingAs($admin)->post(route('settings.areas.import'), ['file' => $file])->assertOk();
        $this->actingAs($admin)->post(route('settings.areas.import'), [
            'file' => UploadedFile::fake()->createWithContent('areas.csv', $good),
            'confirm' => 1,
        ])->assertRedirect();

        $this->assertDatabaseHas('areas', ['code' => 'IMPST']);
        $count = Area::query()->count();

        $this->actingAs($admin)->post(route('settings.areas.import'), [
            'file' => UploadedFile::fake()->createWithContent('areas.csv', $good),
            'confirm' => 1,
        ])->assertRedirect();

        $this->assertSame($count, Area::query()->count());
        $this->assertSame(1, Area::query()->where('code', 'IMPST')->count());
    }

    public function test_sample_locations_seeder_uses_sample_labels_and_refuses_production(): void
    {
        $this->seed(SampleLocationsSeeder::class);

        $this->assertTrue(Area::query()->where('name', 'like', 'SAMPLE -%')->exists());
        $this->assertTrue(Facility::query()->where('name', 'like', 'SAMPLE -%')->where('code', 'like', 'SMP%')->exists());

        $this->app['env'] = 'production';
        $this->expectException(\RuntimeException::class);
        (new SampleLocationsSeeder)->run();
    }
}
