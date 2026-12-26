<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Enums\RoleName;
use App\Exceptions\DomainException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionService
{
    /**
     * @return list<string>
     */
    public static function permissions(): array
    {
        return [
            'settings.manage', 'areas.manage', 'facilities.manage', 'partners.manage', 'organisations.manage', 'roles.manage', 'languages.manage',
            'lookups.manage', 'lookups.approve_clinical',
            'schedule_templates.manage', 'schedule_templates.approve',
            'message_templates.manage', 'message_templates.approve', 'messages.view_log',
            'users.view', 'users.manage', 'staff_documents.manage', 'staff_documents.verify',
            'mothers.view', 'mothers.create', 'mothers.update', 'mothers.delete', 'mothers.transfer', 'mothers.assign',
            'babies.view', 'babies.create', 'babies.update',
            'health.view_sensitive', 'health.record',
            'visits.view', 'visits.record', 'visits.amend_locked', 'referrals.manage', 'followups.record',
            'reports.view_identifiable', 'reports.view_aggregate', 'reports.export',
            'sync_conflicts.resolve',
            'audit.view',
        ];
    }

    /**
     * @return array<string, list<string>>
     */
    public static function matrix(): array
    {
        $settings = ['settings.manage', 'areas.manage', 'facilities.manage', 'partners.manage', 'organisations.manage', 'roles.manage', 'languages.manage'];
        $viewCare = ['mothers.view', 'babies.view', 'visits.view'];
        $writeCare = ['mothers.create', 'mothers.update', 'babies.create', 'babies.update'];
        $record = ['health.record', 'visits.record', 'followups.record', 'referrals.manage'];

        return [
            RoleName::Admin->value => array_merge($settings, [
                'lookups.manage', 'schedule_templates.manage', 'message_templates.manage', 'messages.view_log',
                'users.view', 'users.manage', 'staff_documents.manage', 'staff_documents.verify',
            ], $viewCare, $writeCare, [
                'mothers.delete', 'mothers.transfer', 'mothers.assign',
                'reports.view_identifiable', 'reports.view_aggregate', 'reports.export',
                'sync_conflicts.resolve', 'audit.view',
            ]),
            RoleName::ClinicalLead->value => array_merge([
                'lookups.manage', 'lookups.approve_clinical',
                'schedule_templates.manage', 'schedule_templates.approve',
                'message_templates.manage', 'message_templates.approve',
                'health.view_sensitive', 'visits.amend_locked',
                'reports.view_identifiable', 'reports.view_aggregate', 'reports.export',
            ], $viewCare),
            RoleName::Supervisor->value => array_merge([
                'messages.view_log', 'users.view', 'staff_documents.verify',
                'mothers.transfer', 'mothers.assign', 'health.view_sensitive', 'visits.amend_locked',
                'reports.view_identifiable', 'reports.view_aggregate', 'reports.export',
                'sync_conflicts.resolve',
            ], $viewCare, $writeCare, $record),
            RoleName::Midwife->value => array_merge($viewCare, $writeCare, $record, ['health.view_sensitive']),
            RoleName::DataClerk->value => array_merge($viewCare, $writeCare, $record),
            RoleName::PartnerViewer->value => ['reports.view_aggregate', 'reports.export'],
            RoleName::Mother->value => [],
            RoleName::SuperAdmin->value => self::permissions(),
        ];
    }

    /**
     * @param  list<string>  $permissions
     */
    public function sync(Role $role, array $permissions): void
    {
        if (in_array($role->name, [RoleName::SuperAdmin->value, RoleName::Mother->value], true)) {
            throw new DomainException(__('settings.role_locked'));
        }

        $old = $role->permissions()->pluck('name')->sort()->values()->all();
        $role->syncPermissions($permissions);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $new = $role->fresh()->permissions()->pluck('name')->sort()->values()->all();

        app(AuditLogger::class)->write(
            AuditAction::PermissionChanged,
            null,
            ['role' => $role->name, 'permissions' => $old],
            ['role' => $role->name, 'permissions' => $new],
        );
    }
}
