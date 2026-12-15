<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed only foundational roles, Schools/Departments/Programs, and Super Admin.
     * No demo faculty, coordinators, students, or sample courses are created.
     */
    public function run()
    {
        // 1. Seed Schools, Departments, and Programs
        $this->call([
            SchoolAndDepartmentSeeder::class,
        ]);

        // 2. Ensure all system Roles exist
        $roles = [
            'sa',
            'admin',
            'staff',
            'student',
            'sta',
            'stu',
            'civil_admin',
            'ssh_admin',
        ];

        foreach ($roles as $roleName) {
            $role = Role::withTrashed()->firstOrCreate(['name' => $roleName]);
            if ($role->trashed()) {
                $role->restore();
            }
        }

        // 3. Ensure default Super Admin exists (without resetting password if already customized)
        $profile = Profile::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'first_name' => 'Super',
                'last_name' => 'Admin',
                'email' => 'superadmin@vignan.ac.in',
                'roles_id' => 'sa',
                'schools_id' => null,
                'departments_id' => null,
                'designation' => 'Super Administrator',
            ]
        );

        User::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'password' => Hash::make('Vu_Super@123'),
                'profile_id' => $profile->id,
                'failed_login_attempts' => 0,
                'requires_password_reset' => 0,
            ]
        );
    }
}
