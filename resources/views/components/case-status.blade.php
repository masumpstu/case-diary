@props(['status'])
@php $map = ['running' => 'badge-blue', 'won' => 'badge-green', 'lost' => 'badge-red', 'disposed' => 'badge-gray', 'order' => 'badge-purple']; @endphp
<span class="{{ $map[$status] ?? 'badge-gray' }}">{{ __(\App\Models\LegalCase::STATUSES[$status] ?? $status) }}</span>
