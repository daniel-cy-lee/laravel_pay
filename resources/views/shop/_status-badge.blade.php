@php($color = ['pending' => 'warning', 'paid' => 'success', 'shipped' => 'info', 'completed' => 'primary', 'cancelled' => 'secondary', 'refunded' => 'dark', 'failed' => 'danger'][$status] ?? 'light')
<span class="badge bg-{{ $color }} {{ in_array($status, ['pending', 'shipped']) ? 'text-dark' : '' }}">{{ $label }}</span>
