@extends('layouts.error')

@section('title', __('errors.pages.503.title'))

@section('error_content')
    <x-ui.empty-state illustration="alert" :title="__('errors.pages.503.title')" :body="__('errors.pages.503.body')">
        <x-slot:action>
            <x-ui.button href="{{ url()->current() }}">{{ __('ui.form.retry') }}</x-ui.button>
        </x-slot:action>
    </x-ui.empty-state>
@endsection
