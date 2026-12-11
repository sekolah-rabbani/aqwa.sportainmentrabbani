@extends('layouts.app')

@section('title', 'AQWA Gym & Fitness Center — Ujung Berung, Bandung')

@section('content')
    @include('partials.hero')
    @include('partials.hours')
    @include('partials.facilities')
    @include('partials.schedule')
    @include('partials.pricing')
    @include('partials.programs')
    @include('partials.faq')
    @include('partials.cta')
@endsection
