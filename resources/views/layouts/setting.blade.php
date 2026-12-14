{{-- Settings pages: same shell as the main layout, but with the settings top bar and no minibar/sidebar. --}}
@extends('layouts.master')

@section('sidebar-width', '0')
@section('minibar-width', '0')

@section('chrome')
    <settings-top-bar></settings-top-bar>
@endsection
