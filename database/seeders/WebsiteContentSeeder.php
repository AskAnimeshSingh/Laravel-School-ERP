<?php

namespace Database\Seeders;

use App\Models\WebsitePage;
use App\Models\WebsitePost;
use Illuminate\Database\Seeder;

/**
 * Starter content for the public website. Only missing pages are created, so
 * running it again never overwrites edits made in the CMS.
 */
class WebsiteContentSeeder extends Seeder
{
    public function run(): void
    {
        $order = 0;
        $ids = [];

        foreach ($this->pages() as $slug => $definition) {
            $order += 10;
            $sections = $definition['sections'] ?? [];
            $parent = $definition['parent'] ?? null;
            unset($definition['sections'], $definition['parent']);

            $page = WebsitePage::query()->firstOrCreate(['slug' => $slug], [
                'show_in_header' => true,
                'show_in_footer' => false,
                ...$definition,
                'parent_id' => $parent ? $ids[$parent] : null,
                'sort_order' => $order,
            ]);

            $ids[$slug] = $page->id;

            if ($page->wasRecentlyCreated) {
                foreach ($sections as $index => $section) {
                    $page->sections()->create($section + ['sort_order' => ($index + 1) * 10, 'is_active' => true]);
                }
            }
        }

        WebsitePost::query()->firstOrCreate(['slug' => 'welcome-to-our-website'], [
            'type' => 'news',
            'title' => 'Welcome to our new school website',
            'excerpt' => 'School news, notices and events will now be published here.',
            'body' => 'Parents and students can now read school news, notices and event updates on this website. For fees, attendance and results, use the Parent Portal.',
            'published_at' => now(),
            'is_published' => true,
        ]);
    }

    /**
     * @param  list<array{0: string, 1: string}>  $pairs
     * @return list<array{title: string, text: string, image: null}>
     */
    private function items(array $pairs): array
    {
        return array_map(fn (array $pair): array => ['title' => $pair[0], 'text' => $pair[1], 'image' => null], $pairs);
    }

    /**
     * @return array<string, mixed>
     */
    private function text(string $heading, string $body): array
    {
        return ['type' => 'text', 'heading' => $heading, 'body' => $body];
    }

    /**
     * @param  list<array{0: string, 1: string}>  $pairs
     * @return array<string, mixed>
     */
    private function cards(string $heading, array $pairs, string $type = 'cards'): array
    {
        return ['type' => $type, 'heading' => $heading, 'items' => $this->items($pairs)];
    }

    /**
     * @return list<array{title: string, text: string, image: null, link_label: string, link_url: string}>
     */
    public function slides(): array
    {
        $slides = [
            ['Learning with courage, character and care', 'Maharani Avantibai Poorv Madhyamik Vidyalaya — Nursery to Class 8 in Ramnagar, Chitrakoot, Uttar Pradesh.', 'About the School', 'about'],
            ['Strong foundations from Nursery', 'Language, numbers, curiosity and confidence, built step by step.', 'Explore academics', 'academics'],
            ['Life beyond the textbook', 'Sports, art, assemblies and celebrations that help every child grow.', 'Student life', 'student-life'],
            ['Admission enquiries welcome', 'Speak to the school office about Nursery to Class 8.', 'Admission process', 'admission-process'],
        ];

        return array_map(fn (array $slide): array => ['title' => $slide[0], 'text' => $slide[1], 'image' => null, 'link_label' => $slide[2], 'link_url' => $slide[3]], $slides);
    }

    /**
     * Parents must appear before their children.
     *
     * @return array<string, array<string, mixed>>
     */
    private function pages(): array
    {
        return [
            'home' => [
                'template' => 'home', 'title' => 'Home', 'show_in_header' => false, 'show_in_footer' => true,
                'hero_title' => 'Learning with courage, character and care',
                'hero_subtitle' => 'Maharani Avantibai Poorv Madhyamik Vidyalaya — Nursery to Class 8 in Ramnagar, Chitrakoot, Uttar Pradesh.',
                'meta_title' => 'Maharani Avantibai Poorv Madhyamik Vidyalaya, Ramnagar, Chitrakoot',
                'meta_description' => 'School from Nursery to Class 8 in Ramnagar, Chitrakoot, Uttar Pradesh. Admissions, academics, events, notices and parent portal.',
                'sections' => [
                    ['type' => 'slider', 'heading' => 'Home hero slider', 'items' => $this->slides()],
                    $this->cards('At a glance', [['Nursery – 8', 'Classes offered'], ['Ramnagar', 'Chitrakoot, Uttar Pradesh'], ['Values', 'Courage, discipline and respect'], ['Parents', 'Stay informed through the parent portal']], 'stats'),
                    ['type' => 'image_text', 'heading' => 'Welcome to our school', 'body' => "Our school takes its name from **Maharani Avantibai Lodhi**, whose courage is remembered across India.\n\nWe want every child to read with understanding, think clearly, speak with confidence and treat others with respect.", 'button_label' => 'Know more about us', 'button_url' => 'about'],
                    $this->cards('Our academic stages', [['Nursery and Primary', 'Play, language and number sense that build a strong start.'], ['Upper Primary', 'Classes 6 to 8, with deeper subject learning and responsibility.'], ['Teaching Methodology', 'Activity, discussion and regular feedback for every learner.']]),
                    ['type' => 'latest_news', 'heading' => 'News and notices', 'button_label' => 'All news and notices', 'button_url' => 'news'],
                    ['type' => 'upcoming_events', 'heading' => 'Events and celebrations', 'button_label' => 'All events', 'button_url' => 'events'],
                    ['type' => 'gallery_preview', 'heading' => 'Life at school', 'button_label' => 'Open gallery', 'button_url' => 'gallery'],
                    ['type' => 'cta', 'heading' => 'Admission enquiry', 'body' => 'Speak to the school office about admission to Nursery through Class 8.', 'button_label' => 'Contact the school', 'button_url' => 'contact'],
                ],
            ],
            'about' => [
                'title' => 'About the School', 'nav_label' => 'About', 'show_in_footer' => true,
                'hero_subtitle' => 'A Nursery to Class 8 school serving families of Ramnagar and nearby villages.',
                'meta_description' => 'About Maharani Avantibai Poorv Madhyamik Vidyalaya, a Nursery to Class 8 school in Ramnagar, Chitrakoot.',
                'sections' => [
                    $this->text('Who we are', 'Maharani Avantibai Poorv Madhyamik Vidyalaya teaches children from Nursery to Class 8. We work closely with families so that learning continues from the classroom to the home.'),
                    ['type' => 'image_text', 'heading' => 'The inspiration behind our name', 'body' => 'Maharani Avantibai Lodhi (1831–1858), queen of Ramgarh, led her people against British rule during the freedom struggle of 1857. Her courage and sense of duty inspire the values we try to teach.'],
                ],
            ],
            'our-history' => [
                'parent' => 'about', 'title' => 'Our History', 'hero_subtitle' => 'How our school has grown with the community.',
                'sections' => [$this->text('Our journey', 'Our school was set up to bring good schooling closer to the children of Ramnagar. The school office will add the founding year and important milestones here.')],
            ],
            'vision-mission-values' => [
                'parent' => 'about', 'title' => 'Vision, Mission and Values', 'nav_label' => 'Vision & Mission',
                'hero_subtitle' => 'What we hope for every child.',
                'sections' => [
                    $this->text('Our vision', 'Every child grows into a confident, capable and kind citizen.'),
                    $this->text('Our mission', 'To offer safe, caring and meaningful education from Nursery to Class 8, building strong foundations in language, mathematics, science and social understanding.'),
                    $this->cards('Our values', [['Courage', 'Ask questions, try again and stand up for what is right.'], ['Discipline', 'Punctuality, effort and responsibility.'], ['Respect', 'For teachers, classmates, parents and the environment.'], ['Equality', 'Every child deserves the same care and chance to learn.']]),
                ],
            ],
            'leadership' => [
                'parent' => 'about', 'title' => 'Leadership and Management',
                'hero_subtitle' => 'The people responsible for guiding the school.',
                'sections' => [$this->cards('School leadership', [['School Management', 'Guides the school’s direction, resources and policies.'], ['Principal', 'Leads teaching, learning and daily school life.'], ['Office Administration', 'Supports admissions, records and parent queries.']])],
            ],
            'principals-message' => [
                'parent' => 'about', 'title' => "Principal's Message",
                'hero_subtitle' => 'A word to parents and students.',
                'sections' => [['type' => 'image_text', 'heading' => "From the Principal's desk", 'body' => "Dear parents and students,\n\nWelcome. A school is a place where a child learns not only lessons but also how to live with others. Our teachers try to know each child, encourage effort and give help where it is needed.\n\nPlease stay in touch with us. When home and school work together, children do their best.\n\n**Principal**"]],
            ],
            'academics' => [
                'title' => 'Academics', 'show_in_footer' => true,
                'hero_subtitle' => 'A connected learning journey from Nursery to Class 8.',
                'meta_description' => 'Nursery, primary and upper primary education and teaching methods at our school in Ramnagar, Chitrakoot.',
                'sections' => [$this->text('How learning progresses', 'Children begin with play, stories and language in the early years, build reading, writing and arithmetic in primary classes, and study subjects in greater depth in Classes 6 to 8.')],
            ],
            'nursery-primary' => [
                'parent' => 'academics', 'title' => 'Nursery and Primary Education', 'nav_label' => 'Nursery & Primary',
                'hero_subtitle' => 'Nursery to Class 5: strong foundations.',
                'sections' => [$this->cards('What children learn', [['Language', 'Listening, speaking, reading and writing in Hindi and English.'], ['Mathematics', 'Number sense and everyday problem solving.'], ['Environment', 'Understanding self, family, nature and community.'], ['Creativity and play', 'Art, music, games and group activities.']])],
            ],
            'upper-primary' => [
                'parent' => 'academics', 'title' => 'Upper Primary Education', 'nav_label' => 'Upper Primary',
                'hero_subtitle' => 'Classes 6 to 8: depth and responsibility.',
                'sections' => [$this->cards('Subjects', [['Languages', 'Hindi, English and Sanskrit.'], ['Mathematics', 'Reasoning, algebra and geometry.'], ['Science', 'Observation and simple experiments.'], ['Social Science', 'History, geography and civics.']])],
            ],
            'teaching-methodology' => [
                'parent' => 'academics', 'title' => 'Teaching Methodology',
                'hero_subtitle' => 'How we teach.',
                'sections' => [$this->cards('Our approach', [['Learning by doing', 'Activities, models and examples from daily life.'], ['Regular assessment', 'Small checks that show where help is needed.'], ['Individual attention', 'Extra support for children who need more time.'], ['Parent partnership', 'Sharing progress and listening to families.']])],
            ],
            'admissions' => [
                'title' => 'Admissions', 'show_in_footer' => true,
                'hero_subtitle' => 'Admission enquiries for Nursery to Class 8.',
                'meta_description' => 'Admission enquiry for Nursery to Class 8 at Maharani Avantibai Poorv Madhyamik Vidyalaya, Ramnagar, Chitrakoot.',
                'sections' => [
                    $this->text('Joining our school', 'Parents are welcome to visit the school office, see the classrooms and ask questions before applying.'),
                    $this->cards('Frequently asked questions', [['Which classes can my child join?', 'The school teaches Nursery to Class 8.'], ['How do I enquire about admission?', 'Visit the school office or send a message from the Contact page.'], ['Which documents are usually needed?', 'Birth certificate, Aadhaar card, passport photographs and, for older classes, the transfer certificate and previous report card. The office will confirm the current list.'], ['How can I know the fee structure?', 'The school office will share the current fee structure for your child’s class.']], 'faq'),
                    ['type' => 'cta', 'heading' => 'Have a question about admission?', 'button_label' => 'Send an enquiry', 'button_url' => 'contact'],
                ],
            ],
            'admission-process' => [
                'parent' => 'admissions', 'title' => 'Admission Process',
                'hero_subtitle' => 'Four simple steps.',
                'sections' => [$this->cards('Steps', [['1. Enquire', 'Visit the office or send a message.'], ['2. Apply', 'Fill in the application form for your child’s class.'], ['3. Submit documents', 'The office checks the documents.'], ['4. Confirm', 'After approval, complete the fee formalities.']])],
            ],
            'facilities' => [
                'title' => 'Facilities and Infrastructure', 'nav_label' => 'Facilities', 'show_in_footer' => true,
                'hero_subtitle' => 'Spaces that support learning.',
                'sections' => [$this->cards('Our facilities', [['Classrooms', 'Airy rooms for daily teaching.'], ['Library corner', 'Books that build the reading habit.'], ['Playground', 'Space for games and morning assembly.'], ['Drinking water and toilets', 'Basic hygiene facilities for children.']])],
            ],
            'student-life' => [
                'title' => 'Student Life and Activities', 'nav_label' => 'Student Life',
                'hero_subtitle' => 'Learning beyond textbooks.',
                'sections' => [$this->cards('Activities', [['Morning assembly', 'Prayer, news and student presentations.'], ['Sports and yoga', 'Fitness, teamwork and focus.'], ['Art and culture', 'Drawing, song, dance and drama.'], ['Competitions', 'Quizzes, debates and handwriting.']])],
            ],
            'events' => [
                'parent' => 'student-life', 'template' => 'events', 'title' => 'Events and Celebrations',
                'hero_subtitle' => 'National festivals, school functions and special days.',
            ],
            'achievements' => [
                'parent' => 'student-life', 'template' => 'achievements', 'title' => 'Achievements',
                'hero_subtitle' => 'Celebrating the efforts of our students and teachers.',
            ],
            'news' => [
                'template' => 'news', 'title' => 'News and Notices', 'nav_label' => 'News', 'show_in_footer' => true,
                'hero_subtitle' => 'Announcements from the school.',
            ],
            'gallery' => [
                'template' => 'gallery', 'title' => 'Gallery', 'show_in_footer' => true,
                'hero_subtitle' => 'Photographs and videos from school life.',
            ],
            'contact' => [
                'template' => 'contact', 'title' => 'Contact Us', 'nav_label' => 'Contact', 'show_in_footer' => true,
                'hero_subtitle' => 'Visit, call or write to the school office.',
                'meta_description' => 'Address and contact form of Maharani Avantibai Poorv Madhyamik Vidyalaya, Ramnagar, Chitrakoot, Uttar Pradesh.',
            ],
            'privacy-policy' => [
                'title' => 'Privacy Policy', 'show_in_header' => false, 'show_in_footer' => true,
                'body' => "## Information we collect\n\nWhen you use the contact form we collect your name, mobile number, email address (if given) and your message.\n\n## How we use it\n\nWe use it only to reply to your enquiry and to carry out school administration. We do not sell it.\n\n## Children\n\nPhotographs of students are published for school purposes. A parent or guardian can ask the school office to remove a photograph of their child.\n\n## Cookies\n\nThis website uses only the cookies needed to keep forms and logins secure.\n\n## Your choices\n\nContact the school office to see, correct or delete information you have sent us.",
            ],
            'terms' => [
                'title' => 'Terms and Conditions', 'nav_label' => 'Terms', 'show_in_header' => false, 'show_in_footer' => true,
                'body' => "## Use of this website\n\nThe information on this website is for general guidance about the school. Please confirm dates, fees and admission rules with the school office.\n\n## Content\n\nText, photographs and the school emblem belong to the school and may not be reused without permission.\n\n## Portals\n\nParent, staff and management portals are for authorised users only. Keep your password private.\n\n## Links\n\nWe are not responsible for the content of other websites we link to.",
            ],
        ];
    }
}
