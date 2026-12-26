<?php

namespace App\Services\Website;

use App\Services\SettingsService;

class WebsiteSettings
{
    public const GROUP = 'website';

    /**
     * Setting keys holding an uploaded image, with their admin labels.
     */
    public const IMAGES = [
        'logo_header' => 'Header and footer logo (wide, white background)',
        'logo_footer' => 'Emblem for page banners (transparent background)',
        'favicon' => 'Favicon (square PNG)',
        'share_image' => 'Default social share image',
    ];

    public function __construct(private SettingsService $settings) {}

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'header_button_label' => 'Admission Enquiry',
            'header_button_url' => 'contact',
            'footer_about' => 'A school from Nursery to Class 8 in Ramnagar, Chitrakoot, inspired by the courage of Maharani Avantibai.',
            'footer_note' => 'All rights reserved.',
            'phone' => '',
            'whatsapp' => '',
            'email' => '',
            'address' => 'Ramnagar, Chitrakoot, Uttar Pradesh',
            'locality' => 'Ramnagar',
            'state' => 'Uttar Pradesh',
            'postal_code' => '',
            'office_hours' => 'Monday to Saturday, during school hours',
            'map_embed_url' => '',
            'facebook_url' => '',
            'instagram_url' => '',
            'youtube_url' => '',
            'parent_portal_url' => '',
            'staff_portal_url' => '',
            'management_portal_url' => '',
            'parent_portal_label' => 'Parent Portal',
            'staff_portal_label' => 'Staff Portal',
            'management_portal_label' => 'Management Login',
            'footer_about_title' => 'About us',
            'footer_links_title' => 'Quick links',
            'footer_contact_title' => 'Contact us',
            'contact_form_title' => 'Send us a message',
            'contact_visit_title' => 'Visit the school',
            'contact_privacy_note' => 'We use these details only to reply to you.',
            'subpages_title' => 'In this section',
            'more_updates_title' => 'More updates',
            'logo_header' => 'uploads/website/brand/logo-horizontal.png',
            'logo_footer' => 'uploads/website/brand/favicon-512.png',
            'favicon' => 'uploads/website/brand/favicon-48.png',
            'share_image' => 'uploads/website/brand/logo-horizontal.png',
        ];
    }

    /**
     * ERP login links shown in the top bar and footer. A blank button name hides the link.
     *
     * @param  array<string, mixed>  $site
     * @return array<string, string>
     */
    public static function portals(array $site): array
    {
        $portals = [];

        foreach (['parent' => 'login', 'staff' => 'login', 'management' => 'admin'] as $key => $route) {
            if (filled($site["{$key}_portal_label"])) {
                $portals[$site["{$key}_portal_label"]] = $site["{$key}_portal_url"] ?: route($route);
            }
        }

        return $portals;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        $stored = array_filter($this->settings->getGroup(self::GROUP), fn (mixed $value): bool => $value !== null);

        return [
            ...self::defaults(),
            ...$stored,
            'school_name' => $this->settings->schoolName(),
            'school_name_hi' => $this->settings->schoolNameHi(),
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function save(array $values): void
    {
        $this->settings->setMany(self::GROUP, array_map(fn (mixed $value): mixed => $value ?? '', $values));
    }
}
