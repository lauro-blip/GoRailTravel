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

        foreach (['/admin', '/admin/enquiries', "/admin/enquiries/{$enquiry->id}", '/admin/settings', '/admin/media', '/admin/history', '/admin/trust', '/admin/ghl', '/admin/sheets', '/admin/users', '/admin/users/create', '/admin/menus', '/admin/menus?menu=footer_quick', '/admin/menus?tab=locations'] as $url) {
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

    public function test_enquiries_can_be_changed_and_deleted_in_bulk(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $a = $this->enquiry();
        $b = $this->enquiry(['email' => 'b@example.test']);
        $c = $this->enquiry(['email' => 'c@example.test']);

        $this->post('/admin/enquiries/bulk', ['ids' => [$a->id, $b->id], 'action' => 'status:won'])->assertRedirect();
        $this->assertSame(['won', 'won', 'new'], [$a->fresh()->status, $b->fresh()->status, $c->fresh()->status]);

        $this->post('/admin/enquiries/bulk', ['ids' => [$a->id, $b->id], 'action' => 'delete'])->assertRedirect();
        $this->assertModelMissing($a);
        $this->assertModelExists($c);

        $this->post('/admin/enquiries/bulk', ['ids' => [$c->id], 'action' => 'status:nonsense'])->assertStatus(422);
        $this->post('/admin/enquiries/bulk', ['action' => 'delete'])->assertSessionHasErrors('ids');
    }

    public function test_content_can_be_switched_and_deleted_in_bulk(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $ids = Package::orderBy('id')->take(3)->pluck('id')->all();

        $this->post('/admin/packages/bulk', ['ids' => $ids, 'action' => 'set:is_published:0'])->assertRedirect();
        $this->assertSame(0, Package::whereKey($ids)->where('is_published', true)->count());

        $this->post('/admin/packages/bulk', ['ids' => $ids, 'action' => 'delete'])->assertRedirect();
        $this->assertSame(0, Package::whereKey($ids)->count());

        $this->post('/admin/packages/bulk', ['ids' => [1], 'action' => 'set:not_a_field:1'])->assertStatus(422);
    }

    public function test_the_pagination_bar_is_the_admin_one(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->get('/admin/packages')->assertOk()->assertSee('aria-label="Pagination"', false)->assertSee('Showing');
    }

    public function test_admin_pages_are_not_cacheable_or_frameable(): void
    {
        $response = $this->get('/admin/login');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
    }

    public function test_the_admin_is_signed_out_after_a_quiet_spell(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->withSession(['admin_last_activity' => time() - 31 * 60])->get('/admin')->assertRedirect(route('admin.login'));
        $this->assertGuest('admin');
    }

    public function test_the_authenticator_code_algorithm_matches_the_rfc_test_vector(): void
    {
        $this->assertSame('287082', \App\Support\Totp::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', intdiv(59, 30)));
        $this->assertNull(\App\Support\Totp::verify('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', '000000', 59));
    }

    public function test_two_factor_is_set_up_asked_for_and_recoverable(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');

        $this->get('/admin/two-factor/setup')->assertOk();
        $secret = session('admin_2fa_setup');
        $this->post('/admin/two-factor/enable', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/admin/two-factor/enable', ['code' => \App\Support\Totp::code($secret, intdiv(time(), 30))])->assertRedirect('/admin/two-factor/codes');
        $codes = session('admin_2fa_codes');
        $this->assertCount(8, $codes);
        $this->assertTrue($admin->fresh()->hasTwoFactor());

        // Signing in now stops at the code step.
        auth('admin')->logout();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'a-long-test-password'])->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('admin');
        $this->post('/admin/two-factor', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest('admin');

        // A recovery code works once.
        $this->post('/admin/two-factor', ['code' => $codes[0]])->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticated('admin');
        auth('admin')->logout();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'a-long-test-password']);
        $this->post('/admin/two-factor', ['code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertGuest('admin');
    }

    public function test_the_history_records_who_changed_what(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');
        $package = Package::firstOrFail();

        $this->post("/admin/packages/{$package->id}/toggle/is_featured")->assertRedirect();
        $this->post('/admin/packages/bulk', ['ids' => [$package->id], 'action' => 'set:is_trending:1'])->assertRedirect();
        $enquiry = $this->enquiry();
        $this->put("/admin/enquiries/{$enquiry->id}", ['status' => 'won', 'internal_notes' => 'Booked'])->assertRedirect();
        $this->put('/admin/settings', ['brand_name' => 'Go Rail Travel', 'phone' => '+1 555 0100'])->assertRedirect();

        $log = \App\Models\ActivityLog::where('description', 'like', 'Switched Featured%')->firstOrFail();
        $this->assertSame($admin->id, $log->admin_user_id);
        $this->assertSame('Test', $log->actor_name);
        $this->assertSame(['from' => 'No', 'to' => 'Yes'], $log->changes['is_featured']);
        $this->assertDatabaseHas('activity_logs', ['category' => 'content', 'action' => 'updated']);
        $this->assertDatabaseHas('activity_logs', ['category' => 'enquiry', 'action' => 'updated']);
        $this->assertDatabaseHas('activity_logs', ['category' => 'settings', 'action' => 'updated']);

        $this->get('/admin/history')->assertOk()->assertSee('Switched Featured')->assertSee('Test');
        $this->get('/admin/history?category=enquiry')->assertOk()->assertSee('Updated enquiry')->assertDontSee('Switched Featured');
        $this->get('/admin')->assertOk()->assertSee('Recent activity');
    }

    public function test_visitor_actions_and_sign_ins_appear_in_the_history_and_secrets_never_do(): void
    {
        $this->admin();
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong']);
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'a-long-test-password']);
        $this->assertDatabaseHas('activity_logs', ['category' => 'security', 'action' => 'failed_sign_in', 'admin_user_id' => null]);
        $this->assertDatabaseHas('activity_logs', ['category' => 'security', 'action' => 'signed_in']);

        // Visitors who are not admins leave no failed-sign-in noise for addresses that are not accounts.
        $this->post('/admin/login', ['email' => 'nobody@example.test', 'password' => 'x']);
        $this->assertDatabaseMissing('activity_logs', ['description' => 'Wrong password for nobody@example.test']);

        $model = new AdminUser(['name' => 'A', 'email' => 'a@b.test', 'password' => 'a-long-test-password']);
        $model->syncOriginal();
        $model->password = 'something-else-entirely';
        $this->assertArrayNotHasKey('password', \App\Support\Activity::diff($model));
    }

    public function test_admin_users_can_be_added_edited_and_removed_but_never_the_last_or_yourself(): void
    {
        $me = $this->admin();
        $this->actingAs($me, 'admin');

        $this->post('/admin/users', ['name' => 'Sam', 'email' => 'sam@example.test', 'role' => 'editor', 'password' => 'short'])->assertSessionHasErrors('password');
        $this->post('/admin/users', ['name' => 'Sam', 'email' => 'sam@example.test', 'role' => 'editor', 'password' => 'a-long-secret-phrase'])->assertRedirect(route('admin.users.index'));
        $sam = AdminUser::where('email', 'sam@example.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-long-secret-phrase', $sam->password));

        // A blank password keeps the old one.
        $this->put("/admin/users/{$sam->id}", ['name' => 'Samantha', 'email' => 'sam@example.test', 'role' => 'editor', 'password' => ''])->assertRedirect();
        $this->assertSame('Samantha', $sam->fresh()->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('a-long-secret-phrase', $sam->fresh()->password));

        $this->delete("/admin/users/{$me->id}")->assertSessionHasErrors('delete');
        $this->assertModelExists($me);
        $this->delete("/admin/users/{$sam->id}")->assertRedirect(route('admin.users.index'));
        $this->assertModelMissing($sam);
        $this->assertDatabaseHas('activity_logs', ['category' => 'security', 'action' => 'created']);
        $this->assertDatabaseMissing('activity_logs', ['description' => 'Edited admin user Samantha (password changed)']);
    }

    public function test_tracking_ids_are_saved_validated_and_loaded_on_the_site(): void
    {
        $this->actingAs($this->admin(), 'admin');

        $this->put('/admin/trust', ['gtm_id' => 'nonsense'])->assertSessionHasErrors('gtm_id');
        $this->put('/admin/trust', ['gtm_id' => '', 'google_ads_id' => 'AW-123456789', 'meta_pixel_id' => '1234567890', 'clarity_id' => 'abc123xyz'])->assertSessionHasNoErrors();

        $html = $this->get('/')->getContent();
        $this->assertStringContainsString('gtag/js?id=AW-123456789', $html);
        $this->assertStringContainsString("fbq('init','1234567890')", $html);
        $this->assertStringContainsString('clarity.ms/tag/', $html);
        $this->assertStringNotContainsString('googletagmanager.com/gtm.js', $html);
    }

    public function test_enquiries_go_to_the_google_sheet_when_it_is_configured(): void
    {
        config(['services.sheets.url' => 'https://script.google.com/macros/s/test/exec', 'services.sheets.secret' => 'a-long-shared-secret']);
        \Illuminate\Support\Facades\Http::fake(['script.google.com/*' => \Illuminate\Support\Facades\Http::response(['ok' => true])]);
        $enquiry = $this->enquiry(['answers' => ['travellers' => '2']]);

        \App\Jobs\SyncEnquiryToSheet::dispatchSync($enquiry->id);

        $this->assertSame('synced', $enquiry->fresh()->sheet_status);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r['tab'] === 'Get a quote' && $r['secret'] === 'a-long-shared-secret' && $r['row']['Email'] === 'ada@example.test' && $r['row']['Approx. group size'] === '2');

        // Off when not configured.
        config(['services.sheets.url' => null]);
        $other = $this->enquiry(['email' => 'o@example.test']);
        \App\Jobs\SyncEnquiryToSheet::dispatchSync($other->id);
        $this->assertSame('disabled', $other->fresh()->sheet_status);
    }

    public function test_the_package_form_keeps_taxonomies_in_the_sidebar_with_a_visual_editor(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $package = \App\Models\Package::query()->first();
        $country = \App\Models\Country::query()->first();

        $html = $this->get("/admin/packages/{$package->id}/edit")->assertOk()->getContent();
        $this->assertStringContainsString('<aside', $html);
        $this->assertStringContainsString('x-data="wysiwyg"', $html);
        $this->assertStringContainsString('name="countries[]" value="'.$country->id.'"', $html);
        $this->assertStringNotContainsString('<select class="adm-input h-40"', $html);

        $this->put("/admin/packages/{$package->id}", ['title' => $package->title, 'slug' => $package->slug, 'currency' => 'USD', 'description' => '<p>Hi <strong>there</strong></p>', 'countries' => [$country->id]])->assertSessionHasNoErrors();
        $this->assertSame([$country->id], $package->fresh()->countries->modelKeys());
        $this->assertSame('<p>Hi <strong>there</strong></p>', $package->fresh()->description);
    }

    public function test_drafts_can_be_saved_published_and_previewed_without_saving(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $package = \App\Models\Package::query()->where('is_published', true)->firstOrFail();
        $path = $package->urlPaths()->first()->path;
        $base = ['title' => $package->title, 'slug' => $package->slug, 'currency' => 'USD'];

        // Save as draft hides it from the public site.
        $this->put("/admin/packages/{$package->id}", $base + ['intent' => 'draft'])->assertSessionHas('status');
        $this->assertFalse($package->fresh()->is_published);
        auth('admin')->logout();
        $this->get($path)->assertNotFound();
        $this->actingAs($this->admin(), 'admin');

        // Enter in a field (no intent) leaves a draft as a draft.
        $this->put("/admin/packages/{$package->id}", $base + ['intent' => 'keep']);
        $this->assertFalse($package->fresh()->is_published);

        // Preview shows unsaved edits, even for a draft, and keeps nothing.
        $response = $this->post("/admin/packages/preview/{$package->id}", array_merge($base, ['title' => 'Unsaved preview title', 'intent' => 'keep']));
        $response->assertOk();
        $this->assertStringContainsString('Unsaved preview title', $response->getContent());
        $this->assertStringContainsString('Nothing has been saved', $response->getContent());
        $this->assertSame($package->title, $package->fresh()->title);
        $this->assertFalse($package->fresh()->is_published);

        // A bad form says why instead of failing quietly.
        $this->post("/admin/packages/preview/{$package->id}", ['title' => '', 'slug' => '', 'currency' => ''])->assertStatus(422);

        $this->put("/admin/packages/{$package->id}", $base + ['intent' => 'publish']);
        $this->assertTrue($package->fresh()->is_published);
    }

    private function menuRow(array $over = []): array
    {
        return array_merge(['id' => null, 'depth' => 0, 'label' => 'Item', 'url' => '/x/', 'description' => '', 'image' => '', 'icon' => '', 'layout' => '', 'content' => '', 'panel_heading' => '', 'panel_accent' => '', 'panel_text' => '', 'panel_image' => '', 'new_tab' => false, 'is_visible' => true, 'badge_text' => '', 'badge_color' => 'orange', 'mobile_display' => 'list'], $over);
    }

    public function test_the_menu_builder_saves_structure_mega_menus_and_keeps_scripts_out(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $this->get('/admin/menus')->assertOk()->assertSee('Add menu items')->assertSee('Enable mega menu')->assertSee('Mega menu layout')->assertSee('Megamenu Enabled')->assertSee('Edit Mega-Menu Content');

        $existing = \App\Models\MenuItem::where('menu', 'primary')->whereNull('parent_id')->orderBy('sort_order')->first();
        $rows = [
            $this->menuRow(['id' => $existing->id, 'label' => $existing->label, 'url' => $existing->url]),
            $this->menuRow(['label' => 'Rail Deals', 'url' => '', 'layout' => 'custom', 'badge_text' => 'New', 'badge_color' => 'blue', 'mobile_display' => 'content', 'content' => '<h2>Hi</h2><script>alert(1)</script><p onclick="x()">Go <a href="javascript:alert(1)">now</a></p>']),
            $this->menuRow(['label' => 'Cards', 'layout' => 'cards', 'panel_heading' => 'Big idea', 'panel_text' => 'Words']),
            $this->menuRow(['label' => 'Child', 'depth' => 1, 'url' => 'https://example.test/', 'new_tab' => true]),
            $this->menuRow(['label' => 'Secret', 'depth' => 0, 'is_visible' => false]),
        ];
        $this->put('/admin/menus/primary', ['payload' => json_encode($rows)])->assertRedirect()->assertSessionHas('status');

        $items = \App\Models\MenuItem::where('menu', 'primary')->orderBy('sort_order')->get();
        $this->assertSame(5, $items->count());
        $this->assertSame($existing->id, $items[0]->id);
        $custom = $items[1];
        $this->assertSame('custom', $custom->layout);
        $this->assertStringNotContainsString('<script', $custom->content);
        $this->assertStringNotContainsString('onclick', $custom->content);
        $this->assertStringNotContainsString('javascript:', $custom->content);
        $this->assertSame($items[2]->id, $items[3]->parent_id);
        $this->assertTrue($items[3]->new_tab);
        $this->assertSame('Big idea', $items[2]->panel_heading);

        $page = $this->get('/')->getContent();
        $this->assertStringContainsString('Rail Deals', $page);
        $this->assertStringContainsString('<h2>Hi</h2>', $page);
        $this->assertStringContainsString('Big idea', $page);
        $this->assertStringNotContainsString('Secret', $page);
        $this->assertStringContainsString('>New</span>', $page);
        $this->assertSame('content', $custom->mobile_display);
        $this->assertSame('blue', $custom->badge_color);
        $this->assertSame('list', $items[2]->mobile_display);
        $this->assertStringContainsString('target="_blank"', $page);
        $this->assertDatabaseHas('activity_logs', ['category' => 'website']);

        // Too deep, a bad link, and a footer menu that cannot nest are all refused and nothing changes.
        $before = \App\Models\MenuItem::count();
        $this->put('/admin/menus/primary', ['payload' => json_encode([$this->menuRow(), $this->menuRow(['depth' => 2])])])->assertSessionHasErrors('payload');
        $this->put('/admin/menus/primary', ['payload' => json_encode([$this->menuRow(['url' => 'javascript:alert(1)'])])])->assertSessionHasErrors('payload');
        $this->put('/admin/menus/footer_quick', ['payload' => json_encode([$this->menuRow(), $this->menuRow(['depth' => 1])])])->assertSessionHasErrors('payload');
        $this->assertSame($before, \App\Models\MenuItem::count());
    }

    public function test_editors_can_edit_content_and_menus_but_not_customer_data_or_settings(): void
    {
        $editor = AdminUser::create(['name' => 'Ed', 'email' => 'ed@example.test', 'password' => 'a-long-secret-phrase', 'role' => 'editor']);
        $this->actingAs($editor, 'admin');

        foreach (['/admin', '/admin/menus', '/admin/packages', '/admin/pages', '/admin/media', '/admin/settings'] as $url) {
            $this->get($url)->assertOk();
        }
        foreach (['/admin/enquiries', '/admin/subscribers', '/admin/history', '/admin/users', '/admin/trust', '/admin/ghl', '/admin/sheets'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put('/admin/settings', ['phone' => '1'])->assertForbidden();
        $this->get('/admin')->assertDontSee('Enquiries');
        $this->put('/admin/menus/footer_quick', ['payload' => json_encode([$this->menuRow()])])->assertRedirect();

        // The last admin can never be demoted or deleted.
        $admin = $this->admin();
        $this->actingAs($admin, 'admin');
        $this->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'editor', 'password' => ''])->assertSessionHasErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_the_mega_menu_page_builder_saves_widgets_and_renders_them_safely(): void
    {
        $this->actingAs($this->admin(), 'admin');
        $package = \App\Models\Package::query()->where('is_published', true)->firstOrFail();
        $builder = ['rows' => [
            ['cols' => [
                ['span' => 4, 'widgets' => [
                    ['type' => 'heading', 'text' => 'Plan <b>your</b> trip', 'size' => 'lg', 'color' => 'orange', 'url' => 'javascript:alert(1)'],
                    ['type' => 'text', 'html' => '<p onclick="x()">Hello <script>alert(1)</script><a href="javascript:alert(2)">bad</a> <a href="/about-us/">good</a></p>'],
                    ['type' => 'button', 'label' => 'Book now', 'url' => '/contact-us/', 'style' => 'solid'],
                    ['type' => 'evil', 'html' => '<script>alert(3)</script>'],
                ]],
                ['span' => 8, 'widgets' => [
                    ['type' => 'links', 'title' => 'Popular', 'source' => 'manual', 'items' => [['label' => 'Scotland trains', 'url' => '/regions/', 'description' => 'Lochs']]],
                    ['type' => 'tours', 'title' => 'Featured', 'ids' => [$package->id, 999999]],
                    ['type' => 'promo', 'heading' => 'Big promo', 'image' => 'javascript:alert(4)', 'label' => 'Go', 'url' => '/x/'],
                ]],
            ]],
        ]];
        $rows = [$this->menuRow(['label' => 'Builder menu', 'url' => '', 'layout' => 'builder', 'builder' => $builder, 'mobile_display' => 'content'])];
        $this->put('/admin/menus/primary', ['payload' => json_encode($rows)])->assertRedirect()->assertSessionHas('status');

        $item = \App\Models\MenuItem::where('menu', 'primary')->firstOrFail();
        $saved = $item->builder;
        $this->assertCount(3, $saved['rows'][0]['cols'][0]['widgets']);
        $this->assertSame('', $saved['rows'][0]['cols'][0]['widgets'][0]['url']);
        $this->assertSame('Plan your trip', $saved['rows'][0]['cols'][0]['widgets'][0]['text']);
        $this->assertSame([$package->id, 999999], $saved['rows'][0]['cols'][1]['widgets'][1]['ids']);
        $this->assertSame('', $saved['rows'][0]['cols'][1]['widgets'][2]['image']);

        $page = $this->get('/')->getContent();
        $this->assertStringContainsString('Plan your trip', $page);
        $this->assertStringContainsString('Scotland trains', $page);
        $this->assertStringContainsString($package->title, $page);
        $this->assertStringContainsString('Big promo', $page);
        $this->assertStringContainsString('href="/about-us/"', $page);
        $this->assertStringNotContainsString('javascript:', $page);
        $this->assertStringNotContainsString('alert(1)', $page);
        $this->assertStringNotContainsString('onclick="x()"', $page);
    }

    public function test_public_pages_are_cached_and_admin_changes_show_straight_away(): void
    {
        config(['site.cache_in_tests' => true]);
        \Illuminate\Support\Facades\Cache::flush();
        $this->actingAs($this->admin(), 'admin');

        $first = \App\Models\Package::published()->orderByDesc('is_trending')->orderBy('sort_order')->orderBy('id')->firstOrFail();
        $this->assertStringContainsString(e($first->title), $this->get('/')->getContent());

        // A direct database change is not seen while the copy is fresh...
        $first->update(['title' => 'Renamed Behind The Back']);
        $this->assertStringNotContainsString('Renamed Behind The Back', $this->get('/')->getContent());

        // ...but any admin save drops the saved copies.
        $v = \App\Support\SiteCache::version();
        $this->put('/admin/settings', ['brand_name' => 'Go Rail Travel', 'phone' => '+1 555 0100'])->assertRedirect();
        $this->assertGreaterThan($v, \App\Support\SiteCache::version());
        $page = $this->get('/')->getContent();
        $this->assertStringContainsString('Renamed Behind The Back', $page);
        app()->forgetInstance(\App\View\Composers\SiteComposer::class); // the test process keeps singletons between requests; a real request starts fresh
        $this->assertStringContainsString('+1 555 0100', $this->get('/about-us/')->getContent());
    }
}
