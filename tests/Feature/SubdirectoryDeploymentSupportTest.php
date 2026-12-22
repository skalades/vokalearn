<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Mechanisms\FrontendAssets\FrontendAssets;
use Tests\TestCase;

class SubdirectoryDeploymentSupportTest extends TestCase
{
    use RefreshDatabase;

    public function test_layouts_and_livewire_urls_respect_subdirectory_app_url(): void
    {
        config([
            'app.url' => 'https://gp.smkn2garut.sch.id/lms',
            'app.debug' => false,
            'livewire.asset_url' => null,
        ]);

        URL::forceRootUrl('https://gp.smkn2garut.sch.id/lms');
        URL::forceScheme('https');

        $provider = new AppServiceProvider($this->app);
        $booting = new \ReflectionMethod($provider, 'configureLivewireSubdirectoryBooting');
        $booting->invoke($provider);
        $routes = new \ReflectionMethod($provider, 'configureLivewireSubdirectoryRoutes');
        $routes->invoke($provider);
        $this->app['router']->getRoutes()->refreshNameLookups();

        $nginxSubfolderServerVars = [
            'SCRIPT_NAME' => '/lms/index.php',
            'SCRIPT_FILENAME' => '/www/wwwroot/vokalearn-app/public/index.php',
            'PHP_SELF' => '/lms/index.php',
        ];

        $response = $this->withServerVariables($nginxSubfolderServerVars)->get('https://gp.smkn2garut.sch.id/lms/login');
        $response->assertOk();
        $response->assertSee('href="https://gp.smkn2garut.sch.id/lms/manifest.webmanifest"', false);
        $response->assertSee('href="https://gp.smkn2garut.sch.id/lms/icons/icon.svg"', false);
        $response->assertSee('href="https://gp.smkn2garut.sch.id/lms/icons/icon-192.png"', false);
        $response->assertSee('name="sw-url" content="https://gp.smkn2garut.sch.id/lms/sw.js"', false);

        $livewireTag = FrontendAssets::scripts();
        $this->assertStringContainsString('https://gp.smkn2garut.sch.id/lms/livewire/livewire.min.js?id=', $livewireTag);
        $this->assertStringContainsString('data-update-uri="/lms/livewire/update"', $livewireTag);

        $jsResponse = $this->withServerVariables($nginxSubfolderServerVars)->get('https://gp.smkn2garut.sch.id/lms/livewire/livewire.min.js');
        $jsResponse->assertOk();

        $manifest = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true);
        $this->assertSame('./login', $manifest['start_url'] ?? null);
        $this->assertSame('./', $manifest['scope'] ?? null);
        $this->assertSame('icons/icon.svg', $manifest['icons'][0]['src'] ?? null);
    }
}
