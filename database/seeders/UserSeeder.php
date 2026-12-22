<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultPassword = Hash::make('password');

        // 1. Admin
        $legacyAdmin = User::firstOrCreate(
            ['email' => 'admin@noon.test'],
            [
                'name' => 'أحمد المنصور (المدير العام)',
                'phone' => '0501112233',
                'role' => 'legacy_admin',
                'status' => 'inactive',
                'password' => Hash::make(Str::random(64)),
                'email_verified_at' => now(),
            ]
        );
        $admin = Admin::firstOrCreate(
            ['email' => 'admin@noon.test'],
            [
                'legacy_user_id' => $legacyAdmin->id,
                'name' => $legacyAdmin->name,
                'phone' => $legacyAdmin->phone,
                'status' => 'active',
                'password' => $defaultPassword,
                'email_verified_at' => now(),
                'super_admin' => true,
            ]
        );
        $admin->assignRole('Admin');

        // 2. Teachers
        $teachersData = [
            [
                'name' => 'أ. خليل إبراهيم (معلم الرياضيات)',
                'email' => 'teacher.math@noon.test',
                'phone' => '0502223344',
            ],
            [
                'name' => 'أ. منى الصالح (معلمة العلوم والفيزياء)',
                'email' => 'teacher.science@noon.test',
                'phone' => '0503334455',
            ],
            [
                'name' => 'أ. فهد الكردي (معلم اللغة العربية)',
                'email' => 'teacher.arabic@noon.test',
                'phone' => '0504445566',
            ],
            [
                'name' => 'أ. سارة العلي (معلمة اللغة الإنجليزية)',
                'email' => 'teacher.english@noon.test',
                'phone' => '0505556677',
            ],
        ];

        foreach ($teachersData as $tData) {
            $teacher = User::firstOrCreate(
                ['email' => $tData['email']],
                [
                    'name' => $tData['name'],
                    'phone' => $tData['phone'],
                    'role' => 'teacher',
                    'status' => 'active',
                    'password' => $defaultPassword,
                    'email_verified_at' => now(),
                ]
            );
            $teacher->assignRole('Teacher');
        }

        // 3. Guardians
        $guardiansData = [
            [
                'name' => 'عبدالله الشمري (ولي أمر)',
                'email' => 'guardian.omar@noon.test',
                'phone' => '0506667788',
            ],
            [
                'name' => 'سليمان النجار (ولي أمر)',
                'email' => 'guardian.hind@noon.test',
                'phone' => '0507778899',
            ],
        ];

        $guardians = [];
        foreach ($guardiansData as $gData) {
            $guardian = User::firstOrCreate(
                ['email' => $gData['email']],
                [
                    'name' => $gData['name'],
                    'phone' => $gData['phone'],
                    'role' => 'guardian',
                    'status' => 'active',
                    'password' => $defaultPassword,
                    'email_verified_at' => now(),
                ]
            );
            $guardian->assignRole('Guardian');
            $guardians[$gData['email']] = $guardian;
        }

        // 4. Students
        $studentsData = [
            [
                'name' => 'يوسف عبدالله الشمري',
                'email' => 'student.yousef@noon.test',
                'phone' => '0508889901',
                'guardian_email' => 'guardian.omar@noon.test',
                'relationship' => 'father',
            ],
            [
                'name' => 'ريم عبدالله الشمري',
                'email' => 'student.reem@noon.test',
                'phone' => '0508889902',
                'guardian_email' => 'guardian.omar@noon.test',
                'relationship' => 'father',
            ],
            [
                'name' => 'خالد سليمان النجار',
                'email' => 'student.khalid@noon.test',
                'phone' => '0508889903',
                'guardian_email' => 'guardian.hind@noon.test',
                'relationship' => 'father',
            ],
        ];

        foreach ($studentsData as $sData) {
            $student = User::firstOrCreate(
                ['email' => $sData['email']],
                [
                    'name' => $sData['name'],
                    'phone' => $sData['phone'],
                    'role' => 'student',
                    'status' => 'active',
                    'password' => $defaultPassword,
                    'email_verified_at' => now(),
                ]
            );
            $student->assignRole('Student');

            // Attach guardian relationship
            $guardian = $guardians[$sData['guardian_email']] ?? null;
            if ($guardian) {
                $student->guardians()->syncWithoutDetaching([
                    $guardian->id => ['relationship_type' => $sData['relationship']],
                ]);
            }
        }
    }
}
