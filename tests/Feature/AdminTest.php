<?php

namespace Tests\Feature;

use App\Models\AdminUser;
use App\Models\Enquiry;
use App\Models\Package;
use App\Models\Redirect;
use App\Support\AdminResources;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function admin(): AdminUser
    {
        return AdminUser::firstOrCreate(['email' => 'admin@example.test'], ['name' => 'Test', 'password' => 'a-long-test-password']);
    }

    private function enquiry(array $extra = []): Enquiry
    {
        return Enquiry::create($extra + [
            'form' => 'quote', 'first_name' => 'Ada', 'last_name' => 'Traveller', 'email' => 'ada@example.test',
            'consent' => true, 'consent_text' => 'text', 'consent_version' => 'v1', 'consented_at' => now(),
        ]);
    }

    public function test_guests_cannot_reach_the_admin(): void
    {
        $enquiry = $this->enquiry();

        foreach (['/admin', '/admin/enquiries', "/admin/enquiries/{$enquiry->id}", '/admin/enquiries/export', '/admin/packages', '/admin/settings', '/admin/media'] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }
        $this->delete("/admin/enquiries/{$enquiry->id}")->assertRedirect(route('admin.login'));
        $this->assertModelExists($enquiry);
    }

    public function test_sign_in_works_and_repeated_failures_are_blocked(): void
    {
        $this->admin();

        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'a-long-test-password'])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');
        auth('admin')->logout();

        foreach (range(1, 5) as $i) {
            $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong']);
        }
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'a-long-test-password'])->assertSessionHasErrors('email');
        $this->assertGuest('admin');
    }

    public function test_every_admin_screen_loads(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $enquiry = $this->enquiry(['answers' => ['flexible_dates' => '1']]);

        foreach (['/admin', '/admin/enquiries', "/admin/enquiries/{$enquiry->id}", '/admin/settings', '/admin/media'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (AdminResources::all() as $key => $config) {
            $this->get("/admin/{$key}")->assertOk();
            $this->get("/admin/{$key}/create")->assertOk();
            if ($record = $config['model']::first()) {
                $this->get("/admin/{$key}/{$record->id}/edit")->assertOk();
            }
        }
        $row = Package::first()->urlPaths()->first();
        $this->get("/admin/page-content/{$row->id}")->assertOk();
    }

    public function test_enquiries_can_be_updated_and_exported_safely(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $enquiry = $this->enquiry(['first_name' => '=HYPERLINK("x")']);

        $this->put("/admin/enquiries/{$enquiry->id}", ['status' => 'quoted', 'internal_notes' => 'Sent'])->assertRedirect();
        $this->assertSame('quoted', $enquiry->fresh()->status);

        $csv = $this->get('/admin/enquiries/export')->assertOk()->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
    }

    public function test_a_package_can_be_edited_moved_and_duplicated(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $package = Package::where('slug', 'highland-majesty')->firstOrFail();

        $data = ['title' => 'Highland Majesty', 'slug' => $package->slug, 'currency' => 'USD', 'price' => '1500', 'is_published' => '1',
            'url_path' => '/package/highland-majesty-new/', 'route' => "Edinburgh\nInverness",
            'days' => [['day_number' => 1, 'title' => 'Arrive', 'body' => '<p>Hello</p>']]];
        $this->put("/admin/packages/{$package->id}", $data)->assertSessionHasNoErrors();

        $package->refresh();
        $this->assertSame('1500.00', $package->price);
        $this->assertSame(['Edinburgh', 'Inverness'], $package->route);
        $this->assertSame(1, $package->itineraryDays()->count());
        $this->assertSame('/package/highland-majesty-new/', Redirect::firstWhere('from_path', '/package/highland-majesty/')->to_path);
        $this->get('/package/highland-majesty-new/')->assertOk();

        $this->post("/admin/packages/{$package->id}/duplicate")->assertRedirect();
        $copy = Package::latest('id')->first();
        $this->assertFalse($copy->is_published);
        $this->assertSame(1, $copy->itineraryDays()->count());
    }

    public function test_uploads_are_converted_to_webp_and_other_files_are_refused(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin(), 'admin');

        $this->post('/admin/media', ['files' => [UploadedFile::fake()->image('train.jpg', 2000, 1200)]])->assertSessionHasNoErrors();
        $media = \App\Models\Media::latest('id')->first();
        $this->assertStringEndsWith('.webp', $media->path);
        $this->assertSame(1600, $media->width);
        Storage::disk('public')->assertExists($media->path);

        $this->post('/admin/media', ['files' => [UploadedFile::fake()->create('shell.php', 5, 'text/x-php')]])->assertSessionHasErrors();
    }

    public function test_page_blocks_can_be_edited(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $row = \App\Models\UrlPath::firstWhere('path', '/regions/the-alps/switzerland/');

        $this->put("/admin/page-content/{$row->id}", ['blocks' => [['title' => 'A new banner heading', 'html' => '<p>Text</p>']]])->assertRedirect();

        $this->get('/regions/the-alps/switzerland/')->assertSee('A new banner heading');
    }
}
