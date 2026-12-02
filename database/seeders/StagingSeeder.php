<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Test data for a NEW staging (or local) database, after:
 *
 *   php artisan db:load-base-schema --force
 *   php artisan migrate --force
 *   php artisan db:seed --class=StagingSeeder --force
 *
 * Creates: every permission the code checks, the Admin/User roles, one admin
 * login, one test client with three Riyadh locations, and one test driver with
 * NO push token (nothing here can notify a real phone).
 *
 * Re-runnable: existing rows are kept and passwords are only set on creation.
 * Set STAGING_ADMIN_PASSWORD / STAGING_DRIVER_PASSWORD to choose passwords;
 * otherwise random ones are generated and printed once.
 *
 * Refuses on the production Railway environment and on any database that
 * already holds tasks or other users.
 */
class StagingSeeder extends Seeder
{
    public const ADMIN_EMAIL     = 'admin@staging.gosample.test';
    public const DRIVER_USERNAME = 'test.driver';
    public const CLIENT_NAME     = 'Staging Test Lab';

    /** Every permission name the application checks (seeded list + Gate/@can usages). */
    private const PERMISSIONS = [
        'user_management_access',
        'permission_create',
        'permission_edit',
        'permission_show',
        'permission_delete',
        'permission_access',
        'role_create',
        'role_edit',
        'role_show',
        'role_delete',
        'role_access',
        'user_create',
        'user_edit',
        'user_show',
        'user_delete',
        'user_access',
        'driver_create',
        'driver_edit',
        'driver_show',
        'driver_delete',
        'driver_access',
        'car_create',
        'car_edit',
        'car_show',
        'car_delete',
        'car_access',
        'attendance_create',
        'attendance_edit',
        'attendance_show',
        'attendance_delete',
        'attendance_access',
        'barcode_create',
        'barcode_edit',
        'barcode_show',
        'barcode_delete',
        'barcode_access',
        'car_driver_create',
        'car_driver_edit',
        'car_driver_show',
        'car_driver_delete',
        'car_driver_access',
        'car_link_history_create',
        'car_link_history_edit',
        'car_link_history_show',
        'car_link_history_delete',
        'car_link_history_access',
        'client_create',
        'client_edit',
        'client_show',
        'client_delete',
        'client_access',
        'location_create',
        'location_edit',
        'location_show',
        'location_delete',
        'location_access',
        'container_create',
        'container_edit',
        'container_show',
        'container_delete',
        'container_access',
        'client_location_create',
        'client_location_edit',
        'client_location_show',
        'client_location_delete',
        'client_location_access',
        'client_account_create',
        'client_account_edit',
        'client_account_show',
        'client_account_delete',
        'client_account_access',
        'contact_create',
        'contact_edit',
        'contact_show',
        'contact_delete',
        'contact_access',
        'task_create',
        'task_edit',
        'task_show',
        'task_delete',
        'task_access',
        'sample_create',
        'sample_edit',
        'sample_show',
        'sample_delete',
        'sample_access',
        'term_create',
        'term_edit',
        'term_show',
        'term_delete',
        'term_access',
        'elm_notification_show',
        'elm_notification_access',
        'driver_schedule_create',
        'driver_schedule_edit',
        'driver_schedule_show',
        'driver_schedule_delete',
        'driver_schedule_access',
        'profile_password_edit',
        'scheduled_task_mass_delete',
        'location_audit_access',
        'driver_tracking_access',
        'task_status_test_update',
        'report_access',
        'task_export',
        'api_ayenati_access',
        'api_ayenati_create',
        'api_ayenati_delete',
        'api_ayenati_edit',
        'api_ayenati_show',
        'audit_log_access',
        'audit_log_show',
        'bank_access',
        'bank_create',
        'bank_edit',
        'bank_show',
        'car',
        'check_receiving_details',
        'check_receiving_details_advanced',
        'city_access',
        'city_create',
        'city_edit',
        'city_show',
        'client_address_access',
        'client_address_create',
        'client_address_edit',
        'client_address_show',
        'client_driver_access',
        'client_driver_create',
        'client_driver_delete',
        'client_driver_edit',
        'client_driver_show',
        'confirm_all',
        'coupon_access',
        'coupon_create',
        'coupon_edit',
        'coupon_show',
        'daily',
        'dashboards',
        'delayeddashboard',
        'delivery_time_access',
        'delivery_time_create',
        'delivery_time_edit',
        'delivery_time_show',
        'elm_notification_create',
        'elm_notification_delete',
        'elm_notification_edit',
        'map',
        'mark_as_lost',
        'money_transfer_access',
        'money_transfer_create',
        'money_transfer_delete',
        'money_transfer_edit',
        'money_transfer_show',
        'notification_access',
        'notification_create',
        'notification_delete',
        'notification_edit',
        'notification_show',
        'product_access',
        'product_create',
        'product_edit',
        'product_show',
        'products_city_access',
        'products_city_create',
        'products_city_edit',
        'products_city_show',
        'products_preference_access',
        'products_preference_create',
        'products_preference_edit',
        'products_preference_show',
        'products_preferences_value_access',
        'products_preferences_value_create',
        'products_preferences_value_edit',
        'products_preferences_value_show',
        'scheduled_task_access',
        'scheduled_task_create',
        'scheduled_task_delete',
        'scheduled_task_edit',
        'scheduled_task_show',
        'settings',
        'shipment_access',
        'shipment_create',
        'shipment_show',
        'swaprequest_access',
        'swaprequest_create',
        'swaprequest_delete',
        'swaprequest_edit',
        'swaprequest_show',
        'task_edit_times',
        'task_missing',
        'task_scan',
        'tasks',
        'unused_tasks',
        'user_alert_create',
        'user_alert_delete',
        'user_alert_edit',
        'users',
        'view_bag_container_details',
        'zone_access',
        'zone_create',
        'zone_delete',
        'zone_edit',
        'zone_show',
    ];

    private const LOCATIONS = [
        ['name' => 'Test Hospital A',  'arabic_name' => 'مستشفى تجريبي أ',  'neighborhood' => 'Al Olaya',  'lat' => 24.7136, 'lng' => 46.6753],
        ['name' => 'Test Clinic B',    'arabic_name' => 'عيادة تجريبية ب',  'neighborhood' => 'Al Malaz',  'lat' => 24.6877, 'lng' => 46.7219],
        ['name' => 'Test Central Lab', 'arabic_name' => 'المختبر التجريبي', 'neighborhood' => 'Al Nakheel', 'lat' => 24.7743, 'lng' => 46.6386],
    ];

    public function run(): void
    {
        if (env('RAILWAY_ENVIRONMENT_NAME') === 'production') {
            $this->command->error('Refusing: StagingSeeder never runs on the production environment.');

            return;
        }

        if (DB::table('tasks')->exists() || DB::table('users')->where('email', '!=', self::ADMIN_EMAIL)->exists()) {
            $this->command->error('Refusing: this database already has real tasks or users.');

            return;
        }

        $now = now();

        // 1. Permissions (Spatie, guard "web") and roles; Admin gets every permission.
        foreach (self::PERMISSIONS as $name) {
            DB::table('permissions')->insertOrIgnore(['name' => $name, 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now]);
        }

        DB::table('roles')->insertOrIgnore([
            ['id' => 1, 'name' => 'Admin', 'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
            ['id' => 2, 'name' => 'User',  'guard_name' => 'web', 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('role_has_permissions')->insertOrIgnore(
            DB::table('permissions')->pluck('id')->map(fn ($id) => ['permission_id' => $id, 'role_id' => 1])->all()
        );

        // 2. Admin login.
        $adminPassword = null;
        $adminId = DB::table('users')->where('email', self::ADMIN_EMAIL)->value('id');

        if (!$adminId) {
            $adminPassword = env('STAGING_ADMIN_PASSWORD') ?: Str::random(20);
            $adminId = DB::table('users')->insertGetId([
                'name' => 'Staging Admin', 'email' => self::ADMIN_EMAIL, 'password' => Hash::make($adminPassword),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        DB::table('model_has_roles')->insertOrIgnore(['role_id' => 1, 'model_type' => \App\Models\User::class, 'model_id' => $adminId]);

        // 3. Test client and its locations.
        $clientId = DB::table('clients')->where('english_name', self::CLIENT_NAME)->value('id')
            ?? DB::table('clients')->insertGetId([
                'english_name' => self::CLIENT_NAME, 'arabic_name' => 'مختبر تجريبي', 'status' => '1',
                'email' => 'lab@staging.gosample.test', 'created_at' => $now, 'updated_at' => $now,
            ]);

        foreach (self::LOCATIONS as $location) {
            $locationId = DB::table('locations')->where('name', $location['name'])->value('id')
                ?? DB::table('locations')->insertGetId($location + ['city' => 'Riyadh', 'status' => 1, 'created_at' => $now, 'updated_at' => $now]);

            if (!DB::table('client_location')->where(['client_id' => $clientId, 'location_id' => $locationId])->exists()) {
                DB::table('client_location')->insert(['client_id' => $clientId, 'location_id' => $locationId, 'created_at' => $now, 'updated_at' => $now]);
            }
        }

        // 4. Test driver, without an FCM token.
        $driverPassword = null;

        if (!DB::table('drivers')->where('username', self::DRIVER_USERNAME)->exists()) {
            $driverPassword = env('STAGING_DRIVER_PASSWORD') ?: Str::random(12);
            DB::table('drivers')->insert([
                'name' => 'Test Driver', 'mobile' => '0500000000', 'email' => 'driver@staging.gosample.test',
                'username' => self::DRIVER_USERNAME, 'password' => Hash::make($driverPassword), 'fcm_token' => null,
                'status' => '1', 'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $this->command->info(sprintf(
            'Staging data ready: %d permissions, client #%d with %d locations, driver "%s".',
            DB::table('permissions')->count(), $clientId, count(self::LOCATIONS), self::DRIVER_USERNAME
        ));
        $this->command->line('Admin login:  ' . self::ADMIN_EMAIL . '  /  ' . ($adminPassword ?? '(unchanged)'));
        $this->command->line('Driver login: ' . self::DRIVER_USERNAME . '  /  ' . ($driverPassword ?? '(unchanged)'));
    }
}
