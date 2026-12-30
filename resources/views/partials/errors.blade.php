@if ($errors->any())
    <div class="flash flash-error" role="alert">
        <div>
            <strong>Please fix {{ $errors->count() === 1 ? 'this problem' : 'these problems' }}:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
