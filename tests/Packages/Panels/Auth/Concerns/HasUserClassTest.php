<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Entity\Account;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountServicesProbe;
use Symfony\Component\HttpFoundation\Request;

it("answers the class of the firewall's provider, and the page's own where it names one", function (): void {
    $probe = $this::getContainer()->get(AccountServicesProbe::class);
    $requests = $this::getContainer()->get('request_stack');
    $requests->push(Request::create('/account-desk/login'));

    expect($probe->host->getUserClass())->toBe(Account::class);

    $requests->pop();
    $requests->push(Request::create('/signin-desk/login'));

    expect($probe->namedHost->getUserClass())->toBe(Account::class);
});
