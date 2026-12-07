<?php

declare(strict_types=1);

namespace App\Modules\Support\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Local-only fake option sources (S04 contract 3.1) backing the
 * province→city select demos in the style guide. They answer with the
 * exact remote-options contract later sections (S06) must honor:
 *
 *   GET {source}?{param}={parentValue}&q={text}  ->  { items: [...] }
 *
 * Nothing here touches the database; production code never calls it.
 */
final class FakeOptionsController
{
    /**
     * Five sample provinces (the "parent" list).
     *
     * @return array<int, array{value: string, label: string, hint: string|null}>
     */
    private function provinceList(): array
    {
        return [
            ['value' => '1', 'label' => 'تهران', 'hint' => null],
            ['value' => '2', 'label' => 'اصفهان', 'hint' => null],
            ['value' => '3', 'label' => 'فارس', 'hint' => null],
            ['value' => '4', 'label' => 'خراسان رضوی', 'hint' => null],
            ['value' => '5', 'label' => 'گیلان', 'hint' => null],
        ];
    }

    /**
     * Sample cities per province; Tehran carries enough entries to
     * exercise the searchable (> 8) path.
     *
     * @return array<int, array<int, array{value: string, label: string, hint: string|null}>>
     */
    private function cityList(): array
    {
        return [
            '1' => [
                ['value' => '101', 'label' => 'تهران', 'hint' => 'مرکز استان'],
                ['value' => '102', 'label' => 'کرج', 'hint' => null],
                ['value' => '103', 'label' => 'شهریار', 'hint' => null],
                ['value' => '104', 'label' => 'اسلامشهر', 'hint' => null],
                ['value' => '105', 'label' => 'ری', 'hint' => null],
                ['value' => '106', 'label' => 'پاکدشت', 'hint' => null],
                ['value' => '107', 'label' => 'ورامین', 'hint' => null],
                ['value' => '108', 'label' => 'قدس', 'hint' => null],
                ['value' => '109', 'label' => 'ملارد', 'hint' => null],
                ['value' => '110', 'label' => 'بهارستان', 'hint' => null],
                ['value' => '111', 'label' => 'پرند', 'hint' => null],
                ['value' => '112', 'label' => 'پیشوا', 'hint' => null],
            ],
            '2' => [
                ['value' => '201', 'label' => 'اصفهان', 'hint' => 'مرکز استان'],
                ['value' => '202', 'label' => 'کاشان', 'hint' => null],
                ['value' => '203', 'label' => 'خمینی‌شهر', 'hint' => null],
                ['value' => '204', 'label' => 'نجف‌آباد', 'hint' => null],
                ['value' => '205', 'label' => 'شهرضا', 'hint' => null],
            ],
            '3' => [
                ['value' => '301', 'label' => 'شیراز', 'hint' => 'مرکز استان'],
                ['value' => '302', 'label' => 'مرودشت', 'hint' => null],
                ['value' => '303', 'label' => 'جهرم', 'hint' => null],
                ['value' => '304', 'label' => 'لار', 'hint' => null],
            ],
            '4' => [
                ['value' => '401', 'label' => 'مشهد', 'hint' => 'مرکز استان'],
                ['value' => '402', 'label' => 'نیشابور', 'hint' => null],
                ['value' => '403', 'label' => 'سبزوار', 'hint' => null],
            ],
            '5' => [
                ['value' => '501', 'label' => 'رشت', 'hint' => 'مرکز استان'],
                ['value' => '502', 'label' => 'بندر انزلی', 'hint' => null],
            ],
        ];
    }

    public function provinces(Request $request): JsonResponse
    {
        if ($request->query('fail') === '1') {
            return response()->json(['error' => [
                'code' => 'SERVER_ERROR',
                'message' => __('errors.SERVER_ERROR', ['error_id' => 'FAKE-0001']),
                'fields' => (object) [],
                'error_id' => 'FAKE-0001',
            ]], 500);
        }

        if ($request->query('slow') === '1') {
            usleep(1_500_000);
        }

        // Public data, no PII: the browser may cache it privately.
        return response()->json(['items' => $this->provinceList()])
            ->header('Cache-Control', 'private, max-age=3600');
    }

    public function cities(Request $request): JsonResponse
    {
        if ($request->query('fail') === '1') {
            return response()->json(['error' => [
                'code' => 'SERVER_ERROR',
                'message' => __('errors.SERVER_ERROR', ['error_id' => 'FAKE-0002']),
                'fields' => (object) [],
                'error_id' => 'FAKE-0002',
            ]], 500);
        }

        if ($request->query('slow') === '1') {
            usleep(1_500_000);
        }

        $province = (string) $request->query('province', '');
        $items = $this->cityList()[$province] ?? [];

        return response()->json(['items' => $items])
            ->header('Cache-Control', 'private, max-age=3600');
    }
}
