<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Panels\SignInDesk\CurrentUserProbe;

beforeEach(function (): void {
    $this->avatarProvider = $this::getContainer()->get(CurrentUserProbe::class)->avatarProvider;
});

it("builds the ui-avatars URL from the initials and the panel's gray", function (): void {
    $provider = $this->avatarProvider;

    expect($provider->get(new User('Jane Doe')))
        ->toBe('https://ui-avatars.com/api/?name=J+D&format=svg&color=FFFFFF&background=%2309090b');
});

it('skips leading punctuation of a name segment when it takes the initials', function (): void {
    $provider = $this->avatarProvider;

    expect($provider->get(new User('[SYSTEM] Admin')))
        ->toContain('?name=S+A&');
});
