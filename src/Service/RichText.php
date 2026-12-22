<?php
declare(strict_types=1);

namespace App\Service;

use DOMDocument;
use DOMElement;
use DOMXPath;
use HTMLPurifier;
use HTMLPurifier_Config;
use InvalidArgumentException;
use League\CommonMark\GithubFlavoredMarkdownConverter;
use RuntimeException;

class RichText
{
    private static ?HTMLPurifier $purifier = null;

    /** @return string */
    public static function sanitize(string $html): string
    {
        if (self::$purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.SerializerPath', CACHE);
            $config->set('HTML.DefinitionID', 'sjhwiki-rich-text');
            $config->set('HTML.DefinitionRev', 3);
            $languagesFile = ROOT . DS . 'resources' . DS . 'highlight-languages.json';
            if (!is_file($languagesFile)) {
                throw new RuntimeException('Syntax highlighting assets are missing. Run npm ci and npm run build.');
            }
            $languages = json_decode((string)file_get_contents($languagesFile), true, 512, JSON_THROW_ON_ERROR);
            $classes = array_map(
                static fn(string $language): string => 'language-' . $language,
                $languages,
            );
            $classes = array_merge($classes, [
                'wiki-toc', 'wiki-alert', 'wiki-alert-content',
                'alert', 'alert-primary', 'alert-secondary', 'alert-success', 'alert-danger',
                'alert-warning', 'alert-info', 'alert-light', 'alert-dark',
                'd-flex', 'align-items-start', 'flex-shrink-0', 'me-2', 'flex-grow-1',
                'bi', 'bi-info-circle-fill', 'bi-question-circle-fill', 'bi-check-circle-fill',
                'bi-exclamation-octagon-fill', 'bi-exclamation-triangle-fill',
                'bi-lightbulb-fill', 'bi-moon-stars-fill',
            ]);
            $config->set('Attr.AllowedClasses', $classes);
            $config->set(
                'HTML.Allowed',
                'p[style],br,strong,b,em,i,u,s,del,code[class],pre,blockquote,ul,ol[start],li,' .
                'h1[style],h2[style],h3[style],h4[style],h5[style],h6[style],hr,sub,sup,' .
                'a[href|title|target|rel],img[src|alt|title|width|height],span[style],div[class|style],' .
                'i[class],' .
                'table[style],colgroup,col[style|width],thead,tbody,tfoot,tr,' .
                'th[colspan|rowspan|colwidth|style],td[colspan|rowspan|colwidth|style]',
            );
            $config->set('CSS.AllowedProperties', [
                'color', 'background-color', 'font-family', 'font-size', 'text-align', 'text-decoration',
                'width', 'min-width',
            ]);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $definition = $config->maybeGetRawHTMLDefinition();
            if ($definition !== null) {
                $definition->addAttribute('td', 'colwidth', new ColumnWidths());
                $definition->addAttribute('th', 'colwidth', new ColumnWidths());
            }
            self::$purifier = new HTMLPurifier($config);
        }

        $clean = self::$purifier->purify($html);
        if (!str_contains($clean, '<tfoot')) {
            return $clean;
        }

        return self::footerLast($clean);
    }

    /** @return string */
    private static function footerLast(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        if (!$loaded) {
            throw new RuntimeException('Cannot process the sanitized table.');
        }
        foreach ($document->getElementsByTagName('table') as $table) {
            foreach (iterator_to_array($table->childNodes) as $child) {
                if ($child instanceof DOMElement && $child->tagName === 'tfoot') {
                    $table->appendChild($child);
                }
            }
        }
        $body = $document->getElementsByTagName('body')->item(0);
        if (!$body) {
            throw new RuntimeException('Cannot process the sanitized page.');
        }
        $result = '';
        foreach ($body->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }

    /** @return string */
    public static function markdown(string $markdown): string
    {
        $converter = new GithubFlavoredMarkdownConverter([
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]);
        $html = $converter->convert($markdown)->getContent();
        $html = preg_replace_callback('/<input\b[^>]*\btype="checkbox"[^>]*\/?>/i', static function ($match) {
            return preg_match('/\bchecked(?:\s|=|\/?>)/i', $match[0]) ? '[x] ' : '[ ] ';
        }, $html);

        return self::sanitize($html);
    }

    /** @return string */
    public static function render(string $body, string $format): string
    {
        $html = match ($format) {
            'markdown' => self::markdown($body),
            'html' => self::sanitize($body),
            default => throw new InvalidArgumentException('Unknown page content format.'),
        };

        return self::populateTablesOfContents($html);
    }

    /** @return string */
    private static function populateTablesOfContents(string $html): string
    {
        $document = new DOMDocument('1.0', 'UTF-8');
        $loaded = $document->loadHTML(
            '<?xml encoding="UTF-8"><html><body>' . $html . '</body></html>',
            LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING,
        );
        if (!$loaded) {
            throw new RuntimeException('Cannot process the sanitized table of contents.');
        }
        $xpath = new DOMXPath($document);
        $tocNodes = $xpath->query(
            '//div[contains(concat(" ", normalize-space(@class), " "), " wiki-toc ")]',
        );
        $alertNodes = $xpath->query(
            '//div[contains(concat(" ", normalize-space(@class), " "), " wiki-alert ")]',
        );
        if ($alertNodes !== false) {
            foreach ($alertNodes as $alert) {
                if ($alert instanceof DOMElement) {
                    $alert->setAttribute('role', 'alert');
                }
            }
        }
        if ($tocNodes === false || $tocNodes->length === 0) {
            if ($alertNodes === false || $alertNodes->length === 0) {
                return $html;
            }
            $bodyNode = $document->getElementsByTagName('body')->item(0);
            if (!$bodyNode) {
                throw new RuntimeException('Cannot process the populated notifications.');
            }
            $result = '';
            foreach ($bodyNode->childNodes as $child) {
                $result .= $document->saveHTML($child);
            }

            return $result;
        }

        $headings = [];
        foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6') as $index => $heading) {
            if (!$heading instanceof DOMElement) {
                continue;
            }
            $id = 'wiki-heading-' . ($index + 1);
            $heading->setAttribute('id', $id);
            $headings[] = [
                'id' => $id,
                'level' => (int)substr($heading->tagName, 1),
                'text' => trim($heading->textContent) ?: 'Untitled section',
            ];
        }

        foreach ($tocNodes as $toc) {
            if (!$toc instanceof DOMElement) {
                continue;
            }
            while ($toc->firstChild) {
                $toc->removeChild($toc->firstChild);
            }
            $toc->setAttribute('aria-label', 'Table of contents');
            $label = $document->createElement('strong', 'Contents');
            $toc->appendChild($label);
            if ($headings === []) {
                $empty = $document->createElement('p', 'No sections are available yet.');
                $toc->appendChild($empty);
                continue;
            }
            $list = $document->createElement('ol');
            foreach ($headings as $heading) {
                $item = $document->createElement('li');
                $item->setAttribute('class', 'wiki-toc-level-' . $heading['level']);
                $link = $document->createElement('a');
                $link->setAttribute('href', '#' . $heading['id']);
                $link->textContent = $heading['text'];
                $item->appendChild($link);
                $list->appendChild($item);
            }
            $toc->appendChild($list);
        }
        $bodyNode = $document->getElementsByTagName('body')->item(0);
        if (!$bodyNode) {
            throw new RuntimeException('Cannot process the populated table of contents.');
        }
        $result = '';
        foreach ($bodyNode->childNodes as $child) {
            $result .= $document->saveHTML($child);
        }

        return $result;
    }
}
