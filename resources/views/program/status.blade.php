<span @class(['status', 'status--hijau' => $programItem->status === 'berjalan', 'status--biru' => $programItem->status === 'segera'])>{{ $programItem->statusLabel() }}</span>
