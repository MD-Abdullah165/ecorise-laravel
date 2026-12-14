@extends('layouts.app')

@section('body')
    <div class="shell form-page">
        <section class="panel form-panel">
            <div class="page-heading">
                <h1>@yield('form-heading')</h1>
                @hasSection('form-intro')
                    <p>@yield('form-intro')</p>
                @endif
            </div>
            <x-notice />
            @yield('form-content')
        </section>
    </div>
@endsection
