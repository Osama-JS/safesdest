@php
    $configData = Helper::appClasses();
@endphp

@extends('layouts/layoutMaster')

@section('title', __('Choose Payment Method'))

@section('content')

    <div class="container">
        <h2>{{ __('Choose Payment Method') }}</h2>
        <form action="{{ route('payment.initiate') }}" method="POST">
            @csrf
            <label for="amount">{{ __('Amount:') }}</label>
            <input type="number" name="amount" required>

            <button type="submit">{{ __('Complete Payment') }}</button>
        </form>
    </div>
@endsection
