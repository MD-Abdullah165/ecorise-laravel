@extends('layouts.app')

@section('body')
    <div class="shell page admin-page">
        <nav class="section-nav" aria-label="Administration">
            <a href="{{ route('admin.home') }}" @if(request()->routeIs('admin.home')) aria-current="page" @endif>Overview</a>
            <a href="{{ route('admin.campaigns.index') }}" @if(request()->routeIs('admin.campaigns.*')) aria-current="page" @endif>Manage campaigns</a>
            <a href="{{ route('admin.donations.index') }}" @if(request()->routeIs('admin.donations.*')) aria-current="page" @endif>Donations</a>
            <a href="{{ route('admin.reports.index') }}" @if(request()->routeIs('admin.reports.*')) aria-current="page" @endif>Reports</a>
            <a href="{{ route('admin.users.index') }}" @if(request()->routeIs('admin.users.*')) aria-current="page" @endif>Manage users</a>
        </nav>

        @yield('admin-content')
    </div>
@endsection
