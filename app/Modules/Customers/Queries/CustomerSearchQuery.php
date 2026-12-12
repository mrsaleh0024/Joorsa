<?php

declare(strict_types=1);

namespace App\Modules\Customers\Queries;

use App\Modules\Customers\Models\Customer;
use App\Modules\Support\Persian\Normalizer;
use App\Modules\Support\Tenancy\ShopContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * The fuzzy customer search (S09 4.4): normalized input of at least
 * two characters, at most search_limit rows and NO pagination — a
 * bigger result set answers "refine your search". The text arm
 * matches search_text with ILIKE plus trigram similarity (the
 * threshold is set inside the query's transaction only); the digit
 * arm depends on the role — with customers.view_phone partial
 * phone matches, WITHOUT it only a complete 11-digit number, so
 * nobody can digit-by-digit fish numbers out of the result set.
 * Ordering: exact phone, search_text prefix, similarity, newest.
 */
final class CustomerSearchQuery
{
    public function __construct(private readonly ShopContext $context) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array{customers: Collection<int, Customer>, truncated: bool}
     */
    public function search(int $shopId, string $query, array $filters = []): array
    {
        $normalized = Normalizer::normalizeText($query);

        if (mb_strlen($normalized) < 2) {
            return ['customers' => new Collection, 'truncated' => false];
        }

        $limit = (int) config('joorsa.customers.search_limit');

        /** @var Collection<int, Customer> $customers */
        $customers = $this->context->bypass(
            'lookup: customer search',
            fn () => DB::transaction(function () use ($shopId, $normalized, $limit, $filters) {
                // The similarity threshold applies to this
                // transaction only — never globally.
                DB::selectOne(
                    'select set_config(\'pg_trgm.similarity_threshold\', ?, true)',
                    [(string) config('joorsa.customers.similarity_threshold')],
                );

                // Rows print the city name; strict mode forbids lazy
                // loading, so it rides along.
                $query = Customer::query()
                    ->with('city:id,name')
                    ->where('shop_id', $shopId);

                $this->applyArms($query, $normalized);
                $this->applyFilters($query, $filters);

                [$orderSql, $orderBindings] = $this->ordering($normalized);

                return $query
                    ->orderByRaw($orderSql, $orderBindings)
                    ->limit($limit + 1)
                    ->get();
            }),
        );

        $truncated = $customers->count() > $limit;

        return ['customers' => $customers->take($limit)->values(), 'truncated' => $truncated];
    }

    /**
     * The text arm, the digit arm, or the digit dead end.
     */
    /**
     * @param  Builder<Customer>  $query
     */
    private function applyArms(Builder $query, string $normalized): void
    {
        if (! preg_match('/^[0-9]+$/', $normalized) === true || strlen($normalized) < 3) {
            // Text search: substring plus word similarity — the
            // query is short and search_text is long, so plain
            // similarity() would drown; word_similarity measures
            // the best matching stretch.
            $query->where(function ($text) use ($normalized): void {
                $like = $this->escapeLike($normalized);

                $threshold = (string) config('joorsa.customers.similarity_threshold');

                $text->where('search_text', 'ILIKE', '%'.$like.'%')
                    ->orWhereRaw('word_similarity(?, search_text) >= '.$threshold, [$normalized]);
            });

            return;
        }

        if (Gate::allows('customers.view_phone')) {
            $query->where(function ($phones) use ($normalized): void {
                $like = $this->escapeLike($normalized);

                $phones->where('phone', 'LIKE', '%'.$like.'%')
                    ->orWhere('recipient_phone', 'LIKE', '%'.$like.'%');
            });

            return;
        }

        // Without phone visibility: partial digits match nothing —
        // only a complete number answers, one exact row.
        $query->where(function ($phones) use ($normalized): void {
            if (strlen($normalized) === 11) {
                $phones->where('phone', $normalized);
            } else {
                $phones->whereRaw('false');
            }
        });
    }

    /**
     * ILIKE wildcards in the input are literals for us.
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    /**
     * @param  Builder<Customer>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters): void
    {
        $status = (string) ($filters['status'] ?? 'all');

        // Search respects the archived filter pair: "all" excludes
        // archived rows; only the "archived" chip shows them.
        $query->when(
            $status === 'archived',
            fn ($q) => $q->whereNotNull('archived_at'),
            fn ($q) => $q->whereNull('archived_at'),
        );

        match ($status) {
            'dnc' => $query->where('contact_status', 'do_not_contact'),
            'consent' => $query->where('marketing_consent', true),
            'suspect' => $query->whereNotNull('phone_suspect_at'),
            default => null,
        };

        if (! empty($filters['tags'])) {
            $tags = array_values((array) $filters['tags']);
            $placeholders = implode(',', array_fill(0, count($tags), '?'));

            // jsonb_exists_any is the function form of ?| — the
            // operator itself collides with PDO placeholders.
            $query->whereRaw("jsonb_exists_any(tags, array[{$placeholders}])", $tags);
        }

        if (! empty($filters['province_id'])) {
            $query->where('province_id', (int) $filters['province_id']);
        }

        if (! empty($filters['city_id'])) {
            $query->where('city_id', (int) $filters['city_id']);
        }
    }

    /**
     * @return array{0: string, 1: array<int, string>}
     */
    private function ordering(string $normalized): array
    {
        if (preg_match('/^[0-9]+$/', $normalized) === 1 && strlen($normalized) === 11) {
            // An exact phone match wins over everything.
            return ['phone = ? desc, created_at desc, id desc', [$normalized]];
        }

        return [
            'search_text ILIKE ? desc, word_similarity(?, search_text) desc, created_at desc, id desc',
            [$normalized, $normalized],
        ];
    }
}
