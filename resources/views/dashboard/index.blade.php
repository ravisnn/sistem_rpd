@extends('layouts.app')

@section('title', 'Dashboard | Sistem RPD')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/chart.js" defer></script>
@endpush

@section('content')
    @include('dashboard.partials.content')
@endsection
