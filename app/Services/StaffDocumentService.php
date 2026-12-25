<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\ComplianceStatus;
use App\Enums\DocumentVerificationStatus;
use App\Enums\RoleName;
use App\Exceptions\DomainException;
use App\Models\StaffDocument;
use App\Models\StaffDocumentType;
use App\Models\StaffProfile;
use App\Models\User;
use App\Notifications\InvalidLicenceNotification;
use App\Notifications\StaffDocumentExpiryNotification;
use App\Services\Access\ScopeResolver;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class StaffDocumentService
{
    public function __construct(
        private ScopeResolver $scope,
        private AuditLogger $audit,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function upload(StaffProfile $profile, array $data, UploadedFile $file, User $actor, bool $selfUpload = false): StaffDocument
    {
        $type = StaffDocumentType::query()->findOrFail($data['staff_document_type_id']);
        $this->assertFile($file);
        $this->assertTypeFields($type, $data);

        if ($selfUpload && ! Settings::get('staff.allow_self_upload', true)) {
            throw new DomainException(__('staff.self_upload_disabled'));
        }

        $number = $data['document_number'] ?? null;
        $path = $file->store('staff-documents', 'private');

        $document = StaffDocument::query()->create([
            'staff_profile_id' => $profile->id,
            'staff_document_type_id' => $type->id,
            'document_number' => $number,
            'document_number_last4' => $number ? substr((string) $number, -4) : null,
            'issuing_body' => $data['issuing_body'] ?? null,
            'issuing_country' => $data['issuing_country'] ?? 'SS',
            'issue_date' => $data['issue_date'] ?? null,
            'expiry_date' => $data['expiry_date'] ?? null,
            'file_path' => $path,
            'file_original_name' => $file->getClientOriginalName(),
            'file_mime' => $file->getMimeType() ?: $file->getClientMimeType(),
            'file_size_bytes' => $file->getSize(),
            'verification_status' => DocumentVerificationStatus::Pending,
            'notes' => $data['notes'] ?? null,
        ]);

        $this->notifyIfLicenceInvalid($profile);

        return $document;
    }

    public function verify(StaffDocument $document, User $actor): StaffDocument
    {
        $this->assertCanVerify($document, $actor);

        $document->update([
            'verification_status' => DocumentVerificationStatus::Verified,
            'verified_by' => $actor->id,
            'verified_at' => now(),
            'rejection_reason' => null,
        ]);

        return $document->refresh();
    }

    public function reject(StaffDocument $document, User $actor, string $reason): StaffDocument
    {
        $this->assertCanVerify($document, $actor);

        $document->update([
            'verification_status' => DocumentVerificationStatus::Rejected,
            'verified_by' => $actor->id,
            'verified_at' => now(),
            'rejection_reason' => $reason,
        ]);

        $this->notifyIfLicenceInvalid($document->profile);

        return $document->refresh();
    }

    public function download(StaffDocument $document): string
    {
        $this->audit->write(AuditAction::Viewed, $document);

        return Storage::disk('private')->path($document->file_path);
    }

    public function complianceFor(StaffProfile $profile): ComplianceStatus
    {
        $required = $this->requiredTypes($profile);

        if ($required->isEmpty()) {
            return ComplianceStatus::Complete;
        }

        $missing = false;
        $expired = false;
        $pending = false;

        foreach ($required as $type) {
            $docs = $profile->documents()->where('staff_document_type_id', $type->id)->orderByDesc('id')->get();

            if ($docs->isEmpty()) {
                $missing = true;

                continue;
            }

            if ($docs->contains(fn (StaffDocument $document) => $document->isCurrent())) {
                continue;
            }

            $newest = $docs->first();
            if ($newest->verification_status === DocumentVerificationStatus::Expired
                || ($newest->expiry_date && $newest->expiry_date->lt(now()->startOfDay()))) {
                $expired = true;
            } else {
                $pending = true;
            }
        }

        if ($missing) {
            return ComplianceStatus::Missing;
        }
        if ($expired) {
            return ComplianceStatus::Expired;
        }
        if ($pending) {
            return ComplianceStatus::Pending;
        }

        return ComplianceStatus::Complete;
    }

    public function currentLicence(StaffProfile $profile): ?StaffDocument
    {
        $type = StaffDocumentType::query()->where('code', 'professional_licence')->first();

        if (! $type) {
            return null;
        }

        return $profile->documents()
            ->where('staff_document_type_id', $type->id)
            ->orderByDesc('id')
            ->get()
            ->first(fn (StaffDocument $document) => $document->isCurrent());
    }

    public function licenceIsInvalid(User $user): bool
    {
        if (! $user->hasRoleName(RoleName::Midwife) || ! $user->staffProfile) {
            return false;
        }

        return $this->currentLicence($user->staffProfile) === null;
    }

    public function checkExpiry(?Carbon $today = null): void
    {
        $today = ($today ?? now())->startOfDay();
        $alertDays = Settings::get('staff_documents.expiry_alert_days', [60, 30, 7]);

        StaffDocument::query()
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', $today)
            ->where('verification_status', '!=', DocumentVerificationStatus::Expired->value)
            ->each(function (StaffDocument $document): void {
                $document->update(['verification_status' => DocumentVerificationStatus::Expired]);
                $this->notifyIfLicenceInvalid($document->profile);
            });

        $current = StaffDocument::query()
            ->with(['profile.user', 'type'])
            ->where('verification_status', DocumentVerificationStatus::Verified)
            ->whereNotNull('expiry_date')
            ->get()
            ->filter(fn (StaffDocument $document) => $document->isCurrent() || $document->expiry_date?->equalTo($today));

        foreach ($current as $document) {
            $days = $today->diffInDays($document->expiry_date, false);
            $days = (int) $days;

            if ($days === 0 || in_array($days, $alertDays, true)) {
                $this->sendExpiryAlert($document, $days, $today);
            }
        }

        $this->notifyInvalidMidwifeLicences($today);
    }

    /**
     * @return Collection<int, StaffDocumentType>
     */
    public function requiredTypes(StaffProfile $profile)
    {
        $cadreCode = $profile->cadre?->code;

        if (! $cadreCode) {
            return collect();
        }

        return StaffDocumentType::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (StaffDocumentType $type) => in_array($cadreCode, $type->required_for_cadres ?? [], true))
            ->values();
    }

    /**
     * @return list<StaffDocumentType>
     */
    public function missingRequiredTypes(StaffProfile $profile): array
    {
        return $this->requiredTypes($profile)
            ->filter(fn (StaffDocumentType $type) => ! $profile->documents()->where('staff_document_type_id', $type->id)->exists())
            ->values()
            ->all();
    }

    private function assertFile(UploadedFile $file): void
    {
        $mime = $file->getMimeType() ?: $file->getClientMimeType();
        $allowed = ['application/pdf', 'image/jpeg', 'image/png'];

        if (! in_array($mime, $allowed, true) || $file->getSize() > 10 * 1024 * 1024) {
            throw new DomainException(__('staff.document_file_invalid'));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function assertTypeFields(StaffDocumentType $type, array $data): void
    {
        if ($type->requires_number && blank($data['document_number'] ?? null)) {
            throw new DomainException(__('staff.document_number_required'));
        }
        if ($type->requires_issuer && blank($data['issuing_body'] ?? null)) {
            throw new DomainException(__('staff.document_issuer_required'));
        }
        if ($type->requires_issue_date && blank($data['issue_date'] ?? null)) {
            throw new DomainException(__('staff.document_issue_date_required'));
        }
        if ($type->requires_expiry_date && blank($data['expiry_date'] ?? null)) {
            throw new DomainException(__('staff.document_expiry_required'));
        }
        if (! empty($data['issue_date']) && Carbon::parse($data['issue_date'])->isFuture()) {
            throw new DomainException(__('staff.document_issue_date_future'));
        }
        if (! empty($data['issue_date']) && ! empty($data['expiry_date'])
            && Carbon::parse($data['expiry_date'])->lte(Carbon::parse($data['issue_date']))) {
            throw new DomainException(__('staff.document_expiry_before_issue'));
        }
    }

    private function assertCanVerify(StaffDocument $document, User $actor): void
    {
        if ($document->profile->user_id === $actor->id) {
            throw new DomainException(__('staff.cannot_verify_own'));
        }

        if (! $actor->can('staff_documents.verify')) {
            throw new DomainException(__('staff.cannot_verify'), 403);
        }

        $owner = $document->profile->user;
        if ($actor->hasRoleName(RoleName::Supervisor) && ! $this->scope->canSeeStaff($actor, $owner)) {
            throw new DomainException(__('staff.verify_out_of_scope'), 403);
        }
    }

    private function sendExpiryAlert(StaffDocument $document, int $days, Carbon $today): void
    {
        $alertKey = 'expiry:'.$document->id.':'.$days.':'.$today->toDateString();
        $recipients = $this->alertRecipients($document->profile->user);

        foreach ($recipients as $recipient) {
            if ($this->alreadySent($recipient, $alertKey)) {
                continue;
            }
            $recipient->notify(new StaffDocumentExpiryNotification($document, $alertKey, $days));
        }
    }

    public function notifyIfLicenceInvalid(StaffProfile $profile): void
    {
        $user = $profile->user;
        if (! $user?->hasRoleName(RoleName::Midwife) || ! $this->licenceIsInvalid($user)) {
            return;
        }

        $alertKey = 'licence-invalid:'.$user->id.':'.now()->toDateString();
        foreach ($this->supervisorsAndAdmins($user) as $recipient) {
            if ($this->alreadySent($recipient, $alertKey)) {
                continue;
            }
            $recipient->notify(new InvalidLicenceNotification($user, $alertKey));
        }
    }

    private function notifyInvalidMidwifeLicences(Carbon $today): void
    {
        User::query()->role(RoleName::Midwife->value)->with('staffProfile')->each(function (User $user) use ($today): void {
            if (! $this->licenceIsInvalid($user)) {
                return;
            }

            $weekKey = 'licence-invalid-week:'.$user->id.':'.$today->copy()->startOfWeek()->toDateString();
            foreach ($this->supervisorsAndAdmins($user) as $recipient) {
                if ($this->alreadySent($recipient, $weekKey)) {
                    continue;
                }
                $recipient->notify(new InvalidLicenceNotification($user, $weekKey));
            }
        });
    }

    /**
     * @return list<User>
     */
    private function alertRecipients(User $staff): array
    {
        $users = [$staff];

        return array_merge($users, $this->supervisorsAndAdmins($staff));
    }

    /**
     * @return list<User>
     */
    private function supervisorsAndAdmins(User $staff): array
    {
        $admins = User::query()->role([RoleName::Admin->value, RoleName::SuperAdmin->value])->get();
        $supervisors = User::query()->role(RoleName::Supervisor->value)->get()
            ->filter(fn (User $supervisor) => $this->scope->canSeeStaff($supervisor, $staff));

        return $admins->merge($supervisors)->unique('id')->values()->all();
    }

    private function alreadySent(User $user, string $alertKey): bool
    {
        return $user->notifications()
            ->get()
            ->contains(fn ($notification) => ($notification->data['alert_key'] ?? null) === $alertKey);
    }
}
