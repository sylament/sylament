<?php

declare(strict_types=1);

use Sylament\Actions\Action;

return Action::make('publish')
    ->modalHeading('Publish the post')
    ->extraModalFooterActions(fn(Action $action): array => [
        $action->makeModalSubmitAction(
            'saveDraft',
            arguments: [
                'draft' => true,
            ],
        ),
    ])
    ->successNotificationTitle(
        fn(array $arguments): string => isset($arguments['draft'])
            ? 'Saved as a draft'
            : 'Post published',
    );
