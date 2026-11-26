<?php

declare(strict_types=1);

namespace Sylament\Panels\Twig;

class PanelsRenderHook
{
    public const string BODY_END = 'panels::body.end';

    public const string BODY_START = 'panels::body.start';

    public const string CONTENT_AFTER = 'panels::content.after';

    public const string CONTENT_BEFORE = 'panels::content.before';

    public const string CONTENT_END = 'panels::content.end';

    public const string CONTENT_START = 'panels::content.start';

    public const string FOOTER = 'panels::footer';

    public const string HEAD_END = 'panels::head.end';

    public const string HEAD_START = 'panels::head.start';

    public const string LAYOUT_END = 'panels::layout.end';

    public const string LAYOUT_START = 'panels::layout.start';

    public const string SCRIPTS_AFTER = 'panels::scripts.after';

    public const string SCRIPTS_BEFORE = 'panels::scripts.before';

    public const string SIMPLE_LAYOUT_END = 'panels::simple-layout.end';

    public const string SIMPLE_LAYOUT_START = 'panels::simple-layout.start';

    public const string STYLES_AFTER = 'panels::styles.after';

    public const string STYLES_BEFORE = 'panels::styles.before';

    public const string TOPBAR_AFTER = 'panels::topbar.after';

    public const string TOPBAR_BEFORE = 'panels::topbar.before';
}
