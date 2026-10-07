@if (session('success'))
    <div class="flash success" role="status">{{ session('success') }}</div>
@endif

@if ($errors->any())
    <div class="flash error" role="alert">{{ $errors->first() }}</div>
@endif
