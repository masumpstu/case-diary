<?php

namespace Tests\Feature;

use App\Models\Chamber;
use App\Models\Client;
use App\Models\Document;
use App\Models\Draft;
use App\Models\DraftTemplate;
use App\Models\Hearing;
use App\Models\LegalCase;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\User;
use App\Support\Tenant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** Opens every page of the app with the demo data and checks none of them error. */
class SmokeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function urls(string $prefix, array $params, array $skip = []): array
    {
        $out = [];
        foreach (Route::getRoutes() as $route) {
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }
            $uri = $route->uri();
            $isAdmin = str_starts_with($uri, 'admin');
            $isPortal = str_starts_with($uri, 'portal');
            $match = match ($prefix) {
                'admin' => $isAdmin,
                'portal' => $isPortal,
                default => ! $isAdmin && ! $isPortal && ! str_starts_with($uri, 'install') && ! str_starts_with($uri, 'up') && ! str_starts_with($uri, 'storage') && ! str_starts_with($uri, '_'),
            };
            if (! $match || collect($skip)->contains(fn ($s) => str_contains($uri, $s))) {
                continue;
            }
            $missing = false;
            $url = preg_replace_callback('/\{(\w+)\??\}/', function ($m) use ($params, &$missing) {
                if (! array_key_exists($m[1], $params)) {
                    $missing = true;

                    return '';
                }

                return $params[$m[1]];
            }, $uri);
            if (! $missing) {
                $out[$route->getName() ?? $uri] = '/'.ltrim($url, '/');
            }
        }

        return $out;
    }

    public function test_every_chamber_page_opens_for_the_owner(): void
    {
        $owner = User::where('email', 'demo@casediary.test')->first();
        $chamber = $owner->chamber;
        [$case, $client, $hearing, $payment, $draft, $template] = Tenant::run($chamber, fn () => [
            LegalCase::first(), Client::first(), Hearing::first(), Payment::first(), Draft::first(), DraftTemplate::create(['chamber_id' => Tenant::id(), 'name' => 'My template', 'category' => 'petition', 'body' => '<p>{case_no}</p>']),
        ]);

        // one real document so document pages have something to show
        $this->actingAs($owner)->post(route('documents.store'), ['files' => [UploadedFile::fake()->create('order.pdf', 20, 'application/pdf')], 'title' => 'Order', 'legal_case_id' => $case->id])->assertRedirect();
        $document = Tenant::run($chamber, fn () => Document::first());

        $urls = $this->urls('app', [
            'case' => $case->id, 'client' => $client->id, 'hearing' => $hearing->id, 'payment' => $payment->id,
            'draft' => $draft->id, 'template' => $template->id, 'document' => $document->id, 'locale' => 'en', 'mode' => 'en',
            'type' => 'clients', 'version' => $document->versions()->first()->id,
        ], ['cron', 'webhook', 'files/document', 'logout', 'backup', 'manifest', 'export']);

        $this->assertGreaterThan(40, count($urls));
        foreach ($urls as $name => $url) {
            $res = $this->actingAs($owner)->get($url);
            $this->assertContains($res->getStatusCode(), [200, 302], "$name ($url) returned {$res->getStatusCode()}: ".$this->why($res));
        }
    }

    public function test_every_admin_page_opens_for_the_super_admin(): void
    {
        $admin = User::where('email', 'admin@casediary.test')->first();
        $urls = $this->urls('admin', ['chamber' => Chamber::first()->id, 'plan' => Plan::first()->id], ['backup']);
        $this->assertGreaterThan(15, count($urls));
        foreach ($urls as $name => $url) {
            $res = $this->actingAs($admin)->get($url);
            $this->assertSame(200, $res->getStatusCode(), "$name ($url): ".$this->why($res));
        }
    }

    public function test_reports_render_in_every_format(): void
    {
        $owner = User::where('email', 'demo@casediary.test')->first();
        foreach (['reports.cause-list', 'reports.by-court', 'reports.by-status', 'reports.clients', 'reports.income'] as $type) {
            foreach (['html', 'print', 'pdf', 'xlsx'] as $format) {
                $res = $this->actingAs($owner)->get(route($type, ['format' => $format]));
                $this->assertSame(200, $res->getStatusCode(), "$type/$format: ".$this->why($res));
            }
        }
    }

    protected function why($res): string
    {
        $e = $res->baseResponse->exception ?? null;

        return $e ? get_class($e).': '.$e->getMessage().' @ '.$e->getFile().':'.$e->getLine() : '';
    }
}
