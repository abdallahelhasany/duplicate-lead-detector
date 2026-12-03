<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\DuplicateDetector;
use App\Services\LeadRegistrar;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Demo accounts, all with the password "password". */
    private const USERS = [
        ['Demo Admin', 'admin@example.test', User::ADMIN],
        ['Demo Reviewer', 'reviewer@example.test', User::REVIEWER],
        ['Demo Viewer', 'viewer@example.test', User::VIEWER],
    ];

    /** A deliberately messy list: same companies in Arabic and English, phones in three formats, gmail dots and plus tags. */
    private const LEADS = [
        ['Website form', 'Ahmed Hassan', 'Al Nour Technology LLC', 'ahmed.hassan@nourtech.com', '+20 100 123 4567'],
        ['Website form', 'Mona Adel', 'Delta Engineering', 'mona.adel@gmail.com', '0111 222 3344'],
        ['Website form', 'Karim Said', 'Cairo Real Estate Co.', 'karim.said@gmail.com', '010 9876 5432'],
        ['Website form', 'Samir Gad', 'Gad Logistics', 'samir@gadlogistics.com', '0122 333 4455'],
        ['Website form', 'Laila Farouk', 'Misr Pharma', 'laila@misrpharma.com', '02 2345 6789'],
        ['CRM import', 'أحمد حسن', 'شركة النور للتقنية ش.م.م', 'a.hassan@nourtech.com', '01001234567'],
        ['CRM import', 'M. Adel', 'Delta Trading', 'monaadel+promo@gmail.com', null],
        ['CRM import', 'هاني فؤاد', 'مجموعة الأمل للتجارة', 'hany.fouad@gmail.com', '01555667788'],
        ['CRM import', 'Sameer Gad', 'Gad Logistic Services', null, '+20 122 333 4455'],
        ['CRM import', 'ليلى فاروق', 'مصر للأدوية', null, null],
        ['Trade show', 'Ahmed H.', 'El-Nour Tech Co.', null, '00201001234567'],
        ['Trade show', 'Hany Fouad', 'Al Amal Trading Group', 'hany.fouad@gmail.com', null],
        ['Trade show', 'Karim Hassan', 'Cairo Real Estate', 'kareem.h@gmail.com', '010 9876 0000'],
        ['Trade show', 'Youssef Mahmoud', 'Horizon Foods', 'youssef@horizonfoods.com', '0100 555 1212'],
        ['Trade show', 'Nada Samy', 'Delta Engineering', 'nada@deltaeng.com', '0128 777 1010'],
        ['Referral', 'Youssef Mahmoud', 'Horizon Food', 'youssef@horizonfoods.com', null],
        ['Referral', 'Rania Khaled', 'Sun Software', 'rania@sunsoft.io', '0100 999 8888'],
        ['Referral', 'Rania K.', 'SUN software LLC', 'rania.k@sunsoft.io', '01009998888'],
        ['Referral', 'Tarek Nabil', 'Nile Contracting', null, '12345'],
        ['Referral', 'Tarek Nabil', 'Nile Trading', null, '12345'],
    ];

    public function run(LeadRegistrar $registrar, DuplicateDetector $detector): void
    {
        foreach (self::USERS as [$name, $email, $role]) {
            User::query()->updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'role' => $role, 'email_verified_at' => now()],
            );
        }

        foreach (self::LEADS as [$source, $name, $company, $email, $phone]) {
            $registrar->create($source, compact('name', 'company', 'email', 'phone'));
        }

        $detector->detect();
    }
}
