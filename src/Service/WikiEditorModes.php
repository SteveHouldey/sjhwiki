<?php
declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;

class WikiEditorModes
{
    public const MODES = [
        'asciidoc' => ['label' => 'AsciiDoc Editor', 'description' => 'Technical documents using AsciiDoc syntax.', 'format' => 'asciidoc'],
        'blog' => ['label' => 'Blog Editor', 'description' => 'Chronological articles with publication metadata.', 'format' => 'html'],
        'feedback' => ['label' => 'Feedback Board Editor', 'description' => 'Ideas, feedback, and voting.', 'format' => 'html'],
        'drawing' => ['label' => 'Drawing Editor', 'description' => 'Freehand Excalidraw-style sketches.', 'format' => 'drawing'],
        'markdown' => ['label' => 'Markdown Editor', 'description' => 'Markdown with preview and Git-friendly source.', 'format' => 'markdown'],
        'redirect' => ['label' => 'Redirection Editor', 'description' => 'Redirect a page to another page or URL.', 'format' => 'redirect'],
        'visual' => ['label' => 'Visual Editor', 'description' => 'Rich visual page editor.', 'format' => 'html'],
    ];

    /** @return array<string, array<string, string|bool>> */
    public static function enabled(ApplicationSettings $settings): array
    {
        $values = $settings->all();
        $modes = self::MODES;
        foreach ($modes as $key => &$mode) {
            $mode['enabled'] = ($values['editor_' . $key . '_enabled'] ?? '1') === '1';
        }
        if (!array_filter($modes, static fn(array $mode): bool => $mode['enabled'])) {
            $modes['visual']['enabled'] = true;
        }

        return $modes;
    }

    /** @return string */
    public static function validate(string $mode, ApplicationSettings $settings): string
    {
        if (!isset(self::MODES[$mode])) {
            throw new InvalidArgumentException('Select a valid editor type.');
        }
        $modes = self::enabled($settings);
        if (!$modes[$mode]['enabled']) {
            throw new InvalidArgumentException(self::MODES[$mode]['label'] . ' is disabled.');
        }

        return self::MODES[$mode]['format'];
    }
}
