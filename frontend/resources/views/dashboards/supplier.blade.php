@extends('layouts.app')

@section('title', 'Supplier')
@section('heading', 'Supplier desk')

@section('content')
    <p class="lede">{{ $navigation['summary'] }}</p>
    @include('dashboards.partials.summary')
    @include('dashboards.partials.modules')
@endsection
