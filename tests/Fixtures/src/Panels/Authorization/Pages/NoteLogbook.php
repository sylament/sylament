<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * {@see NotedLogbookPage} as it is, whose panel hydrates last of the props the access check reads.
 */
#[AsLiveComponent]
final class NoteLogbook extends NotedLogbookPage {}
