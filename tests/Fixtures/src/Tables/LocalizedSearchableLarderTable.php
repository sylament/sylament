<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The {@see SearchableLarderTable} answering on the localized live route, so a request carries the locale the
 * tester sets and the catalogue words its chips in it.
 */
#[AsLiveComponent(name: 'Tables:LocalizedSearchableLarderTable', template: '@Fixtures/tables/table.html.twig', route: 'sylament_tests_tables_localized_live')]
class LocalizedSearchableLarderTable extends SearchableLarderTable {}
