<?php

namespace Tests\Feature;

use App\Models\BlogPost;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use RefreshDatabase;

    public static function pages(): array
    {
        return collect([
            'home', 'features', 'instagram', 'facebook', 'ai-studio', 'pricing', 'demo', 'integrations',
            'blog.index', 'help', 'contact', 'login', 'register', 'password.request',
            'legal.privacy', 'legal.terms', 'legal.refund', 'legal.data-deletion',
        ])->mapWithKeys(fn ($r) => [$r => [$r]])->all();
    }

    #[DataProvider('pages')]
    public function test_public_page_renders(string $route): void
    {
        $this->seed(PlanSeeder::class);

        $this->get(route($route))->assertOk()->assertSee('SocialXTRA');
    }

    public function test_pricing_lists_active_plans(): void
    {
        $this->seed(PlanSeeder::class);

        $this->get(route('pricing'))->assertOk()->assertSee('Starter')->assertSee('Growth')->assertSee('Agency')->assertSee('₹499');
    }

    public function test_meta_app_review_permissions_are_listed(): void
    {
        $this->get(route('instagram'))->assertOk()->assertSee('instagram_content_publish')->assertSee('Meta App Review');
        $this->get(route('facebook'))->assertOk()->assertSee('pages_manage_posts');
    }

    public function test_published_blog_post_renders_and_strips_html(): void
    {
        $post = BlogPost::factory()->create(['body' => "## Hello\n\n<script>alert(1)</script>Safe text"]);

        $this->get(route('blog.show', $post))
            ->assertOk()
            ->assertSee('<h2>Hello</h2>', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_draft_and_scheduled_posts_are_hidden(): void
    {
        $draft = BlogPost::factory()->create(['published_at' => null]);
        $scheduled = BlogPost::factory()->create(['published_at' => now()->addDay()]);

        $this->get(route('blog.show', $draft))->assertNotFound();
        $this->get(route('blog.show', $scheduled))->assertNotFound();
        $this->get(route('blog.index'))->assertDontSee($draft->title)->assertDontSee($scheduled->title);
    }

    public function test_locale_switch_renders_hindi(): void
    {
        $this->post(route('locale'), ['locale' => 'hi'])->assertRedirect();

        $this->get(route('login'))->assertSee('फिर से स्वागत है');
    }

    public function test_security_headers_are_sent(): void
    {
        $this->get(route('home'))
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }
}
