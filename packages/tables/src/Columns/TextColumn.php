<?php

declare(strict_types=1);

namespace Sylament\Tables\Columns;

use LogicException;
use stdClass;
use Sylament\Support\Components\Concerns\CanBeCopied;
use Sylament\Support\Components\Concerns\CanFormatState;
use Sylament\Support\Components\Concerns\CanWrap;
use Sylament\Support\Components\Concerns\HasFontFamily;
use Sylament\Support\Components\Concerns\HasLineClamp;
use Sylament\Support\Components\Concerns\HasStateColor;
use Sylament\Support\Components\Concerns\HasStateIcon;
use Sylament\Support\Components\Concerns\HasStateIconColor;
use Sylament\Support\Components\Concerns\HasTextItems;
use Sylament\Support\Components\Concerns\HasWeight;
use Sylament\Tables\Columns\Concerns\HasDescription;
use Sylament\Tables\Contracts\InteractsWithTable;

class TextColumn extends Column
{
    use CanBeCopied;
    use CanFormatState;
    use CanWrap;
    use HasDescription;
    use HasFontFamily;
    use HasLineClamp;
    use HasStateColor;
    use HasStateIcon;
    use HasStateIconColor;
    use HasTextItems;
    use HasWeight;

    protected string $template = '@SylamentTables/partials/TextColumn/index.html.twig';

    /**
     * The cell numbers its own rows: the row loop's one-based iteration (or its
     * zero-based index), offset by the pages already behind it whenever the host
     * paginates by a number rather than showing every record.
     */
    public function rowIndex(bool $isFromZero = false): static
    {
        $this->state(static function (TextColumn $column, InteractsWithTable $liveComponent, ?stdClass $rowLoop) use ($isFromZero): string {
            $rowIndex = $rowLoop?->{$isFromZero ? 'index' : 'iteration'};

            if (!is_int($rowIndex)) {
                throw new LogicException(sprintf('rowIndex() on column [%s] needs the row loop the table cell passes; the column was rendered without one.', $column->getName()));
            }

            $recordsPerPage = $liveComponent->getTableRecordsPerPage();

            if (!is_numeric($recordsPerPage)) {
                return (string) $rowIndex;
            }

            return (string) ($rowIndex + ((int) $recordsPerPage * ($liveComponent->getTablePage() - 1)));
        });

        return $this;
    }
}
