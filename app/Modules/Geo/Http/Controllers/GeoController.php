<?php

declare(strict_types=1);

namespace App\Modules\Geo\Http\Controllers;

use App\Modules\Geo\Http\Requests\GeoCityRequest;
use App\Modules\Geo\Queries\GeoQueries;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The two public geo endpoints (S06 4.4/4.5): read-only reference
 * data in the S04 remote-options contract {items:[{value,label,
 * hint}]}, publicly cached for a day with ETag/304 and served
 * without session middleware — no cookie is ever set.
 */
final class GeoController
{
    private const CACHE_CONTROL = 'public, max-age=86400, stale-while-revalidate=604800';

    public function __construct(private readonly GeoQueries $geo)
    {}

    /**
     * GET /geo/provinces — every active province.
     */
    public function provinces(Request $request): JsonResponse|Response
    {
        $items = array_map(
            static fn (array $province): array => [
                'value' => (string) $province['id'],
                'label' => $province['name'],
                'hint' => null,
            ],
            $this->geo->provinces(),
        );

        $etag = 'W/"'.$this->geo->version().'-provinces"';

        if ($this->matchesEtag($request, $etag)) {
            return response()->noContent(304)->withHeaders($this->headers($etag));
        }

        return response()
            ->json(['items' => $items])
            ->withHeaders($this->headers($etag));
    }

    /**
     * GET /geo/cities?province_id=&q= — active cities of one
     * province, optional normalized search.
     */
    public function cities(GeoCityRequest $request): JsonResponse|Response
    {
        $provinceId = (int) $request->validated('province_id');
        $q = $request->validated('q');

        $items = array_map(
            static fn (array $city): array => [
                'value' => (string) $city['id'],
                'label' => $city['name'],
                'hint' => $city['hint'],
            ],
            $this->geo->cities($provinceId, is_string($q) ? $q : null),
        );

        $etagKey = "cities:{$provinceId}".(is_string($q) && $q !== '' ? ':'.md5($q) : '');
        $etag = 'W/"'.$this->geo->version().'-'.$etagKey.'"';

        if ($this->matchesEtag($request, $etag)) {
            return response()->noContent(304)->withHeaders($this->headers($etag));
        }

        return response()
            ->json(['items' => $items])
            ->withHeaders($this->headers($etag));
    }

    /**
     * @return array<string, string>
     */
    private function headers(string $etag): array
    {
        return [
            'Cache-Control' => self::CACHE_CONTROL,
            'ETag' => $etag,
        ];
    }

    private function matchesEtag(Request $request, string $etag): bool
    {
        return in_array($etag, $request->getETags(), true);
    }
}
