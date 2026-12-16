@props(['ok' => null, 'err' => null])

@if ($ok)
    <div class="mb-4 rounded-md border border-green-200 bg-green-50 px-4 py-2.5 text-sm text-green-800" role="status">{{ $ok }}</div>
@endif
@if ($err)
    <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-800" role="alert">{{ $err }}</div>
@endif
