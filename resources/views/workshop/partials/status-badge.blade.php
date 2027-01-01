<span @class(['badge',
    '!bg-saffron/25' => $status === 'pending',
    '!bg-clay/15 !text-clay' => $status === 'in_progress',
    '!bg-emerald-atelier !text-white' => $status === 'completed',
    '!bg-emerald-atelier/10' => $status === 'delivered'])>{{ __('demo.order_status_'.$status) }}</span>
