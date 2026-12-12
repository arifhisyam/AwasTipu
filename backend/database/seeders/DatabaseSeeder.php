<?php

namespace Database\Seeders;

use App\Enums\EntityType;
use App\Enums\Modus;
use App\Enums\ReportStatus;
use App\Enums\UserRole;
use App\Models\Report;
use App\Models\ReportedEntity;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with demo data for local development.
     *
     * Demo accounts (local only — never use these in production):
     *   admin@awastipu.test / password
     *   user@awastipu.test  / password
     */
    public function run(): void
    {
        $admin = User::factory()->admin()->create([
            'name' => 'Admin AwasTipu',
            'email' => 'admin@awastipu.test',
        ]);

        $user = User::factory()->create([
            'name' => 'Pengguna Contoh',
            'email' => 'user@awastipu.test',
        ]);

        // Verified report: bank account 12345678, "won Rp10 million, pay an admin fee" scam.
        $account = ReportedEntity::create([
            'type' => EntityType::Account,
            'value_normalized' => '12345678',
            'bank_name' => 'BRI',
        ]);

        $approved = new Report([
            'user_id' => $user->id,
            'entity_id' => $account->id,
            'modus' => Modus::Hadiah,
            'description' => 'Saya dapat pesan WhatsApp yang bilang saya menang hadiah Rp10 juta dari undian. '
                .'Untuk mencairkan hadiah, saya diminta transfer biaya admin Rp250.000 ke rekening BRI 12345678.',
        ]);
        $approved->forceFill([
            'status' => ReportStatus::Approved,
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ])->save();

        // verified_report_count only counts approved reports.
        $account->increment('verified_report_count');

        // Pending report: must NOT affect check results until an admin approves it.
        $phone = ReportedEntity::create([
            'type' => EntityType::Phone,
            'value_normalized' => '6281234567890',
        ]);

        Report::create([
            'user_id' => $user->id,
            'entity_id' => $phone->id,
            'modus' => Modus::Belanja,
            'description' => 'Penjual online meminta transfer dulu, setelah itu nomornya tidak bisa dihubungi.',
        ]);
    }
}
