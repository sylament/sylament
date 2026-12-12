<?php

declare(strict_types=1);

namespace App\Tests\Sylament\Pages;

use App\Settings\SiteSettings;
use App\Sylament\Pages\Settings;
use Sylament\Tables\Testing\InteractsWithLiveComponents;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class SettingsSaveTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testSavesTheSiteName(): void
    {
        $this->createLiveComponent(Settings::class)
            ->fillForm([
                'site_name' => 'The Symfony blog',
            ])
            ->callAction('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Settings saved');

        $container = self::getContainer();
        $settings = $container->get(SiteSettings::class);
        $this->assertInstanceOf(SiteSettings::class, $settings);

        $this->assertSame('The Symfony blog', $settings->values()['site_name']);
    }
}

return SettingsSaveTest::class;
