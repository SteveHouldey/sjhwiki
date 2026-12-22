<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\RichText;
use PHPUnit\Framework\TestCase;

class RichTextTest extends TestCase
{
    public function testRenderPopulatesTableOfContentsAndHeadingTargets(): void
    {
        $html = '<h2>Install</h2><div class="wiki-toc"><strong>Contents</strong></div>' .
            '<h3>Configure</h3>';

        $rendered = RichText::render($html, 'html');

        $this->assertStringContainsString('id="wiki-heading-1"', $rendered);
        $this->assertStringContainsString('href="#wiki-heading-1"', $rendered);
        $this->assertStringContainsString('href="#wiki-heading-2"', $rendered);
        $this->assertStringContainsString('Install', $rendered);
        $this->assertStringContainsString('Configure', $rendered);
    }

    public function testSanitizePreservesSupportedBootstrapNotifications(): void
    {
        $html = '<div class="alert alert-warning wiki-alert d-flex align-items-start" role="alert">' .
            '<i class="bi bi-exclamation-triangle-fill flex-shrink-0 me-2"></i>' .
            '<div class="wiki-alert-content flex-grow-1"><p>Take care.</p></div></div>';

        $rendered = RichText::render($html, 'html');

        $this->assertStringContainsString('alert-warning', $rendered);
        $this->assertStringContainsString('bi-exclamation-triangle-fill', $rendered);
        $this->assertStringContainsString('role="alert"', $rendered);
        $this->assertStringContainsString('Take care.', $rendered);
    }
}
