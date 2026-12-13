@php
    $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', __('Payment Successful'))

@section('content')

    <div class="text-center mt-10">
        <h1 class="text-green-600 text-2xl font-bold">✅ {{ __('Payment completed successfully!') }}</h1>
        <p class="mt-4">{{ __('Thank you, the operation has been completed successfully.') }}</p>
        <a href="/" class="mt-4 inline-block text-blue-600 underline">{{ __('Back to Home') }}</a>
    </div>
@endsection
