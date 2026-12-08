<?php

namespace Tests\Feature;

use Tests\TestCase;

class PwaInstallabilityTest extends TestCase
{
    public function test_login_page_declares_the_installable_app_and_service_worker(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('rel="manifest"', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('navigator.serviceWorker.register', false)
            ->assertSee('id="install-app"', false)
            ->assertSee('beforeinstallprompt', false);
    }

    public function test_login_allows_the_password_to_be_shown(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('id="toggle-password"', false)
            ->assertSee('passwordInput.type = isVisible ? \'password\' : \'text\'', false);
    }

    public function test_pwa_manifest_declares_required_icons(): void
    {
        $manifest = json_decode(
            file_get_contents(public_path('manifest.webmanifest')),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame('standalone', $manifest['display']);
        $this->assertSame('/', $manifest['start_url']);
        $this->assertSame(['192x192', '512x512'], array_column($manifest['icons'], 'sizes'));

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }
    }
}
