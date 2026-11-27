<?php

namespace Database\Seeders;

use App\Models\Notice;
use App\Models\User;
use App\Services\Communication\AlertRuleService;
use App\Services\Communication\NotificationTemplateService;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class CommunicationDemoSeeder extends Seeder
{
    public function run(): void
    {
        /** @var NotificationTemplateService $templates */
        $templates = app(NotificationTemplateService::class);
        $templates->ensureDefaults();

        /** @var AlertRuleService $alerts */
        $alerts = app(AlertRuleService::class);
        $alerts->ensureDefaults();

        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);
        $settings->set('whatsapp', 'status', 'NOT LINKED');

        $author = User::query()->whereHas('role', fn ($q) => $q->where('code', 'principal'))->first()
            ?? User::query()->first();

        if ($author) {
            Notice::query()->updateOrCreate(
                ['title' => 'Welcome to the communication hub'],
                [
                    'title_hi' => 'संचार केंद्र में स्वागत है',
                    'body' => 'Notices, SMS dispatches, complaints, and alert rules are managed from the Communication module.',
                    'body_hi' => 'सूचनाएँ, एसएमएस, शिकायतें और अलर्ट इसी मॉड्यूल से प्रबंधित होती हैं।',
                    'audience' => 'all',
                    'status' => Notice::STATUS_PUBLISHED,
                    'published_at' => now(),
                    'created_by' => $author->id,
                ],
            );
        }
    }
}
