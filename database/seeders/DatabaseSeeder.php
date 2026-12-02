<?php

namespace Database\Seeders;

use App\Models\JobPosting;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $mahasiswa = User::updateOrCreate(
            ['email' => 'mhs@untidar.ac.id'],
            [
                'name' => 'Mahasiswa Uji',
                'password' => Hash::make('password123'),
                'role' => 'mahasiswa',
                'is_verified' => true,
            ]
        );

        StudentProfile::updateOrCreate(
            ['user_id' => $mahasiswa->id],
            [
                'nim' => '2200000001',
                'prodi' => 'Teknologi Informasi',
                'gpa' => 3.50,
            ]
        );

        $mitra1 = User::updateOrCreate(
            ['email' => 'mitra1@company.com'],
            [
                'name' => 'PT Solusi Magelang',
                'password' => Hash::make('password123'),
                'role' => 'penyedia',
                'is_verified' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'mitra2@company.com'],
            [
                'name' => 'CV Karya Tidar',
                'password' => Hash::make('password123'),
                'role' => 'penyedia',
                'is_verified' => true,
            ]
        );

        JobPosting::updateOrCreate(
            ['provider_id' => $mitra1->id, 'title' => 'Backend Developer Intern'],
            [
                'description' => 'Membangun REST API Laravel untuk aplikasi layanan UMKM lokal Magelang.',
                'quota' => 3,
                'status' => 'open',
            ]
        );

        JobPosting::updateOrCreate(
            ['provider_id' => $mitra1->id, 'title' => 'Mobile Flutter Intern'],
            [
                'description' => 'Mengembangkan aplikasi mobile Android/iOS dengan state management Provider.',
                'quota' => 2,
                'status' => 'open',
            ]
        );
    }
}
