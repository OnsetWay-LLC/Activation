<?php

namespace App\ProjectAdmin\Services\Registration;

use App\Models\RegistrationUser;
use App\Shared\Services\AuditLogService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class RegistrationService
{
    public function __construct(
        private readonly AuditLogService $auditLogService
    ) {
    }

    public function getAll(array $filters = []): LengthAwarePaginator
    {
        $this->ensurePermission('registrations.view');

        $query = RegistrationUser::query()
            ->select([
                'id',
                'name',
                'email',
                'phone',

                // لازم تكون هون وإلا RegistrationResource بترجّعها null
                // في القائمة بينما show بترجّعها صح — والفرق بيحيّر.
                'business_name',
                'address',

                'status',
                'email_verified_at',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->latest('id');

        if (! empty($filters['search'])) {

            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {

                $q->where('name', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%")
                    ->orWhere('phone', 'ilike', "%{$search}%");

            });
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (
            array_key_exists('verified', $filters) &&
            $filters['verified'] !== null
        ) {

            if ($filters['verified']) {
                $query->whereNotNull('email_verified_at');
            } else {
                $query->whereNull('email_verified_at');
            }
        }

        $perPage = $filters['per_page'] ?? 10;

        return $query->paginate($perPage);
    }


    public function getById(int $id): RegistrationUser
    {
        $this->ensurePermission('registrations.view');

        return RegistrationUser::query()
            ->findOrFail($id);
    }


    public function update(
        int $id,
        array $data
    ): RegistrationUser {

        $this->ensurePermission('registrations.update');

        $registrationUser = RegistrationUser::query()
            ->findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | Secrets are never written to the audit trail, only the fact they changed.
        |--------------------------------------------------------------------------
        */

        $redactedValues = array_fill_keys(
            array_intersect(
                [
                    'password',
                    'email_verification_token_hash',
                ],
                array_keys($data)
            ),
            '[redacted]'
        );

        $oldValues = array_merge(
            [
                'name' =>
                    $registrationUser->name,

                'email' =>
                    $registrationUser->email,

                'phone' =>
                    $registrationUser->phone,

                'status' =>
                    $registrationUser->status,

                'updated_by' =>
                    $registrationUser->updated_by,
            ],
            $redactedValues
        );

        $registrationUser->update([
            ...$data,

            'updated_by' =>
                auth('admin-api')->id(),
        ]);

        $this->auditLogService->log(
            actionKey: 'registrations.updated',
            entityType: 'registration_user',
            entityId: $registrationUser->id,
            oldValues: $oldValues,
            newValues: array_merge(
                [
                    'name' =>
                        $registrationUser->name,

                    'email' =>
                        $registrationUser->email,

                    'phone' =>
                        $registrationUser->phone,

                    'status' =>
                        $registrationUser->status,

                    'updated_by' =>
                        $registrationUser->updated_by,
                ],
                $redactedValues
            )
        );

        return $registrationUser->refresh();
    }


    public function delete(int $id): void
    {
        $this->ensurePermission('registrations.delete');

        $registrationUser = RegistrationUser::query()
            ->findOrFail($id);

        $oldValues = [
            'name' =>
                $registrationUser->name,

            'email' =>
                $registrationUser->email,

            'phone' =>
                $registrationUser->phone,

            'status' =>
                $registrationUser->status,
        ];

        $registrationUser->delete();

        $this->auditLogService->log(
            actionKey: 'registrations.deleted',
            entityType: 'registration_user',
            entityId: $registrationUser->id,
            oldValues: $oldValues,
            newValues: null
        );
    }


    private function ensurePermission(string $permission): void
    {
        $admin = auth('admin-api')->user();

        if (! $admin) {
            abort(401, 'Unauthenticated.');
        }

        if ($admin->role_key === 'super_admin') {
            return;
        }

        if (! $admin->hasAdminPermission($permission)) {
            abort(403, 'You do not have permission to perform this action.');
        }
    }
}