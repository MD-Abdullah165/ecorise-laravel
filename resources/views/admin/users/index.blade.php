@extends('layouts.admin')

@section('title', 'Manage users')

@section('admin-content')
    <div class="page-heading">
        <h1>Manage users</h1>
        <p>Activate new accounts or suspend access for existing members.</p>
    </div>
    <x-notice />

    <form class="search" action="{{ route('admin.users.index') }}" method="get" role="search">
        <label for="user-search" class="visually-hidden">Search members by name or email</label>
        <input id="user-search" name="search" type="search" value="{{ $search }}" maxlength="150" placeholder="Search by name or email">
        <button class="button button-outline" type="submit">Search</button>
        @if ($search !== '')
            <a class="text-link" href="{{ route('admin.users.index') }}">Clear</a>
        @endif
    </form>

    <section class="panel table-panel" aria-label="Member accounts">
        @if ($users->isNotEmpty())
            <div class="table-scroll" tabindex="0" role="region" aria-label="Member accounts">
                <table>
                    <thead><tr><th scope="col">Member</th><th scope="col">Status</th><th scope="col">Donated (BDT)</th><th scope="col">Action</th></tr></thead>
                    <tbody>
                        @foreach ($users as $user)
                            <tr>
                                <td><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></td>
                                <td><x-status :value="$user->user_status" /></td>
                                <td>৳{{ number_format((float) $user->total_donated, 2) }}</td>
                                <td>
                                    <form method="post" action="{{ route('admin.users.status', $user) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $user->isActive() ? 'inactive' : 'active' }}">
                                        <button class="button button-small {{ $user->isActive() ? 'button-outline' : '' }}" type="submit">
                                            {{ $user->isActive() ? 'Suspend' : 'Activate' }}
                                            <span class="visually-hidden">{{ $user->name }}</span>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <p class="empty-state">No member accounts found.</p>
        @endif
        <x-pagination :paginator="$users" />
    </section>
@endsection
