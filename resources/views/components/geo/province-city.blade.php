@props([
    'provinceName' => 'province_id',
    'cityName' => 'city_id',
    'provinceValue' => null,
    'cityValue' => null,
    'required' => false,
    'disabled' => false,
])

@php
    // Province→city picker (S06 4.6): provinces render server-side
    // (about 31 options, no fetch); cities load remotely from
    // /geo/cities in the ui.select dependent mode. On edit pages the
    // city trigger shows its GeoLabel instantly via selected-label,
    // without waiting for the fetch.

    $provinceOptions = array_map(
        static fn (array $province): array => [
            'value' => (string) $province['id'],
            'label' => $province['name'],
            'hint' => null,
        ],
        app(App\Modules\Geo\Queries\GeoQueries::class)->provinces(),
    );

    // The ui.select blade computes the same id from the name.
    $provinceSelector = '#'.str_replace(['[', ']'], '-', $provinceName).'-select';

    $citySelectedLabel = null;
    if ($cityValue !== null && $cityValue !== '') {
        $citySelectedLabel = App\Modules\Geo\Support\GeoLabel::format(
            $provinceValue !== null && $provinceValue !== '' ? (int) $provinceValue : null,
            (int) $cityValue,
        );
    }

    $errors = view()->shared('errors');
    $provinceError = $errors instanceof Illuminate\Support\ViewErrorBag ? ($errors->first($provinceName) ?: null) : null;
    $cityError = $errors instanceof Illuminate\Support\ViewErrorBag ? ($errors->first($cityName) ?: null) : null;
@endphp

<div class="grid gap-x-4 gap-y-5 sm:grid-cols-2">
    <x-ui.field :label="__('geo.province.label')" :name="$provinceName" :required="$required" :error="$provinceError">
        <x-ui.select
            :name="$provinceName"
            :value="$provinceValue"
            :options="$provinceOptions"
            :placeholder="__('geo.province.placeholder')"
            searchable="true"
            :required="$required"
            :disabled="$disabled"
        />
    </x-ui.field>

    <x-ui.field :label="__('geo.city.label')" :name="$cityName" :required="$required" :error="$cityError">
        <x-ui.select
            :name="$cityName"
            :value="$cityValue"
            source="/geo/cities"
            param="province_id"
            :dependsOn="$provinceSelector"
            :placeholder="__('geo.city.placeholder')"
            :selectedLabel="$citySelectedLabel"
            :required="$required"
            :disabled="$disabled"
        />
    </x-ui.field>
</div>
