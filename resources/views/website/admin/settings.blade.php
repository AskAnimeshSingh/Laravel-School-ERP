@extends('layouts.app')
@section('title', 'Website settings')
@section('content')
    @include('website.admin.partials.nav', ['heading' => 'Website settings'])
    @php
        $images = \App\Services\Website\WebsiteSettings::IMAGES;
        $groups = [
            'School name and logos' => ['school_name' => 'School name', 'school_name_hi' => 'School name (Hindi)'],
            'Header' => ['header_button_label' => 'Header button text (leave empty to hide)', 'header_button_url' => 'Header button link'],
            'ERP login links' => ['parent_portal_label' => 'Parent button name (empty hides it)', 'parent_portal_url' => 'Parent link (empty = this ERP)', 'staff_portal_label' => 'Staff button name', 'staff_portal_url' => 'Staff link', 'management_portal_label' => 'Management button name', 'management_portal_url' => 'Management link'],
            'Footer' => ['footer_about_title' => 'First column heading', 'footer_about' => 'About text (also the default Google description)', 'footer_links_title' => 'Links column heading', 'footer_contact_title' => 'Contact column heading', 'footer_note' => 'Copyright note'],
            'Contact details' => ['phone' => 'Phone', 'whatsapp' => 'WhatsApp number', 'email' => 'Email', 'address' => 'Address', 'locality' => 'Town / village', 'state' => 'State', 'postal_code' => 'PIN code', 'office_hours' => 'Office hours', 'map_embed_url' => 'Google Maps embed link (Share → Embed a map, copy the src link)'],
            'Social media' => ['facebook_url' => 'Facebook link', 'instagram_url' => 'Instagram link', 'youtube_url' => 'YouTube link'],
            'Headings and small texts' => ['contact_form_title' => 'Contact page: form heading', 'contact_visit_title' => 'Contact page: address heading', 'contact_privacy_note' => 'Contact page: note under the form', 'subpages_title' => 'Heading above sub-pages', 'more_updates_title' => 'Heading below a news post'],
        ];
    @endphp
    <p class="mb-3 text-sm text-slate-500">These appear on every page. Open a group, change it, then save.</p>
    <form method="POST" action="{{ route('admin.website.settings.update') }}" enctype="multipart/form-data" class="space-y-3">
        @csrf
        @method('PUT')
        @foreach ($groups as $title => $fields)
            <details class="cms-panel" @if ($loop->first || $errors->hasAny(array_keys($fields))) open @endif>
                <summary>{{ $title }}</summary>
                <div class="grid gap-4 p-4 pt-0 md:grid-cols-2">
                    @foreach ($fields as $name => $label)
                        @include('website.admin.partials.field', ['name' => $name, 'label' => $label, 'value' => $site[$name], 'type' => 'text', 'class' => '', 'required' => $name === 'school_name'])
                    @endforeach
                    @if ($loop->first)
                        @foreach ($images as $name => $label)
                            @include('website.admin.partials.image', ['name' => $name, 'label' => $label, 'path' => $site[$name]])
                        @endforeach
                    @endif
                </div>
            </details>
        @endforeach
        <div class="cms-save">
            <span class="text-sm text-slate-500">Changes go live as soon as you save.</span>
            <button class="erp-btn-primary">Save settings</button>
        </div>
    </form>
@endsection
