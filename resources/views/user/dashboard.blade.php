@extends('layouts.app')

@section('title', 'My account')

@section('body')
    <div class="shell page">
        <div class="page-heading page-heading-row">
            <div>
                <h1>My account</h1>
                <p>Manage your profile and track your donations.</p>
            </div>
            <a href="{{ route('campaigns.index') }}" class="button">Explore campaigns <span aria-hidden="true">↗</span></a>
        </div>
        <x-notice />

        <div class="dashboard-grid">
            <section class="panel table-panel">
                <div class="panel-heading">
                    <div>
                        <h2>Donation history</h2>
                        <p>Completed donations in BDT</p>
                    </div>
                    <strong class="panel-total">৳{{ number_format((float) $totalDonated, 2) }}</strong>
                </div>

                <form class="history-filter" action="{{ route('dashboard') }}" method="get">
                    <div class="field">
                        <label for="history-status">Payment status</label>
                        <select id="history-status" name="status">
                            <option value="">All statuses</option>
                            @foreach ($statuses as $option)
                                <option value="{{ $option }}" @selected($status === $option)>{{ Str::headline($option) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button class="button button-outline" type="submit">Filter</button>
                </form>
                @if ($supports->isNotEmpty())
                    <div class="table-scroll" tabindex="0" role="region" aria-label="Donation history">
                        <table>
                            <thead><tr><th scope="col">Campaign</th><th scope="col">Amount</th><th scope="col">Status</th><th scope="col">Receipt</th></tr></thead>
                            <tbody>
                                @foreach ($supports as $support)
                                    <tr>
                                        <td>
                                            @if ($support->campaign->archived_at)
                                                <strong>{{ $support->campaign->title }}</strong>
                                            @else
                                                <a href="{{ route('campaigns.show', $support->campaign) }}">{{ $support->campaign->title }}</a>
                                            @endif
                                            <small>{{ $support->supported_at->copy()->timezone(config('app.display_timezone'))->format('d M Y') }}</small>
                                        </td>
                                        <td class="nowrap">{{ $support->currency }} {{ number_format((float) $support->amount, 2) }}</td>
                                        <td>
                                            <x-status :value="$support->status" />
                                            @if ($support->isSandbox())
                                                <small>bKash Sandbox</small>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($support->status === 'completed')
                                                <a href="{{ route('dashboard.donations.receipt', $support->tran_id) }}">View receipt<span class="visually-hidden"> for {{ $support->tran_id }}</span></a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <x-pagination :paginator="$supports" />
                @else
                    <p class="empty-state">{{ $status ? 'No donations match this status.' : 'You haven’t made any donations yet.' }}</p>
                @endif
            </section>

            <section class="panel profile-panel">
                <h2>Profile</h2>
                <form class="stack" action="{{ route('dashboard.update') }}" method="post">
                    @csrf
                    <div class="field">
                        <label for="name">Full name</label>
                        <input id="name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required>
                    </div>
                    <div class="field">
                        <label for="email">Email address</label>
                        <input id="email" type="email" value="{{ $user->email }}" readonly>
                    </div>
                    <div class="field">
                        <label for="contact">Phone</label>
                        <input id="contact" name="contact" type="tel" autocomplete="tel" maxlength="20" value="{{ old('contact', $user->contact) }}">
                    </div>
                    <div class="field">
                        <label for="address">Address</label>
                        <input id="address" name="address" autocomplete="street-address" maxlength="255" value="{{ old('address', $user->address) }}">
                    </div>
                    <button class="button button-full" type="submit">Save profile</button>
                    <a class="text-link" href="{{ route('password.change') }}">Change password</a>
                </form>
            </section>
        </div>
    </div>
@endsection
