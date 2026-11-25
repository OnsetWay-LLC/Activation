<?php

namespace Database\Seeders\ProjectAdmin;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AdminRbacSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {

            // 1. Super Admin Role
            DB::table('admin_roles')->updateOrInsert(
                ['key' => 'super_admin'],
                [
                    'name' => 'Super Admin',
                    'description' => 'Full access to the Project Admin Dashboard.',
                    'is_system' => true,
                    'is_active' => true,
                    'updated_at' => now(),
                    'created_at' => now(),
                ]
            );

            $superAdminRoleId = DB::table('admin_roles')
                ->where('key', 'super_admin')
                ->value('id');

            // 2. Permissions
            $permissions = [

                // Dashboard
                ['name' => 'View Dashboard', 'key' => 'dashboard.view', 'module' => 'dashboard'],

                // Admins
                ['name' => 'View Admins', 'key' => 'admins.view', 'module' => 'admins'],
                ['name' => 'Create Admins', 'key' => 'admins.create', 'module' => 'admins'],
                ['name' => 'Update Admins', 'key' => 'admins.update', 'module' => 'admins'],
                ['name' => 'Delete Admins', 'key' => 'admins.delete', 'module' => 'admins'],
                ['name' => 'Manage Admin Permissions', 'key' => 'admins.permissions.manage', 'module' => 'admins'],

                // Products (المنتجات المربوطة على خدمة التفعيل)
                ['name' => 'View Products', 'key' => 'products.view', 'module' => 'products'],
                ['name' => 'Manage Products', 'key' => 'products.manage', 'module' => 'products'],

                // Plans
                ['name' => 'View Plans', 'key' => 'plans.view', 'module' => 'plans'],
                ['name' => 'Create Plans', 'key' => 'plans.create', 'module' => 'plans'],
                ['name' => 'Update Plans', 'key' => 'plans.update', 'module' => 'plans'],
                ['name' => 'Delete Plans', 'key' => 'plans.delete', 'module' => 'plans'],

                // Registrations
                ['name' => 'View Registrations', 'key' => 'registrations.view', 'module' => 'registrations'],
                ['name' => 'Delete Registrations', 'key' => 'registrations.delete', 'module' => 'registrations'],
                ['name' => 'Update Registrations', 'key' => 'registrations.update', 'module' => 'registrations'],

                // Quotes
                ['name' => 'View Quotes', 'key' => 'quotes.view', 'module' => 'quotes'],
                ['name' => 'Update Quotes', 'key' => 'quotes.update', 'module' => 'quotes'],
                ['name' => 'Send Quotes', 'key' => 'quotes.send', 'module' => 'quotes'],

                // Payments
                ['name' => 'View Payments', 'key' => 'payments.view', 'module' => 'payments'],
                ['name' => 'Verify Payments', 'key' => 'payments.verify', 'module' => 'payments'],
                ['key' => 'payments.reject','name' => 'Reject Payments', 'module' => 'payments'],

                // Activation
                ['name' => 'View Activations', 'key' => 'activations.view', 'module' => 'activations'],
                ['name' => 'Create Activation Link', 'key' => 'activations.create', 'module' => 'activations'],
                ['name' => 'Send Activation Link', 'key' => 'activations.send', 'module' => 'activations'],
                [ 'key' => 'activations.generate','name' => 'Generate Activation Links', 'module' => 'activations'],

                // Subscriptions
                ['name' => 'View Subscriptions', 'key' => 'subscriptions.view', 'module' => 'subscriptions'],
                ['name' => 'Renew Subscription', 'key' => 'subscriptions.renew', 'module' => 'subscriptions'],
                ['name' => 'Upgrade Subscription', 'key' => 'subscriptions.upgrade', 'module' => 'subscriptions'],
                ['name' => 'Downgrade Subscription', 'key' => 'subscriptions.downgrade', 'module' => 'subscriptions'],

                // Notifications
                ['name' => 'View Notifications', 'key' => 'notifications.view', 'module' => 'notifications'],
                ['name' => 'Send Notifications', 'key' => 'notifications.send', 'module' => 'notifications'],

                // Audit Logs
                ['name' => 'View Audit Logs', 'key' => 'audit_logs.view', 'module' => 'audit_logs'],

                // Tenants
                ['name' => 'View Tenants', 'key' => 'tenants.view', 'module' => 'tenants'],

                // Quotes
                ['name' => 'View Quotes', 'key' => 'quotes.view', 'module' => 'quotes'],
                ['name' => 'Update Quotes', 'key' => 'quotes.update', 'module' => 'quotes'],
                ['name' => 'Send Quotes', 'key' => 'quotes.send', 'module' => 'quotes'],
                ['name' => 'Approve Quotes', 'key' => 'quotes.approve', 'module' => 'quotes'],
                ['name' => 'Reject Quotes', 'key' => 'quotes.reject', 'module' => 'quotes'],
 
                 // Mail Settings
                 ['name' => 'View Mail Settings', 'key' => 'mail-settings.view', 'module' => 'mail-settings'],
                 ['name' => 'Update Mail Settings', 'key' => 'mail-settings.update', 'module' => 'mail-settings'],
                 ['name' => 'Test Mail Settings', 'key' => 'mail-settings.test', 'module' => 'mail-settings'],

                 // Payment Accounts — حساباتنا نحن، وين يحوّل العميل
                 ['name' => 'View Payment Accounts', 'key' => 'payment-accounts.view', 'module' => 'payment-accounts'],
                 ['name' => 'Create Payment Accounts', 'key' => 'payment-accounts.create', 'module' => 'payment-accounts'],
                 ['name' => 'Update Payment Accounts', 'key' => 'payment-accounts.update', 'module' => 'payment-accounts'],
                 ['name' => 'Delete Payment Accounts', 'key' => 'payment-accounts.delete', 'module' => 'payment-accounts'],

                 // Dashboard
                 ['name' => 'View Dashboard', 'key' => 'dashboard.view', 'module' => 'dashboard'],

                 
                // Reports
                 [  'name' => 'View Reports','key' => 'reports.view','module' => 'reports'],
                 [ 'name' => 'View Notifications','key' => 'notifications.view','module' => 'notifications',],
                
            ];
            
            

            foreach ($permissions as $permission) {

                DB::table('admin_permissions')->updateOrInsert(
                    ['key' => $permission['key']],
                    [
                        'name' => $permission['name'],
                        'module' => $permission['module'],
                        'updated_at' => now(),
                        'created_at' => now(),
                    ]
                );
            }

            // 3. Give Super Admin ALL permissions
            $permissionIds = DB::table('admin_permissions')
                ->pluck('id');

            foreach ($permissionIds as $permissionId) {

                DB::table('admin_role_permissions')->updateOrInsert([
                    'admin_role_id' => $superAdminRoleId,
                    'admin_permission_id' => $permissionId,
                ]);
            }

            // 4. Link existing Super Admin
            DB::table('admin_users')
                ->where('role_key', 'super_admin')
                ->update([
                    'admin_role_id' => $superAdminRoleId,
                    'updated_at' => now(),
                ]);
        });
    }
}