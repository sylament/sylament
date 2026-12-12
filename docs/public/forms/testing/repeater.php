<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use App\Twig\Components\TeamForm;
use Sylament\Actions\Testing\InteractsWithLiveComponents;
use Sylament\Forms\Components\Repeater;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

final class TeamFormMembersTest extends KernelTestCase
{
    use InteractsWithLiveComponents;

    public function testStartsWithTwoMembers(): void
    {
        self::bootKernel();
        Repeater::fake();

        $this->createLiveComponent(TeamForm::class)
            ->assertFormSet([
                'members.0.name' => 'Ada Lovelace',
                'members.1.name' => 'Grace Hopper',
            ]);
    }
}

return TeamFormMembersTest::class;
