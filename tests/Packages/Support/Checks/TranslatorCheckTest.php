<?php

declare(strict_types=1);

use Sylament\Support\Checks\Severity;
use Sylament\Support\Checks\TranslatorCheck;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Translation\IdentityTranslator;
use Symfony\Component\Translation\Translator;

beforeEach(function (): void {
    $this->project = WorkerDirectory::path() . '/storage/check-translator';
    $this->writeCheckProject($this->project);
});

it('reports the IdentityTranslator, which Symfony registers when framework.translator is off, naming the setting and the repair', function (): void {
    $findings = $this::findings(new TranslatorCheck(new IdentityTranslator()), $this->project);

    expect($findings)->toHaveCount(1)
        ->and($findings[0]->severity)->toBe(Severity::Error)
        ->and($findings[0]->message)->toContain('IdentityTranslator', 'renders as its key')
        ->and($findings[0]->fix)->toContain('framework.translator');
});

it('finds nothing for the translator that reads the catalogues', function (): void {
    expect($this::findings(new TranslatorCheck(new Translator('en')), $this->project))->toBe([]);
});
