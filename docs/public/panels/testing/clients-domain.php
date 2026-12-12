<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Pages;

use App\Settings\SiteSettings;
use App\Sylament\Pages\Settings;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SettingsOnClientsDomainTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSavesTheSiteNameOnTheClientsHost(): void
    {
        $container = self::getContainer();
        $client = $container->get('test.client');
        $this->assertInstanceOf(KernelBrowser::class, $client);
        $client->setServerParameter('HTTP_HOST', 'clients.example.com');

        $this->createLiveComponent(Settings::class, [
            'panelId' => 'clients',
        ], client: $client)
            ->fillForm([
                'site_name' => 'Client portal',
            ])
            ->callAction('save')
            ->assertNotified('Settings saved');

        $container = self::getContainer();
        $settings = $container->get(SiteSettings::class);
        $this->assertInstanceOf(SiteSettings::class, $settings);

        $this->assertSame('Client portal', $settings->values()['site_name']);
    }
}

return SettingsOnClientsDomainTest::class;
