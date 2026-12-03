@extends('layouts.app')

@section('title', 'AQWA Gym & Fitness Center — Ujung Berung, Bandung')

@section('content')
    @include('partials.hero')
    @include('partials.stats')
    @include('partials.schedule')
    @include('partials.facilities')
    @include('partials.programs')
    @include('partials.promo')
    @include('partials.pricing')
    @include('partials.gallery')
    @include('partials.testimonials')
    @include('partials.faq')
    @include('partials.cta')
@endsection
