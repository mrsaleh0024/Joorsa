@extends('layouts.error')

@section('title', __('errors.pages.419.title'))

@section('error_content')
    <x-ui.empty-state illustration="alert" :title="__('errors.pages.419.title')" :body="__('errors.pages.419.body')">
        <x-slot:action>
            <x-ui.button data-error-continue data-load="errorContinue">{{ __('ui.form.continue') }}</x-ui.button>
        </x-slot:action>
    </x-ui.empty-state>
@endsection
