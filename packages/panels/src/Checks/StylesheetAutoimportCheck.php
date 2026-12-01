<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

/**
 * @internal
 */
class StylesheetAutoimportCheck implements Check
{
    public function check(CheckContext $context): iterable
    {
        foreach ($context->getApplicationControllers() ?? [] as $controllers) {
            foreach ($controllers as $controller) {
                $autoimport = $controller['autoimport'] ?? null;

                if (is_array($autoimport) && (($autoimport['@sylament/support/styles/index.css'] ?? false) === true)) {
                    yield new Finding(
                        Severity::Warning,
                        'assets/controllers.json still autoimports @sylament/support/styles/index.css.',
                        'Remove that line: sylament_styles() links the stylesheet, so the autoimport loads it a second time, out of order.',
                    );

                    return;
                }
            }
        }
    }
}
