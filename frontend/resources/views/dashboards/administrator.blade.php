@extends('layouts.app')

@section('title', 'Administrator')
@section('heading', 'Administration desk')

@section('content')
    <p class="lede">{{ $navigation['summary'] }}</p>
    @include('dashboards.partials.summary')
    @include('dashboards.partials.modules')
@endsection
