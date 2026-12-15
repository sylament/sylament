<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * The {@see SelectionReadingProductTable} answering on the localized live route, so a request carries the locale the
 * tester sets and the selection banner's count texts come out in it.
 */
#[AsLiveComponent(name: 'Tables:LocalizedSelectionReadingProductTable', template: '@Fixtures/tables/table-with-modals.html.twig', route: 'sylament_tests_tables_localized_live')]
class LocalizedSelectionReadingProductTable extends SelectionReadingProductTable {}
