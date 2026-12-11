@php
    $reason = $exception?->getMessage() ?? '';
    $badLink = str_contains(strtolower($reason), 'signature');
    $custom = $reason !== '' && ! $badLink && $reason !== 'This action is unauthorized.' && $reason !== 'Forbidden';
@endphp
@include('errors.layout', [
    'code' => 403,
    'title' => $badLink ? 'Tautan ini tidak berlaku.' : 'Akses tidak tersedia.',
    'message' => $badLink
        ? 'Tautannya sudah diubah atau kedaluwarsa. Minta tautan baru ke toko yang mengirimnya.'
        : ($custom ? $reason : 'Akunmu tidak punya izin untuk membuka halaman ini. Minta pemilik usaha mengatur hak aksesmu kalau memang perlu.'),
])
