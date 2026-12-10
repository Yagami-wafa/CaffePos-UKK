@props(['order'])
<span class="{{ match ($order->stage()) {
    \App\Models\Order::STAGE_COMPLETED => 'badge-success',
    \App\Models\Order::STAGE_PREPARING => 'badge-info',
    default => 'badge-danger',
} }}">
    @if ($order->stage() === \App\Models\Order::STAGE_COMPLETED)
        <span aria-hidden="true">✓</span>
    @elseif ($order->stage() === \App\Models\Order::STAGE_PREPARING)
        <span aria-hidden="true">◐</span>
    @else
        <span aria-hidden="true">!</span>
    @endif
    {{ $order->stageLabel() }}
</span>