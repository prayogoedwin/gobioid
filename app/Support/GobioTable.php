<?php

namespace App\Support;

final class GobioTable
{
    /**
     * @param  list<array{type: string, label: string, url?: string, method?: string, confirm?: string, class?: string}>  $buttons
     */
    public static function actions(array $buttons): string
    {
        if ($buttons === []) {
            return '<span class="text-ink-300">—</span>';
        }

        $html = '<div class="dt-actions">';

        foreach ($buttons as $button) {
            $label = e($button['label']);
            $class = e($button['class'] ?? 'dt-btn');

            if (($button['type'] ?? 'link') === 'form') {
                $method = strtoupper($button['method'] ?? 'POST');
                $spoof = in_array($method, ['PUT', 'PATCH', 'DELETE'], true) ? method_field($method)->toHtml() : '';
                $confirm = isset($button['confirm'])
                    ? ' onsubmit="return confirm('.e(json_encode($button['confirm']), ENT_QUOTES).')"'
                    : '';

                $html .= '<form method="POST" action="'.e($button['url'] ?? '#').'" class="inline"'.$confirm.'>'
                    .csrf_field()->toHtml()
                    .$spoof
                    .'<button type="submit" class="'.$class.'">'.$label.'</button></form>';

                continue;
            }

            $html .= '<a href="'.e($button['url'] ?? '#').'" class="'.$class.'">'.$label.'</a>';
        }

        return $html.'</div>';
    }
}
