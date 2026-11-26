<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Templates;

use LogicException;
use Symfony\Component\Finder\Finder;
use Symfony\UX\TwigComponent\BlockStack;
use Symfony\UX\TwigComponent\Twig\ComponentNode;
use Twig\Environment;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\ModuleNode;
use Twig\Node\Node;
use Twig\Source;

use function Symfony\Component\String\u;

/**
 * Reads the `{% block %}`s every template declares, for the scan of the block scheme: a block a template declares
 * that its parent does not is named `<template>_<region>`, and no underscore-named block sits inside a component
 * tag's body, where Twig ignores an application's override of it.
 */
final class TemplateBlocks
{
    /**
     * A slot printed by its own block keeps its camelCase slot name, since the caller fills it by that name.
     *
     * @var array<string, list<string>>
     */
    public const array SLOT_BLOCKS = [
        'support/templates/components/Tabs/index.html.twig' => ['content'],
    ];

    /**
     * The page partials' blocks that predate the scheme; remove each entry as its block is renamed into the scheme.
     *
     * @var array<string, list<string>>
     */
    public const array UNRENAMED_PAGE_BLOCKS = [
        'panels/templates/partials/Page/form.html.twig' => ['form_errors', 'form_actions', 'after_form'],
        'panels/templates/partials/Page/index.html.twig' => ['header', 'content', 'footer'],
        'panels/templates/partials/SimplePage/index.html.twig' => ['header', 'content'],
    ];

    public static function packagesDirectory(): string
    {
        return dirname(__DIR__, 3) . '/packages';
    }

    /**
     * @return list<string> every shipped template, relative to the packages/ dir
     */
    public static function shipped(): array
    {
        $packagesDirectory = self::packagesDirectory();

        $files = [];

        foreach (Finder::create()->files()->in(glob($packagesDirectory . '/*/templates') ?: [])->name('*.twig') as $file) {
            $files[] = str_replace($packagesDirectory . '/', '', $file->getPathname());
        }

        sort($files);

        return $files;
    }

    /**
     * @param list<string> $files templates relative to `$directory`
     * @param array<string, list<string>> $exempt the pre-scheme blocks each template may still declare
     *
     * @return list<string> each block off the scheme, each block in a component tag's body, and each exemption no template uses
     */
    public static function violations(Environment $twig, string $directory, array $files, array $exempt): array
    {
        $violations = [];
        $usedExemptions = [];

        foreach ($files as $file) {
            $module = $twig->parse($twig->tokenize(new Source((string) file_get_contents("{$directory}/{$file}"), $file, "{$directory}/{$file}")));

            $prefix = u(basename(dirname($file)))->snake()->toString() . '_';
            $inherited = self::parentBlocks($twig, $module, $file);

            foreach (self::declaredBlocks($module) as $block) {
                if (in_array($block, $inherited, true) || str_starts_with($block, $prefix)) {
                    continue;
                }

                if (in_array($block, $exempt[$file] ?? [], true)) {
                    $usedExemptions[$file][] = $block;

                    continue;
                }

                $violations[] = "{$file}: block \"{$block}\" is not named {$prefix}<region>";
            }

            foreach (self::blocksInTagBodies($module) as $block) {
                $violations[] = "{$file}: block \"{$block}\" sits inside a component tag's body, where Twig ignores its override; capture it with {% set %} before the tag";
            }
        }

        foreach ($exempt as $file => $blocks) {
            foreach (array_diff($blocks, $usedExemptions[$file] ?? []) as $block) {
                $violations[] = "{$file}: the exempted block \"{$block}\" is not declared off the scheme, so its exemption goes";
            }
        }

        return $violations;
    }

    /**
     * @return list<string>
     */
    private static function declaredBlocks(ModuleNode $module): array
    {
        return array_map(strval(...), array_keys(iterator_to_array($module->getNode('blocks'))));
    }

    /**
     * @return list<string> every block the template's ancestors declare
     *
     * @throws LogicException for a parent the scan cannot name without rendering
     */
    private static function parentBlocks(Environment $twig, ModuleNode $module, string $file): array
    {
        if (!$module->hasNode('parent')) {
            return [];
        }

        $parent = $module->getNode('parent');

        if (!$parent instanceof ConstantExpression || !is_string($parent->getAttribute('value'))) {
            throw new LogicException("{$file} extends a template the scan cannot name without rendering; extend a string literal.");
        }

        $parentName = $parent->getAttribute('value');
        $parentModule = $twig->parse($twig->tokenize($twig->getLoader()->getSourceContext($parentName)));

        return [...self::declaredBlocks($parentModule), ...self::parentBlocks($twig, $parentModule, $parentName)];
    }

    /**
     * @return list<string> the underscore-named blocks declared inside a component tag's body, at any depth
     */
    private static function blocksInTagBodies(ModuleNode $module): array
    {
        $tagIndexes = self::componentTagIndexes($module);

        $blocks = [];

        $embeddedTemplates = $module->getAttribute('embedded_templates');

        if (!$embeddedTemplates instanceof Node) {
            throw new LogicException("{$module->getTemplateName()} carries no embedded-template node, so the scan cannot read its tag bodies.");
        }

        foreach ($embeddedTemplates as $embedded) {
            if (!$embedded instanceof ModuleNode) {
                continue;
            }

            if (in_array($embedded->getAttribute('index'), $tagIndexes, true)) {
                foreach (self::declaredBlocks($embedded) as $block) {
                    if (str_contains($block, '_') && $block !== BlockStack::OUTER_BLOCK_FALLBACK_NAME) {
                        $blocks[] = $block;
                    }
                }
            }

            $blocks = [...$blocks, ...self::blocksInTagBodies($embedded)];
        }

        return $blocks;
    }

    /**
     * @return list<mixed> the embedded-template index of every component tag in the node's tree
     */
    private static function componentTagIndexes(Node $node): array
    {
        $indexes = $node instanceof ComponentNode ? [$node->getAttribute('embedded_index')] : [];

        foreach ($node as $child) {
            $indexes = [...$indexes, ...self::componentTagIndexes($child)];
        }

        return $indexes;
    }
}
