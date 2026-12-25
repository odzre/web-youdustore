@php
    $fails = [];
    try {
        $data = json_decode($getRecord()->df_message, true);
        if (is_array($data)) {
            $fails = $data;
        } elseif (!empty($getRecord()->ref_id)) {
            $fails[] = [
                'ref_id' => $getRecord()->ref_id,
                'message' => $getRecord()->df_message,
                'time' => $getRecord()->updated_at?->format('Y-m-d H:i:s'),
            ];
        }
    } catch (\Throwable $e) {
        $fails = [];
    }
@endphp

@if(!empty($fails))
    <div class="space-y-1">
        @foreach($fails as $fail)
            <div class="px-2 py-1 rounded bg-red-100 text-red-700 text-xs">
                <strong>{{ $fail['ref_id'] ?? '-' }}</strong> — {{ $fail['message'] ?? '-' }}
                <span class="text-gray-500">({{ $fail['time'] ?? '' }})</span>
            </div>
        @endforeach
    </div>
@else
    <span class="text-gray-400 text-xs">Tidak ada ref gagal</span>
@endif
