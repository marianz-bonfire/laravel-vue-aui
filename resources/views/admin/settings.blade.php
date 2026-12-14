@extends('layouts.master')
@section('title', __('label.admin_settings'))

@section('content')
    <admin-settings section="{{ $section }}"></admin-settings>
@endsection