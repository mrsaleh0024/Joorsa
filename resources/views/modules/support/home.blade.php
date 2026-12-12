@extends('layouts.base')

@section('content')
    <div class="flex min-h-dvh flex-col items-center justify-center px-4 text-center">
        <h1 class="text-2xl font-bold">{{ config('app.name') }}</h1>
        <p class="mt-3">{{ __('ui.app.tagline') }}</p>
    </div>
@endsection
