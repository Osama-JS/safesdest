@php
    $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', __('Payment Failed'))

@section('content')

    <div class="text-center mt-10">
        <h1 class="text-red-600 text-2xl font-bold">❌ {{ __('Payment failed') }}</h1>
        <p class="mt-4">{{ __('Sorry, we could not complete the transaction. Please try again.') }}</p>
        @if ($errors->has('msg'))
            <div class="mt-6 alert alert-danger text-center font-semibold">
                {{ $errors->first('msg') }}
            </div>
        @endif

        <a href="/" class="mt-4 inline-block text-blue-600 underline">{{ __('Back to Home') }}</a>
    </div>
@endsection
