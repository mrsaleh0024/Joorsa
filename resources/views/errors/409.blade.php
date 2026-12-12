@extends('layouts.error')

@section('title', __('errors.pages.409.title'))

@section('error_content')
    <x-ui.empty-state illustration="search" :title="__('errors.pages.409.title')" :body="__('errors.pages.409.body')">
        <x-slot:action>
            <x-ui.button variant="secondary" href="/" data-back-link>{{ __('ui.action.home') }}</x-ui.button>
        </x-slot:action>
    </x-ui.empty-state>
@endsection
