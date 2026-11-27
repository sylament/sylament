<?php

declare(strict_types=1);

namespace Sylament\Actions\Twig;

class ActionsRenderHook
{
    public const string MODAL_CUSTOM_CONTENT_AFTER = 'actions::modal.custom-content.after';

    public const string MODAL_CUSTOM_CONTENT_BEFORE = 'actions::modal.custom-content.before';

    public const string MODAL_CUSTOM_CONTENT_FOOTER_AFTER = 'actions::modal.custom-content-footer.after';

    public const string MODAL_CUSTOM_CONTENT_FOOTER_BEFORE = 'actions::modal.custom-content-footer.before';

    public const string MODAL_SCHEMA_AFTER = 'actions::modal.schema.after';

    public const string MODAL_SCHEMA_BEFORE = 'actions::modal.schema.before';
}
