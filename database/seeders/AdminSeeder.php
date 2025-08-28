<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Vérifier si un admin existe déjà
        $existingAdmin = User::where('email', 'admin@admin.com')->first();
        
        if (!$existingAdmin) {
            // Créer le compte administrateur par défaut
            User::create([
                'name' => 'Administrateur',
                'email' => 'admin@admin.com',
                'password' => Hash::make('admin123'),
                'email_verified_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->command->info('✅ Compte administrateur créé avec succès !');
            $this->command->info('📧 Email: admin@admin.com');
            $this->command->info('🔑 Mot de passe: admin123');
            $this->command->warn('⚠️  N\'oubliez pas de changer ces identifiants en production !');
        } else {
            $this->command->info('ℹ️  Un compte administrateur existe déjà.');
        }
    }
}
