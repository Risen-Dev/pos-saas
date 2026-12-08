<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

class SafeReportHtml
{
    public function clean(string $html): string
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'h2,h3,h4,p,strong,em,ul,ol,li,table,thead,tbody,tr,th,td,br,div,span');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('URI.DisableExternalResources', true);
        $config->set('HTML.ForbiddenElements', ['script', 'style', 'iframe', 'object', 'svg', 'form']);

        $cleanHtml = (new HTMLPurifier($config))->purify($html);

        return $this->wrapTablesInScrollableRegions($cleanHtml);
    }

    private function wrapTablesInScrollableRegions(string $html): string
    {
        $frame = '<div class="data-table-frame" role="region" tabindex="0" aria-label="Tabel laporan AI. Geser horizontal untuk melihat kolom lainnya.">';

        // HTMLPurifier removes custom attributes, so rebuild direct table wrappers
        // before wrapping any remaining table that has no dedicated scroll region.
        $html = preg_replace_callback(
            '~<div>\s*(<table\b[^>]*>.*?</table>)\s*</div>~is',
            fn (array $matches) => $frame.$matches[1].'</div>',
            $html
        ) ?? $html;

        return preg_replace_callback(
            '~<table\b[^>]*>.*?</table>~is',
            fn (array $matches) => $frame.$matches[0].'</div>',
            $html
        ) ?? $html;
    }
}
