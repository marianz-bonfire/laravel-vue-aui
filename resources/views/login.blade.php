<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <title>{{ config('app.name') }} - Login</title>
    @include('partials.app-context')
</head>
<body class="login">
    <va-app id="app" v-cloak :desktop-minibar-width="0" :desktop-sidebar-width="0" :desktop-topbar-height="0">
        <login></login>
    </va-app>
</body>
</html>
