<?php

namespace Tests\Feature;

use App\Support\Frontend;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Guest-accessible pages. The public website itself is covered in more depth
 * by Tests\Feature\Frontend\PublicSiteTest.
 */
class FrontendPublicViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_public_view(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSeeText(Frontend::brand());
    }

    public function test_login_redirects_to_the_student_login(): void
    {
        // There is no generic login page — /login sends visitors to the student portal.
        $this->get('/login')->assertRedirect(route('student.login'));
    }

    public function test_admin_login_page_public_view(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSeeText('Welcome Back');
    }

    public function test_registration_page_is_not_available(): void
    {
        // Self-registration is not offered: student, trainer and center accounts
        // are created from the admin panel, so there is no public /register.
        $this->get('/register')->assertNotFound();
    }

    public function test_admin_forgot_password_page_public_view(): void
    {
        $this->get('/admin/forgot-password')->assertOk();
    }

    public function test_privacy_policy_page_public_view(): void
    {
        $this->get('/privacy')
            ->assertOk()
            ->assertSeeText('Privacy Policy');
    }

    public function test_terms_page_public_view(): void
    {
        $this->get('/terms')
            ->assertOk()
            ->assertSeeText('Terms and Conditions');
    }
}
