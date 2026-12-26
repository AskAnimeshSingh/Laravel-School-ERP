<?php

namespace Database\Seeders;

use App\Models\WebsiteGalleryItem;
use App\Models\WebsitePage;
use App\Models\WebsitePost;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

/**
 * Sample pictures and posts so the website can be previewed. Deliberately not
 * part of DatabaseSeeder. It only fills empty fields and adds missing records.
 *
 * php artisan db:seed --class=WebsiteDemoSeeder
 */
class WebsiteDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(WebsiteContentSeeder::class);

        $this->slider();
        $this->pictures();
        $this->posts();
        $this->gallery();
        $this->contactDetails();
    }

    private function image(string $name): string
    {
        return "uploads/website/demo/{$name}.jpg";
    }

    /**
     * Add the home hero slider if there is none, and give empty slides a sample picture.
     */
    private function slider(): void
    {
        $home = WebsitePage::query()->where('slug', 'home')->firstOrFail();

        $slider = $home->sections()->where('type', 'slider')->first() ?? $home->sections()->create([
            'type' => 'slider',
            'heading' => 'Home hero slider',
            'items' => (new WebsiteContentSeeder)->slides(),
            'sort_order' => 0,
            'is_active' => true,
        ]);

        $images = ['school', 'classroom', 'sports', 'festival'];
        $items = $slider->items ?? [];

        foreach ($items as $index => $item) {
            $items[$index]['image'] = $item['image'] ?? (isset($images[$index]) ? $this->image($images[$index]) : null);
        }

        $slider->update(['items' => $items]);
    }

    private function pictures(): void
    {
        $sectionImages = [
            'home' => ['Welcome to our school' => 'school'],
            'about' => ['Who we are' => 'assembly', 'The inspiration behind our name' => 'flag'],
            'our-history' => ['Our journey' => 'school'],
            'principals-message' => ["From the Principal's desk" => 'person'],
            'academics' => ['How learning progresses' => 'classroom'],
            'admissions' => ['Joining our school' => 'assembly'],
        ];

        $cardImages = [
            'home' => ['Our academic stages' => ['classroom', 'science', 'library']],
            'vision-mission-values' => ['Our values' => ['flag', 'assembly', 'classroom', 'sports']],
            'leadership' => ['School leadership' => ['school', 'person', 'library']],
            'nursery-primary' => ['What children learn' => ['library', 'classroom', 'school', 'art']],
            'upper-primary' => ['Subjects' => ['library', 'classroom', 'science', 'flag']],
            'teaching-methodology' => ['Our approach' => ['science', 'classroom', 'library', 'assembly']],
            'facilities' => ['Our facilities' => ['classroom', 'library', 'sports', 'water']],
            'student-life' => ['Activities' => ['assembly', 'sports', 'art', 'trophy']],
        ];

        foreach (WebsitePage::query()->with('sections')->get() as $page) {
            foreach ($page->sections as $section) {
                $image = $sectionImages[$page->slug][$section->heading] ?? null;

                if ($image && ! $section->image_path) {
                    // Text sections become side-by-side so the picture sits next to the words.
                    $section->update(['type' => 'image_text', 'image_path' => $this->image($image)]);
                }

                if ($images = $cardImages[$page->slug][$section->heading] ?? null) {
                    $items = $section->items ?? [];

                    foreach ($items as $index => $item) {
                        $items[$index]['image'] = $item['image'] ?? (isset($images[$index]) ? $this->image($images[$index]) : null);
                    }

                    $section->update(['items' => $items]);
                }
            }
        }
    }

    private function posts(): void
    {
        $posts = [
            ['notice', 'Admission enquiries for the new session', 'classroom', null, 'Parents can contact the school office about admission to Nursery through Class 8.'],
            ['notice', 'Winter school timings', 'school', null, 'Revised school timings apply during the winter weeks.'],
            ['news', 'Reading week in the library corner', 'library', null, 'Students read stories aloud and shared their favourite books.'],
            ['event', 'Republic Day celebration', 'flag', '2027-01-26', 'Flag hoisting, patriotic songs and student presentations.'],
            ['event', 'Annual sports day', 'sports', '2027-02-13', 'Races, team games and prizes for every class.'],
            ['event', 'Science exhibition', 'science', '2027-02-28', 'Simple models and experiments prepared by students.'],
            ['event', 'Cultural function', 'festival', '2027-03-20', 'Songs, dance and short plays by our students.'],
            ['achievement', 'Block-level quiz participation', 'trophy', null, 'Our students took part in a general knowledge quiz.'],
            ['achievement', 'Drawing competition winners', 'art', null, 'Young artists were appreciated for their creative work.'],
            ['achievement', 'Full attendance appreciation', 'assembly', null, 'Students with regular attendance were recognised in assembly.'],
        ];

        foreach ($posts as $index => [$type, $title, $image, $eventDate, $summary]) {
            WebsitePost::query()->firstOrCreate(['slug' => 'sample-'.str($title)->slug()], [
                'type' => $type,
                'title' => $title,
                'excerpt' => 'Sample entry. '.$summary,
                'body' => "{$summary}\n\n*This is a sample entry. Edit or delete it from Website CMS → News & events.*",
                'image_path' => $this->image($image),
                'event_date' => $eventDate,
                'published_at' => now()->subDays($index),
                'is_published' => true,
            ]);
        }
    }

    private function gallery(): void
    {
        if (WebsiteGalleryItem::query()->exists()) {
            return;
        }

        $albums = [
            'Campus' => ['school' => 'School building', 'classroom' => 'Classroom', 'library' => 'Library corner', 'water' => 'Drinking water'],
            'Activities' => ['assembly' => 'Morning assembly', 'sports' => 'Games period', 'art' => 'Art class', 'science' => 'Science corner'],
            'Celebrations' => ['flag' => 'National festival', 'festival' => 'Festival celebration', 'trophy' => 'Prize day'],
        ];

        $order = 0;

        foreach ($albums as $album => $items) {
            foreach ($items as $image => $title) {
                WebsiteGalleryItem::query()->create([
                    'album' => $album,
                    'title' => $title.' (sample)',
                    'image_path' => $this->image($image),
                    'sort_order' => $order += 10,
                    'is_active' => true,
                ]);
            }
        }
    }

    /**
     * Obviously fake placeholders, written only where nothing is set.
     */
    private function contactDetails(): void
    {
        $settings = app(SettingsService::class);

        foreach (['phone' => '+91 00000 00000', 'email' => 'office@example.com'] as $key => $value) {
            if (blank($settings->get('website', $key))) {
                $settings->set('website', $key, $value);
            }
        }
    }
}
