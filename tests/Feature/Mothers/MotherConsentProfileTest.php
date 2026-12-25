<?php

namespace Tests\Feature\Mothers;

use App\Enums\ConsentType;
use App\Enums\ContentStatus;
use App\Enums\RoleName;
use App\Exceptions\DomainException;
use App\Models\Consent;
use App\Models\ConsentText;
use App\Notifications\MinorWithoutGuardianNotification;
use App\Services\Mothers\ConsentService;
use App\Services\Mothers\MotherRegistrationService;
use App\Services\Mothers\MotherService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class MotherConsentProfileTest extends MotherTestCase
{
    public function test_registering_without_data_storage_consent_fails_and_with_it_succeeds(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $payload = $this->payload($clinic, $admin, ['primary_midwife_id' => $this->makeStaff(RoleName::Midwife, [], $clinic)->id]);
        $payload['consents'][0]['granted'] = false;

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(__('mothers.cannot_register_without_consent'));
        app(MotherRegistrationService::class)->register($payload, $admin);
    }

    public function test_registering_with_data_storage_consent_succeeds(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);

        $this->assertTrue($mother->hasDataStorageConsent());
        $this->assertNotNull($mother->mother_number);
    }

    public function test_consent_row_stores_the_approved_text_id_for_the_chosen_language(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $text = ConsentText::query()->where('consent_type', ConsentType::DataStorage)->where('language_code', 'en')->where('status', ContentStatus::Approved)->first();

        $this->assertSame($text->id, $mother->currentConsent(ConsentType::DataStorage)->consent_text_id);
    }

    public function test_mother_under_18_with_partial_guardian_details_fails(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $payload = $this->payload($clinic, $admin, [
            'date_of_birth' => now()->subYears(16)->toDateString(),
            'primary_midwife_id' => $this->makeStaff(RoleName::Midwife, [], $clinic)->id,
        ]);
        $payload['consents'][0]['given_by_name'] = 'Mary';

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(__('mothers.guardian_required'));
        app(MotherRegistrationService::class)->register($payload, $admin);
    }

    public function test_withdrawing_sms_consent_creates_a_new_row_and_current_sms_consent_is_false(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic);
        $before = Consent::query()->where('mother_id', $mother->id)->where('consent_type', ConsentType::Sms)->count();

        app(ConsentService::class)->withdraw($mother, ConsentType::Sms, 'Asked to stop', $admin);

        $this->assertSame($before + 1, Consent::query()->where('mother_id', $mother->id)->where('consent_type', ConsentType::Sms)->count());
        $this->assertFalse($mother->fresh()->hasSmsConsent());
    }

    public function test_phone_is_encrypted_hashed_and_searchable(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $mother = $this->registerMother($admin, $clinic, ['phone' => '0912 345 678']);

        $raw = DB::table('mothers')->where('id', $mother->id)->value('phone');
        $this->assertNotSame('+211912345678', $raw);
        $this->assertSame('+211912345678', $mother->fresh()->phone);
        $this->assertNotNull($mother->phone_hash);
        $this->assertSame($mother->id, app(MotherService::class)->searchByPhone('0912 345 678')?->id);
    }

    public function test_missing_birth_date_and_age_fails_and_age_only_sets_estimated_dob(): void
    {
        $clinic = $this->clinic();
        $admin = $this->admin();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $payload = $this->payload($clinic, $admin, ['primary_midwife_id' => $midwife->id]);
        unset($payload['date_of_birth']);

        try {
            app(MotherRegistrationService::class)->register($payload, $admin);
            $this->fail('Expected missing dob and age to fail');
        } catch (DomainException $e) {
            $this->assertSame(__('mothers.dob_or_age_required'), $e->getMessage());
        }

        $payload['age_years_at_registration'] = 25;
        $mother = app(MotherRegistrationService::class)->register($payload, $admin);
        $this->assertTrue($mother->dob_estimated);
        $this->assertSame(sprintf('%04d-07-01', now()->year - 25), $mother->date_of_birth->toDateString());
    }

    public function test_assigning_a_midwife_who_is_not_at_the_clinic_fails(): void
    {
        $clinic = $this->clinic();
        $other = $this->clinic();
        $admin = $this->admin();
        $outsider = $this->makeStaff(RoleName::Midwife, [], $other);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(__('mothers.midwife_not_at_clinic'));
        app(MotherRegistrationService::class)->register(
            $this->payload($clinic, $admin, ['primary_midwife_id' => $outsider->id]),
            $admin,
        );
    }

    public function test_user_cannot_register_a_mother_at_a_clinic_outside_their_scope(): void
    {
        $clinic = $this->clinic();
        $other = $this->clinic();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(__('mothers.clinic_out_of_scope'));
        app(MotherRegistrationService::class)->register($this->payload($other, $midwife), $midwife);
    }

    public function test_midwife_who_registers_becomes_primary_and_supervisor_must_choose_one(): void
    {
        $clinic = $this->clinic();
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);
        $mother = app(MotherRegistrationService::class)->register($this->payload($clinic, $midwife), $midwife);
        $this->assertSame($midwife->id, $mother->primary_midwife_id);

        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage(__('mothers.primary_midwife_required'));
        app(MotherRegistrationService::class)->register($this->payload($clinic, $supervisor, [
            'first_name' => 'Other',
            'phone' => '0912 345 679',
        ]), $supervisor);
    }

    public function test_under_18_without_guardian_notifies_supervisor_and_with_guardian_requires_name_and_relationship(): void
    {
        Notification::fake();
        $clinic = $this->clinic();
        $admin = $this->admin();
        $supervisor = $this->makeStaff(RoleName::Supervisor, [], $clinic);
        $midwife = $this->makeStaff(RoleName::Midwife, [], $clinic);

        $mother = $this->registerMother($admin, $clinic, [
            'date_of_birth' => now()->subYears(16)->toDateString(),
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 111 111',
        ]);
        Notification::assertSentTo($supervisor, MinorWithoutGuardianNotification::class);

        $payload = $this->payload($clinic, $admin, [
            'first_name' => 'Minor',
            'date_of_birth' => now()->subYears(16)->toDateString(),
            'primary_midwife_id' => $midwife->id,
            'phone' => '0912 111 112',
        ]);
        $payload['consents'][0]['given_by_name'] = 'Guardian';
        $payload['consents'][0]['given_by_relationship'] = 'mother';
        $payload['consents'][0]['method'] = 'signed_paper';
        $saved = app(MotherRegistrationService::class)->register($payload, $admin);
        $this->assertSame('Guardian', $saved->currentConsent(ConsentType::DataStorage)->given_by_name);
        $this->assertNotNull($mother->id);
    }
}
