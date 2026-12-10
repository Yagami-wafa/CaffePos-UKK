@extends('layouts.storefront')

@section('content')
    @include('storefront.partials.home')
    @include('storefront.partials.menu')
    @include('storefront.partials.cart')
    @include('storefront.partials.payment')
    @include('storefront.partials.name')
    @include('storefront.partials.orders')
    @include('storefront.partials.waiting')
    @include('storefront.partials.profile')
@endsection