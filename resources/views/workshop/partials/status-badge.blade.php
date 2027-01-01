<span @class(['rounded-full px-3 py-1 text-xs font-bold',
 'bg-saffron/25 text-ink dark:text-saffron' => $status === 'pending',
 'bg-clay/20 text-clay' => $status === 'in_progress',
 'bg-emerald-atelier text-ivory' => $status === 'completed',
 'bg-emerald-atelier/15 text-emerald-atelier dark:text-ivory' => $status === 'delivered'])>{{ __('workshop.status_'.$status) }}</span>
