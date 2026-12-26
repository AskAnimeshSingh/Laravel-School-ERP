<?php

namespace App\Http\Controllers\Website\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use App\Services\Website\WebsiteMedia;
use App\Services\Website\WebsiteSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingController extends Controller
{
    public function edit(WebsiteSettings $settings): View
    {
        return view('website.admin.settings', ['site' => $settings->all()]);
    }

    public function update(Request $request, WebsiteSettings $settings, SettingsService $identity, WebsiteMedia $media, AuditLogger $auditLogger): RedirectResponse
    {
        $url = ['nullable', 'url:http,https', 'max:500'];
        $link = ['nullable', 'string', 'max:500', 'not_regex:/^\s*(javascript|data|vbscript):/i'];
        $text = ['nullable', 'string', 'max:500'];

        $data = $request->validate([
            'school_name' => ['sometimes', 'required', 'string', 'max:180'],
            'school_name_hi' => ['nullable', 'string', 'max:180'],
            ...array_fill_keys(['parent_portal_label', 'staff_portal_label', 'management_portal_label'], ['nullable', 'string', 'max:40']),
            ...array_fill_keys(['footer_about_title', 'footer_links_title', 'footer_contact_title', 'contact_form_title', 'contact_visit_title', 'contact_privacy_note', 'subpages_title', 'more_updates_title'], $text),
            'header_button_label' => ['nullable', 'string', 'max:40'],
            'header_button_url' => $link,
            'footer_about' => $text,
            'footer_note' => $text,
            'phone' => ['nullable', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'address' => $text,
            'locality' => $text,
            'state' => $text,
            'postal_code' => ['nullable', 'string', 'max:10'],
            'office_hours' => $text,
            'map_embed_url' => ['nullable', 'url:https', 'starts_with:https://www.google.com/maps/embed', 'max:1000'],
            'facebook_url' => $url,
            'instagram_url' => $url,
            'youtube_url' => $url,
            'parent_portal_url' => $url,
            'staff_portal_url' => $url,
            'management_portal_url' => $url,
            ...array_fill_keys(array_keys(WebsiteSettings::IMAGES), WebsiteMedia::IMAGE_RULES),
        ]);

        $current = $settings->all();

        foreach (array_keys(WebsiteSettings::IMAGES) as $field) {
            $data[$field] = $media->replace($request, $field, $current[$field] ?: null, 'seo');

            // Removing an image falls back to the bundled brand file.
            $data[$field] ??= WebsiteSettings::defaults()[$field];
        }

        // The school name is shared with the ERP, so it lives in the identity settings.
        foreach (['school_name' => 'name_en', 'school_name_hi' => 'name_hi'] as $field => $key) {
            if (array_key_exists($field, $data)) {
                $identity->set('identity', $key, $data[$field] ?? '');
                unset($data[$field]);
            }
        }

        $settings->save($data);
        $auditLogger->log('website', 'settings.update');

        return back()->with('success', 'Website settings saved.');
    }
}
