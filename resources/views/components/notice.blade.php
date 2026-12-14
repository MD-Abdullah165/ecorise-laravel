@if (session('status'))
    <div class="notice" role="status">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div class="notice notice-error" role="alert">
        @if ($errors->count() === 1)
            {{ $errors->first() }}
        @else
            <ul>
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
