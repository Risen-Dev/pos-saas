<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class TailwindAssetsTest extends TestCase
{
    public function test_all_single_selects_get_one_visible_arrow_and_reserved_text_space(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('select:not([multiple]):not([size])', $css);
        $this->assertStringContainsString('appearance: none', $css);
        $this->assertStringContainsString('background-image:', $css);
        $this->assertStringContainsString('padding-right: 2.75rem', $css);
    }

    public function test_repeated_pos_palette_values_have_named_theme_tokens(): void
    {
        $css = file_get_contents(resource_path('css/app.css'));
        $theme = file_get_contents(base_path('tailwind.config.js'));
        $posView = file_get_contents(resource_path('views/pos/index.blade.php'));

        // Satu sumber warna: CSS variable --gp-* (kanal RGB) di app.css.
        foreach ([
            '--gp-canvas: 243 242 236;',
            '--gp-forest: 12 42 32;',
            '--gp-ink: 16 32 26;',
            '--gp-muted: 84 101 92;',
            '--gp-line: 226 225 216;',
            '--gp-surface-hover: 246 245 240;',
            '--gp-green-600: 30 107 74;',
        ] as $token) {
            $this->assertStringContainsString($token, $css);
        }

        // Tailwind hanya merujuk variable tersebut, bukan hex lepas.
        $this->assertStringContainsString('rgb(var(--gp-${name}) / <alpha-value>)', $theme);
        foreach ([
            'canvas: tone("canvas")',
            'primary: tone("forest")',
            'ink: tone("ink")',
            'muted: tone("muted")',
            'border: tone("line")',
            'hover: tone("surface-hover")',
            'focus: tone("green-600")',
        ] as $token) {
            $this->assertStringContainsString($token, $theme);
        }
        $this->assertDoesNotMatchRegularExpression('/#[0-9a-f]{6}\b/i', $theme);

        $this->assertStringContainsString('bg-pos-canvas', $posView);
        $this->assertStringContainsString('text-pos-primary', $posView);
        $this->assertDoesNotMatchRegularExpression('/\[(?:color|background):#(?:f3f2ec|0c2a20|164a37|10201a|5e7066|e2e1d8|f6f5f0|1e6b4a|f5f7f3|17694d|12523d|234a3b|18372d|65796f|536b5e|dae4dd|dce5de|f1f7f3|90b9a5)\]/i', $posView);
    }

    public function test_every_modal_pattern_has_open_and_close_motion(): void
    {
        $viewRoot = resource_path('views');
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($viewRoot)) as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $source = file_get_contents($file->getPathname());
            if (! str_contains($source, 'data-dialog')) {
                continue;
            }
            preg_match_all('/<[^>]*\bdata-dialog(?:\s|=|>)[^>]*>/s', $source, $matches);
            foreach ($matches[0] as $openingTag) {
                if (str_contains($openingTag, 'x-show=')) {
                    $this->assertStringContainsString('x-transition:leave=', $openingTag, $file->getPathname());
                } else {
                    $this->assertStringContainsString('openGrowposDialog(', $source, $file->getPathname());
                    $this->assertStringContainsString('closeGrowposDialog(', $source, $file->getPathname());
                }
            }
        }

        $dialogs = file_get_contents(resource_path('js/dialogs.js'));
        $this->assertStringContainsString('prefers-reduced-motion', $dialogs);
        $this->assertStringContainsString('dialog.animate', $dialogs);
        $this->assertStringContainsString('x-transition:leave=', file_get_contents(resource_path('views/pos/index.blade.php')));
        $this->assertStringContainsString('transition-behavior: allow-discrete', file_get_contents(resource_path('css/loyalty-card.css')));
    }

    public function test_views_have_no_handwritten_styles_or_legacy_stylesheets(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            // Standalone print layouts require print-specific CSS
            // for physical paper/label dimensions.
            $printLayoutExceptions = [
                resource_path('views/orders/print.blade.php'),
                resource_path('views/products/label.blade.php'),
                resource_path('views/kitchen/ticket.blade.php'),
            ];

            if (in_array($file->getPathname(), $printLayoutExceptions, true)) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression('/<style\b|\bstyle\s*=|(?:font-awesome|select2).*\.css|\bgp-[a-z]/i', file_get_contents($file->getPathname()), $file->getPathname());
        }
        $this->assertStringStartsWith(
            "@tailwind base;\n@tailwind components;\n@tailwind utilities;\n",
            file_get_contents(resource_path('css/app.css')),
        );
    }

    public function test_reset_email_inlines_compiled_tailwind_and_keeps_action_link(): void
    {
        $user = new User(['name' => 'Uji Tailwind', 'email' => 'tailwind@example.test']);
        $html = (string) (new ResetPasswordNotification('test-token'))->toMail($user)->render();
        $document = new \DOMDocument;
        @$document->loadHTML($html);
        $xpath = new \DOMXPath($document);
        $button = $xpath->query('//a[contains(text(), "Reset Password")]')->item(0);
        $this->assertNotNull($button);
        $this->assertStringContainsString('test-token', $button->getAttribute('href'));
        $normalizedButtonStyle = preg_replace('/\s+/', '', $button->getAttribute('style'));
        $this->assertStringContainsString('padding:14px32px', $normalizedButtonStyle);
        $this->assertMatchesRegularExpression('/color:\s*(?:#fff(?:fff)?|white)\s*(?:;|$)/i', $button->getAttribute('style'));
        $this->assertStringContainsString('background-color:#f3f4f6', preg_replace('/\s+/', '', $document->getElementsByTagName('body')->item(0)->getAttribute('style')));
    }

    public function test_local_icons_preserve_dynamic_color_and_spin_without_font_css(): void
    {
        $html = Blade::render('<x-icon class="fa-solid fa-spinner fa-spin text-primary-600" />');
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringContainsString('<path d=', $html);
        $this->assertStringContainsString('motion-safe:animate-spin', $html);
        $this->assertStringContainsString('text-primary-600', $html);
        $this->assertStringNotContainsString('fa-solid', $html);
    }
}
