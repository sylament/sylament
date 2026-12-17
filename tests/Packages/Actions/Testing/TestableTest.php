<?php

declare(strict_types=1);

use PHPUnit\Framework\AssertionFailedError;
use Sylament\Actions\Testing\TestAction;
use Sylament\Tests\Fixtures\Actions\AnnouncingHost;
use Sylament\Tests\Fixtures\Actions\HydrationRefusingHost;
use Sylament\Tests\Fixtures\Actions\ListeningHost;
use Sylament\Tests\Fixtures\Actions\LocalizedHost;
use Sylament\Tests\Fixtures\Actions\PreparedHost;
use Sylament\Tests\Fixtures\Actions\SignedInHost;
use Sylament\Tests\Fixtures\Actions\ToolbarHost;
use Sylament\Tests\Fixtures\Actions\UnavailableHost;
use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Forms\Selectors as FormsSelectors;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Sylament\Tests\Fixtures\Notifications\NotifyingHost;
use Sylament\Tests\Fixtures\Schemas\CodeForm;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Sylament\Tests\Fixtures\Tables\ProductTable;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\Security\Core\User\InMemoryUser;

it('sends each call as a request of its own, and reads the host, the response and the render that request answered', function (): void {
    $tester = $this->createLiveComponent(CodeForm::class);

    expect($tester->set('data.code', 'A1'))->toBe($tester)
        ->and($tester->component()->data)->toBe(['code' => 'A1'])
        ->and($tester->refresh()->call('save'))->toBe($tester)
        ->and($tester->response()->getStatusCode())->toBe(200)
        ->and($tester->render()->crawler())->toContainElement('input[value="A1"]');
});

it('runs the mount preparers before it mounts', function (): void {
    expect($this->createLiveComponent(PreparedHost::class)->render()->crawler())->toContainElement('.fixture-prepared-by', 'the mount preparer');
});

it("submits the form's values with the live action it names, answering a failed validation with its re-render", function (): void {
    $tester = $this->createLiveComponent(CodeForm::class)->submitForm(['data' => ['code' => 'A1']], 'save');

    expect($tester->response()->getStatusCode())->toBe(200)
        ->and($tester->assertFormSet(['code' => 'A1']))->toBe($tester)
        ->and($this->createLiveComponent(CodeForm::class)->submitForm(['data' => ['code' => '']], 'save')->response()->getStatusCode())->toBe(422);
});

it('delivers an event to the listener the host declares for it', function (): void {
    $this->createLiveComponent(ListeningHost::class)->emit('restocked', ['sku' => 'A1']);

    expect($this::getContainer()->get(HookLog::class)->hooks)->toBe(['restocked A1']);
});

it('rethrows what a host action throws, never an error page, while a failed validation answers its re-render', function (): void {
    $tester = $this->createLiveComponent(CodeForm::class)->call('save');

    expect($tester->response()->getStatusCode())->toBe(422)
        ->and($tester->render()->crawler())->toContainElement(FormsSelectors::ERROR_MESSAGE, 'This value should not be blank.')
        ->and(fn() => $this->createLiveComponent(ToolbarHost::class)->call('fail'))->toThrow(RuntimeException::class, 'The toolbar failed.');
});

it('rethrows a 422 raised before UX mounted the component, since only its re-render answers a failed validation', function (): void {
    expect(fn() => $this->createLiveComponent(HydrationRefusingHost::class, ['refusing' => true])->response())
        ->toThrow(UnprocessableEntityHttpException::class, 'Refused while hydrating.');
});

it('mounts the component again on the locale it sets, readable after a redirect, and sends every later request on that locale', function (): void {
    $tester = $this->createLiveComponent(LocalizedHost::class);

    expect($tester->render()->crawler())->toContainElement('[data-locale]', 'en');

    $tester->call('leave')->assertRedirect('/')->setRouteLocale('sk');

    expect($tester->render()->crawler())->toContainElement('[data-locale]', 'sk')
        ->and($tester->refresh()->render()->crawler())->toContainElement('[data-locale]', 'sk');
});

it('throws naming the status when a host answers a failure without throwing, and reads nothing of the component after it', function (): void {
    $tester = $this->createLiveComponent(UnavailableHost::class);

    expect(fn() => $tester->call('pause'))->toThrow(LogicException::class, 'The live component answered [503] without an exception to rethrow.')
        ->and(fn() => $tester->render())->toThrow(LogicException::class, 'The live component answered [503] to the last request, which failed, so no component is left to read or drive.');
});

it('reads nothing of the component after a request whose exception it rethrew, naming the status that request answered', function (): void {
    $tester = $this->createLiveComponent(ToolbarHost::class);
    $message = 'The live component answered [500] to the last request, which failed, so no component is left to read or drive.';

    expect(fn() => $tester->call('fail'))->toThrow(RuntimeException::class, 'The toolbar failed.')
        ->and(fn() => $tester->call('fail'))->toThrow(LogicException::class, $message)
        ->and(fn() => $tester->render())->toThrow(LogicException::class, $message)
        ->and($tester->response()->getStatusCode())->toBe(500);
});

it('asserts the redirect an action answered and its toast, and reads nothing else of the component after it', function (): void {
    $this->seed($product = new Product('Lamp'));

    $tester = $this->createLiveComponent(ProductTable::class)
        ->assertNoRedirect()
        ->callAction(TestAction::make('open')->table($product))
        ->assertRedirect("/products/{$product->id}")
        ->assertRedirect("http://localhost/products/{$product->id}")
        ->assertNotified('Opened');
    $message = "A live component action has redirected to [/products/{$product->id}] and you can no longer access the component.";

    expect(fn() => $tester->component())->toThrow(LogicException::class, $message)
        ->and(fn() => $tester->render())->toThrow(LogicException::class, $message)
        ->and(fn() => $tester->call('mountAction', ['name' => 'open']))->toThrow(LogicException::class, $message);
});

it('counts a notification the host sent while answering its mount request', function (): void {
    $tester = $this->createLiveComponent(NotifyingHost::class, ['notifiesWhileRendering' => true]);

    expect($tester->assertNotified('Rendered'))->toBe($tester);
});

it('fails asserting a redirect the component did not perform', function (): void {
    expect(fn() => $this->createLiveComponent(CodeForm::class)->assertRedirect())
        ->toThrow(AssertionFailedError::class, 'Component did not perform a redirect.');
});

it('fails asserting a redirect to another location', function (): void {
    $this->seed($product = new Product('Lamp'));

    $tester = $this->createLiveComponent(ProductTable::class)->callAction(TestAction::make('open')->table($product));

    expect(fn() => $tester->assertRedirect('/products'))->toThrow(AssertionFailedError::class);
});

it('fails asserting no redirect after the component redirected', function (): void {
    $this->seed($product = new Product('Lamp'));

    $tester = $this->createLiveComponent(ProductTable::class)->callAction(TestAction::make('open')->table($product));

    expect(fn() => $tester->assertNoRedirect())
        ->toThrow(AssertionFailedError::class, "Component performed a redirect to [/products/{$product->id}].");
});

it('signs the client in as the user it acts as', function (): void {
    $user = new InMemoryUser('ada', null);
    $client = $this->createMock(KernelBrowser::class);
    $client->expects($this->once())->method('loginUser')->with($user, 'admin');

    $tester = $this->createLiveComponent(ToolbarHost::class, client: $client);

    expect($tester->actingAs($user, 'admin'))->toBe($tester);
});

it('keeps the user it acts as signed in, with the roles it was built with, on the live requests that follow', function (): void {
    $tester = $this->createLiveComponent(SignedInHost::class)
        ->actingAs(new User('ada@example.com', ['ROLE_ADMIN']))
        ->call('ping');

    expect($tester->render()->crawler())->toContainElement('p', 'ada@example.com')
        ->and($tester->render()->crawler())->toContainElement('p', 'granted ROLE_ADMIN');
});

it('reads the events the last response emitted to the page and the browser events it dispatched', function (): void {
    $tester = $this->createLiveComponent(AnnouncingHost::class)->call('announce');
    $render = $tester->render();

    expect($tester->getEmittedEvents($render))->toHaveCount(1)
        ->and($tester->getEmittedEvents($render)[0])->toMatchArray(['event' => 'restocked', 'data' => ['sku' => 'A1']])
        ->and($tester->getEmittedEvent($render, 'restocked'))->toMatchArray(['event' => 'restocked', 'data' => ['sku' => 'A1']])
        ->and($tester->getEmittedEvent($render, 'never-sent'))->toBeNull()
        ->and($tester->getDispatchedBrowserEvents($render))->toHaveCount(1)
        ->and($tester->getDispatchedBrowserEvents($render)[0])->toMatchArray(['event' => 'sy:announced', 'payload' => ['sku' => 'A1']])
        ->and($tester->getDispatchedBrowserEvent($render, 'sy:announced'))->toMatchArray(['event' => 'sy:announced', 'payload' => ['sku' => 'A1']])
        ->and($tester->getDispatchedBrowserEvent($render, 'never-sent'))->toBeNull();
});
