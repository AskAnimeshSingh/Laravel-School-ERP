<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Database\Seeder;

class HolidaysDemoSeeder extends Seeder
{
    public function run(): void
    {
        $session = AcademicSession::query()->current()->first();

        if (! $session) {
            return;
        }

        $creator = User::query()->whereHas('role', fn ($q) => $q->where('code', 'principal'))->first()
            ?? User::query()->first();

        $rows = [
            ['title' => 'Independence Day', 'title_hi' => 'स्वतंत्रता दिवस', 'holiday_date' => now()->year.'-08-15', 'type' => 'public'],
            ['title' => 'Gandhi Jayanti', 'title_hi' => 'गांधी जयंती', 'holiday_date' => now()->year.'-10-02', 'type' => 'public'],
            ['title' => 'Diwali Break', 'title_hi' => 'दीवाली अवकाश', 'holiday_date' => now()->year.'-11-01', 'ends_on' => now()->year.'-11-05', 'type' => 'vacation'],
            ['title' => 'Winter Break', 'title_hi' => 'शीतकालीन अवकाश', 'holiday_date' => now()->year.'-12-25', 'ends_on' => (now()->year + 1).'-01-01', 'type' => 'vacation'],
        ];

        foreach ($rows as $row) {
            Holiday::query()->updateOrCreate(
                [
                    'academic_session_id' => $session->id,
                    'title' => $row['title'],
                    'holiday_date' => $row['holiday_date'],
                ],
                $row + [
                    'academic_session_id' => $session->id,
                    'is_active' => true,
                    'created_by' => $creator?->id,
                ],
            );
        }
    }
}
