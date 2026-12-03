@switch($status)
    @case('completed')<span class="badge live">Delivered</span>@break
    @case('failed')<span class="badge off" title="Credits were refunded">Failed · refunded</span>@break
    @default<span class="badge warn">Sending</span>
@endswitch
