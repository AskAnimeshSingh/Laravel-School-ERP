<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WebsiteGalleryItem;
use App\Models\WebsiteMessage;
use App\Models\WebsitePage;
use App\Models\WebsitePost;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\SidebarItemsSeeder;
use Database\Seeders\WebsiteContentSeeder;
use Database\Seeders\WebsiteDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WebsiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, WebsiteContentSeeder::class]);
    }

    public function test_every_seeded_page_renders_with_seo_tags(): void
    {
        $this->assertSame(21, WebsitePage::query()->count());

        foreach (WebsitePage::query()->get() as $page) {
            $this->get($page->url())
                ->assertOk()
                ->assertSee('<link rel="canonical"', false)
                ->assertSee('"@context":"https://schema.org"', false);
        }
    }

    public function test_post_seo_files_and_unknown_pages(): void
    {
        $post = WebsitePost::factory()->create();
        $draft = WebsitePost::factory()->create(['is_published' => false]);

        $this->get('/updates/'.$post->slug)->assertOk()->assertSee($post->title);
        $this->get('/updates/'.$draft->slug)->assertNotFound();
        $this->get('/no-such-page')->assertNotFound();
        $this->get('/sitemap.xml')->assertOk()->assertSee('/about', false);
        $this->get('/robots.txt')->assertOk()->assertSee('Sitemap:');
        $this->get('/llms.txt')->assertOk()->assertSee('## Pages');
        $this->get('/admissions')->assertSee('FAQPage', false);
    }

    public function test_contact_form_saves_a_message_and_ignores_bots(): void
    {
        $data = ['name' => 'Parent', 'phone' => '9876543210', 'message' => 'Admission for Class 1'];

        $this->post('/contact', $data)->assertSessionHas('contact_success');
        $this->post('/contact', $data + ['company' => 'spam'])->assertRedirect();

        $this->assertSame(1, WebsiteMessage::query()->count());
    }

    public function test_only_permitted_staff_reach_the_cms(): void
    {
        $this->get('/admin/website')->assertRedirect('/login');
        $this->actingAs(User::factory()->role('teacher')->create())->get('/admin/website')->assertForbidden();
        $this->actingAs(User::factory()->role('office')->create())->get('/admin')->assertRedirect('/dashboard');
    }

    public function test_every_cms_screen_renders(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());
        $about = WebsitePage::query()->where('slug', 'about')->firstOrFail();
        $home = WebsitePage::query()->where('slug', 'home')->firstOrFail();

        $paths = [
            '/admin/website', '/admin/website/settings', '/admin/website/pages/create',
            "/admin/website/pages/{$about->id}/edit", "/admin/website/pages/{$home->id}/edit",
            '/admin/website/sections/'.$home->sections()->firstOrFail()->id.'/edit',
            '/admin/website/posts', '/admin/website/posts/create', '/admin/website/gallery',
            '/admin/website/gallery/create', '/admin/website/messages',
        ];

        foreach ($paths as $path) {
            $this->get($path)->assertOk();
        }
    }

    public function test_admin_edits_appear_on_the_website(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());
        $contact = WebsitePage::query()->where('slug', 'contact')->firstOrFail();

        $this->put("/admin/website/pages/{$contact->id}", [
            'title' => 'Reach Us', 'slug' => 'contact', 'template' => 'contact',
            'body' => "<script>alert(1)</script>\n\nHello **parents**", 'is_published' => '1',
        ])->assertSessionHasNoErrors();

        $this->put('/admin/website/settings', ['phone' => '9000000000', 'footer_note' => 'Edited note'])
            ->assertSessionHasNoErrors();

        $this->get('/contact')
            ->assertSee('Reach Us')
            ->assertSee('<strong>parents</strong>', false)
            ->assertDontSee('<script>alert(1)', false)
            ->assertSee('9000000000')
            ->assertSee('Edited note');
    }

    public function test_erp_addresses_cannot_be_used_as_page_slugs(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());

        $this->post('/admin/website/pages', ['title' => 'Clash', 'slug' => 'students', 'template' => 'standard'])
            ->assertSessionHasErrors('slug');
    }

    public function test_images_are_stored_under_public_uploads(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());

        $this->post('/admin/website/gallery', ['album' => 'Test', 'image_path' => UploadedFile::fake()->image('a.jpg'), 'is_active' => '1'])
            ->assertSessionHasNoErrors();

        $path = WebsiteGalleryItem::query()->value('image_path');

        $this->assertStringStartsWith('uploads/website/gallery/', $path);
        $this->assertFileExists(public_path($path));
        File::delete(public_path($path));
    }

    public function test_sample_content_is_added_once_and_renders(): void
    {
        $this->seed(WebsiteDemoSeeder::class);
        $this->seed(WebsiteDemoSeeder::class);

        $this->assertSame(11, WebsitePost::query()->count());
        $this->get('/')->assertOk()->assertSee('uploads/website/demo/school.jpg', false);
        $this->get('/gallery')->assertOk()->assertSee('Celebrations');
        $this->get('/events')->assertOk()->assertSee('Annual sports day');
    }

    public function test_home_slider_renders_and_can_be_edited(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());
        $slider = WebsitePage::query()->where('slug', 'home')->firstOrFail()->sections()->where('type', 'slider')->firstOrFail();

        $this->get('/admin/website/sections/'.$slider->id.'/edit')->assertOk()->assertSee('Slide heading');

        $this->put('/admin/website/sections/'.$slider->id, [
            'sort_order' => 10,
            'is_active' => '1',
            'items' => [
                ['title' => 'First slide', 'text' => 'One', 'link_label' => 'Go', 'link_url' => 'contact'],
                ['title' => 'Second slide', 'text' => 'Two'],
            ],
        ])->assertSessionHasNoErrors();

        $html = $this->get('/')->assertOk()->assertSee('data-slider', false)->assertSee('Second slide')->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertSame(2, substr_count($html, 'data-slide-to='));
    }

    public function test_sidebar_highlight_follows_the_current_page(): void
    {
        $this->seed(SidebarItemsSeeder::class);
        $this->actingAs(User::factory()->role('management_1')->create());
        $active = '/sidebar-link sidebar-link-active"\s+title="([^"]+)"/';

        foreach (['/dashboard' => 'Dashboard', '/students' => 'Students', '/admin/website/posts' => 'Website CMS'] as $path => $label) {
            preg_match_all($active, $this->get($path)->assertOk()->getContent(), $matches);

            $this->assertSame([$label], $matches[1], $path);
        }
    }

    public function test_sections_can_be_added_reordered_hidden_and_shown(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());
        $page = WebsitePage::query()->where('slug', 'facilities')->firstOrFail();

        $this->post("/admin/website/pages/{$page->id}/sections", ['type' => 'text'])->assertRedirect();
        $section = $page->sections()->get()->last();

        $this->put("/admin/website/sections/{$section->id}", ['heading' => 'Brand new block', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->get('/facilities')->assertSee('Brand new block');

        $this->post("/admin/website/sections/{$section->id}/move", ['direction' => 'up']);
        $this->assertSame($section->id, $page->sections()->get()->first()->id);

        $this->post("/admin/website/sections/{$section->id}/toggle");
        $this->get('/facilities')->assertDontSee('Brand new block');
    }

    public function test_site_wide_texts_are_editable_from_the_cms(): void
    {
        $this->actingAs(User::factory()->role('management_1')->create());

        $this->put('/admin/website/settings', [
            'school_name' => 'Renamed School',
            'footer_links_title' => 'Useful pages',
            'parent_portal_label' => 'Guardian Login',
            'staff_portal_label' => '',
        ])->assertSessionHasNoErrors();

        $this->get('/')
            ->assertSee('Renamed School')
            ->assertSee('Useful pages')
            ->assertSee('Guardian Login')
            ->assertDontSee('Staff Portal');
    }
}
