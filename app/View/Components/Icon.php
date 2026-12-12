<?php

declare(strict_types=1);

namespace App\View\Components;

use DOMDocument;
use DOMElement;
use Illuminate\Support\Facades\Log;
use Illuminate\View\Component;
use RuntimeException;

/**
 * Inline SVG icon from resources/icons (Lucide, ISC license).
 *
 * Usage: <x-icon name="pencil" size="20" class="text-ink" flip />
 *
 * - stroke="currentColor" and stroke-width 1.75 (docs/01 section 5)
 * - aria-hidden + focusable=false: icons are always decorative
 * - flip mirrors directional icons in RTL (rtl:-scale-x-100)
 * - the SVG file is read once per request (static memo)
 *
 * N20 note: render() returns a Blade string, never raw markup through
 * {!! !!}. The icon body comes from the pinned lucide-static package
 * inside the repo and passes through a sanitizer that drops <script>
 * elements and on* attributes before it is embedded.
 */
final class Icon extends Component
{
    /** @var array<string, string> raw icon SVG per name, per request */
    private static array $cache = [];

    public function __construct(
        public string $name,
        public int|string $size = 20,
        public bool $flip = false,
    ) {}

    /**
     * Render as a Blade string so the attribute bag is available through
     * $attributes->merge() (class, data-*, … all pass through).
     */
    public function render(): string
    {
        $empty = '<svg xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false"></svg>';

        $svg = $this->loadSvg();

        if ($svg === '') {
            return $empty;
        }

        $document = new DOMDocument;

        if ($document->loadXML($svg) === false) {
            throw new RuntimeException("Icon [{$this->name}] is not valid XML.");
        }

        $root = $document->documentElement;

        if (! $root instanceof DOMElement) {
            throw new RuntimeException("Icon [{$this->name}] has no root element.");
        }

        $this->sanitize($root);

        $body = '';

        foreach ($root->childNodes as $child) {
            $body .= $document->saveXML($child);
        }

        $classes = [$root->getAttribute('class')];

        if ($this->flip) {
            $classes[] = 'rtl:-scale-x-100';
        }

        $mergedClass = trim(implode(' ', array_filter($classes)));

        return str_replace(
            ['%SIZE%', '%CLASS%', '%BODY%'],
            [(string) $this->size, $mergedClass, $body],
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="%SIZE%" height="%SIZE%"'
            .' fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round"'
            .' stroke-linejoin="round" aria-hidden="true" focusable="false"'
            .' {{ $attributes->merge([\'class\' => \'%CLASS%\']) }}>%BODY%</svg>',
        );
    }

    /**
     * Raw icon content from the static cache (one disk read per request).
     * Empty string when the icon is missing in production.
     */
    private function loadSvg(): string
    {
        if (preg_match('/^[a-z0-9-]+$/', $this->name) !== 1) {
            throw new RuntimeException("Invalid icon name [{$this->name}].");
        }

        if (array_key_exists($this->name, self::$cache)) {
            return self::$cache[$this->name];
        }

        $path = resource_path("icons/{$this->name}.svg");

        if (! is_file($path)) {
            if (app()->isLocal()) {
                throw new RuntimeException("Icon [{$this->name}] not found in resources/icons; run npm run build:icons.");
            }

            Log::error('Icon not found', ['icon' => $this->name]);

            return self::$cache[$this->name] = '';
        }

        return self::$cache[$this->name] = (string) file_get_contents($path);
    }

    /**
     * Defense in depth: drop <script> elements and on* attributes.
     */
    private function sanitize(DOMElement $root): void
    {
        foreach (iterator_to_array($root->getElementsByTagName('script')) as $script) {
            $script->parentNode?->removeChild($script);
        }

        /** @var DOMElement $element */
        foreach ($root->getElementsByTagName('*') as $element) {
            foreach (iterator_to_array($element->attributes ?? []) as $attribute) {
                if (str_starts_with($attribute->nodeName, 'on')) {
                    $element->removeAttribute($attribute->nodeName);
                }
            }
        }
    }
}
