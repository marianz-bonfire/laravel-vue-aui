<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <title>{{ config('app.name') }}@hasSection('title') - @yield('title')@endif</title>
        @include('partials.app-context')
    </head>
    <body>
        <va-app id="app" v-cloak
            :desktop-sidebar-width="@yield('sidebar-width', 'config.desktopSidebarWidth')"
            :desktop-minibar-width="@yield('minibar-width', 'config.desktopMinibarWidth')"
            :desktop-topbar-height="config.desktopTopbarHeight"
            :mobile-sidebar-width="config.mobileSidebarWidth"
            :mobile-minibar-width="config.mobileMinibarWidth"
            :mobile-topbar-height="config.mobileTopbarHeight"
            :sidebar-priority="config.sidebarPriority"
            :minibar-priority="config.minibarPriority"
            :topbar-priority="config.topbarPriority"
            :topbar-padded="config.topbarPadded"
            :reverse="config.reverse"
            :split="config.split"
            :rtl="config.rtl">

            @section('chrome')
                <top-bar></top-bar>
                <mini-bar></mini-bar>
                <side-bar :groups="sidebarGroups"></side-bar>
            @show

            @yield('content')

            <va-aside :placement="config.asidePlacement" :width="config.asideWidth" ref="rightAside">
                <side-content></side-content>
            </va-aside>

            <form ref="logoutForm" method="POST" action="{{ route('logout') }}" style="display:none">
                @csrf
            </form>
        </va-app>
    </body>
</html>
