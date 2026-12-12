@props(['status'])
<span class="badge {{ ['active' => 'badge-green', 'trial' => 'badge-blue', 'suspended' => 'badge-red', 'expired' => 'badge-amber', 'approved' => 'badge-green', 'rejected' => 'badge-red', 'pending' => 'badge-amber'][$status] ?? 'badge-gray' }}">{{ __(ucfirst($status)) }}</span>
