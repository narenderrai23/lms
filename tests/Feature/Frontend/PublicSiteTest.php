<?php

namespace Tests\Feature\Frontend;

use App\Mail\ContactEnquiryMail;
use App\Support\Frontend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Modules\Center\Models\Center;
use Modules\Center\Models\State;
use Modules\Course\Models\Batch;
use Modules\Course\Models\Course;
use Modules\Student\Models\Student;
use Modules\Trainer\Models\Trainer;
use Tests\TestCase;

/**
 * The public website (routes/web.php "Frontend Routes"): a single page whose
 * sections are reached through #anchors, the legal pages, and the redirects
 * that keep the former multi-page URLs working.
 */
class PublicSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_lists_active_courses_only(): void
    {
        Course::factory()->create(['title' => 'Advanced Laser Therapy', 'slug' => 'advanced-laser-therapy']);
        Course::factory()->create(['title' => 'Hidden Draft Course', 'slug' => 'hidden-draft-course', 'status' => 0]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText(Frontend::brand())
            ->assertSeeText('Advanced Laser Therapy')
            ->assertDontSeeText('Hidden Draft Course')
            // Course details open in a modal on the same page.
            ->assertSee('id="course-advanced-laser-therapy"', false)
            ->assertDontSee('id="course-hidden-draft-course"', false)
            ->assertSee(route('student.login'), false);
    }

    public function test_homepage_renders_its_empty_states_without_content(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText('Courses are on their way')
            ->assertSeeText('Center details are coming soon')
            ->assertDontSee('id="feCenterMap"', false)
            ->assertSeeText('Send us a message');
    }

    public function test_navigation_links_point_at_the_page_sections(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="#courses"', false)
            ->assertSee('href="#about"', false)
            ->assertSee('href="#centers"', false)
            ->assertSee('href="#contact"', false)
            ->assertSee('id="courses"', false)
            ->assertSee('id="about"', false)
            ->assertSee('id="centers"', false)
            ->assertSee('id="contact"', false);

        // The legal pages are separate, so their menu links go back to the home page.
        $this->get('/privacy')
            ->assertOk()
            ->assertSee('href="'.Frontend::anchor('courses').'"', false);
    }

    public function test_home_alias_redirects_to_the_homepage(): void
    {
        $this->get('/home')->assertRedirect('/');
    }

    public function test_former_page_urls_redirect_to_their_section(): void
    {
        $this->get('/about')->assertRedirect('/#about');
        $this->get('/courses')->assertRedirect('/#courses');
        $this->get('/centers')->assertRedirect('/#centers');
        $this->get('/contact')->assertRedirect('/#contact');

        // The course pre-selection survives the redirect.
        $this->get('/contact?course=hair-spa-essentials')
            ->assertRedirect(Frontend::anchor('contact', ['course' => 'hair-spa-essentials']));
    }

    public function test_former_course_urls_redirect_to_the_course_modal(): void
    {
        Course::factory()->create(['slug' => 'skin-care-fundamentals']);
        Course::factory()->create(['slug' => 'archived-course', 'status' => 0]);

        $this->get('/courses/skin-care-fundamentals')->assertRedirect('/#course-skin-care-fundamentals');
        $this->get('/courses/archived-course')->assertNotFound();
        $this->get('/courses/does-not-exist')->assertNotFound();
    }

    public function test_homepage_shows_course_curriculum_and_centers_but_not_fees(): void
    {
        $course = Course::factory()->create([
            'title' => 'Slimming Specialist Programme',
            'slug' => 'slimming-specialist-programme',
            'summary' => 'Become a certified slimming consultant.',
            'description' => '<p>Learn <strong>body composition</strong>.</p><script>alert(1)</script>',
            'fee_min' => 12000,
            'fee_max' => 15000,
            'duration_weeks' => 8,
            'language_default' => 'en',
            'languages_supported' => ['hi'],
        ]);

        $module = $course->modules()->create(['title' => 'Body composition basics', 'position' => 1, 'kind' => 'theory']);
        $module->contents()->create([
            'title' => 'Introduction to body composition',
            'type' => 'video',
            'source' => 'vimeo',
            'external_id' => '123456',
            'position' => 1,
        ]);

        $center = Center::factory()->create(['name' => 'Hauz Khas Center', 'city' => 'New Delhi']);
        Batch::factory()->create([
            'course_id' => $course->id,
            'center_id' => $center->id,
            'trainer_id' => Trainer::factory()->create()->id,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Slimming Specialist Programme')
            ->assertSeeText('Become a certified slimming consultant.')
            ->assertSeeText('Body composition basics')
            // The curriculum preview names the first module and counts its
            // lessons; lesson titles are never rendered (course-curriculum.blade.php).
            ->assertSeeText('1 lesson')
            ->assertDontSeeText('Introduction to body composition')
            ->assertSeeText('Available at these centers')
            ->assertSeeText('Hauz Khas Center')
            // Fees are never shown on the public site.
            ->assertDontSeeText('₹12,000')
            ->assertSeeText('English, Hindi')
            ->assertSee('<strong>body composition</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            // The modal's enquiry button pre-selects the course in the contact form.
            ->assertSee('data-fe-enquire="'.$course->id.'"', false);
    }

    public function test_course_without_batches_lists_no_centers(): void
    {
        Course::factory()->create(['slug' => 'online-only-course']);
        Center::factory()->create(['name' => 'Kolkata Salt Lake', 'city' => 'Kolkata']);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Kolkata Salt Lake')
            ->assertDontSeeText('Available at these centers');
    }

    public function test_homepage_lists_active_centers_only(): void
    {
        Center::factory()->create(['name' => 'Kolkata Salt Lake', 'city' => 'Kolkata']);
        Center::factory()->create(['name' => 'Closed Center', 'status' => 0]);

        $this->get('/')
            ->assertOk()
            ->assertSeeText('Kolkata Salt Lake')
            ->assertDontSeeText('Closed Center');
    }

    public function test_centre_locator_maps_states_with_centers(): void
    {
        $india = DB::table('countries')->insertGetId([
            'name' => 'India', 'iso2' => 'IN', 'created_at' => now(), 'updated_at' => now(),
        ]);
        $karnataka = State::query()->create(['country_id' => $india, 'name' => 'Karnataka', 'state_code' => 'KA']);
        $telangana = State::query()->create(['country_id' => $india, 'name' => 'Telangana', 'state_code' => 'TS']);

        Center::factory()->create(['name' => 'Indira Nagar', 'city' => 'Bangalore', 'state_id' => $karnataka->id]);
        Center::factory()->create(['name' => 'Banjara Hills', 'city' => 'Hyderabad', 'state_id' => $telangana->id]);
        Center::factory()->create(['name' => 'Roaming Center', 'city' => 'Nowhere', 'state_id' => null]);

        $this->get('/')
            ->assertOk()
            ->assertSee('id="feCenterMap"', false)
            // Every state group carries the key its pill / map region filters by.
            ->assertSee('data-region="IN-KA" data-name="Karnataka"', false)
            ->assertSee('data-fe-region="IN-KA"', false)
            // Telangana shares Andhra Pradesh's region on the (pre-2014) map.
            ->assertSee('data-region="IN-AP" data-name="Telangana"', false)
            // A state that is not on the India map still gets a filter key.
            ->assertSee('data-region="x-other-locations"', false)
            // The map data: region totals with cities, and a marker per state.
            ->assertSee('"IN-KA":{"name":"Karnataka","count":1,"cities":["Bangalore"]}', false)
            ->assertSee('"IN-AP":{"name":"Telangana","count":1,"cities":["Hyderabad"]}', false)
            ->assertSee('"latLng":[15,75.8]', false)
            ->assertSee('"latLng":[17.9,79.3]', false);
    }

    public function test_legal_pages_render(): void
    {
        $this->get('/privacy')->assertOk()->assertSeeText('Privacy Policy');
        $this->get('/terms')->assertOk()->assertSeeText('Terms and Conditions');
    }

    public function test_contact_form_preselects_the_course_from_the_query_string(): void
    {
        $course = Course::factory()->create(['title' => 'Hair Spa Essentials', 'slug' => 'hair-spa-essentials']);

        $this->get('/?course=hair-spa-essentials')
            ->assertOk()
            ->assertSee('<option value="'.$course->id.'" selected>', false);
    }

    public function test_contact_form_emails_the_enquiry(): void
    {
        Mail::fake();

        $course = Course::factory()->create(['title' => 'Laser Hair Removal Certification']);

        $this->post('/contact', [
            'name' => 'Asha Rao',
            'email' => 'asha@example.com',
            'phone' => '9876543210',
            'course_id' => $course->id,
            'message' => 'I would like to know the next batch dates.',
        ])
            ->assertRedirect('/#contact')
            ->assertSessionHas('contact_sent', true);

        Mail::assertSent(ContactEnquiryMail::class, function (ContactEnquiryMail $mail) use ($course) {
            return $mail->hasTo(setting('email'))
                && $mail->hasReplyTo('asha@example.com')
                && $mail->data['name'] === 'Asha Rao'
                && $mail->courseTitle === $course->title;
        });
    }

    public function test_enquiry_mail_renders_the_message(): void
    {
        $mail = new ContactEnquiryMail(
            ['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => null, 'message' => 'Next batch dates please.'],
            'Laser Basics',
            '127.0.0.1',
        );

        $html = $mail->render();

        $this->assertStringContainsString('Asha Rao', $html);
        $this->assertStringContainsString('Laser Basics', $html);
        $this->assertStringContainsString('Next batch dates please.', $html);
    }

    public function test_contact_form_validates_required_fields(): void
    {
        Mail::fake();

        // Errors land back on the contact section, not the top of the page.
        $this->from('/')
            ->post('/contact', [])
            ->assertRedirect('/#contact')
            ->assertSessionHasErrors(['name', 'email', 'message']);

        Mail::assertNothingSent();
    }

    public function test_contact_honeypot_silently_drops_bots(): void
    {
        Mail::fake();

        $this->post('/contact', [
            'name' => 'Bot',
            'email' => 'bot@example.com',
            'message' => 'Buy cheap things online now',
            'website' => 'http://spam.example',
        ])
            ->assertRedirect('/#contact')
            ->assertSessionHas('contact_sent', true);

        Mail::assertNothingSent();
    }

    public function test_signed_in_student_sees_the_dashboard_link(): void
    {
        $student = Student::factory()->create();

        $this->actingAs($student, 'student')
            ->get('/')
            ->assertOk()
            ->assertSee(route('student.dashboard'), false)
            ->assertSeeText('My Dashboard');
    }
}
