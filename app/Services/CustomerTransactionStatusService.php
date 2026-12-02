<?php

namespace App\Services;

use App\Models\Transaction;

class CustomerTransactionStatusService
{
    private const WASH_AND_DRY_SERVICE_NAMES = [
        'cuci kering',
        'cuci + kering',
        'cuci dan kering',
    ];

    private const DRYER_ONLY_SERVICE_NAMES = [
        'kering saja',
    ];

    /**
     * Menyiapkan status tampilan pelanggan berdasarkan sumber status yang benar.
     *
     * Reguler mengikuti status transaksi:
     * pending -> received -> processing -> completed.
     *
     * Self Service mengikuti antrean yang sedang aktif:
     * waiting -> called -> in_progress -> completed.
     *
     * Khusus Cuci Kering, setelah Washer selesai, status tampilan mengikuti
     * antrean Dryer terbaru. Karena itu status dapat kembali ke Pending
     * ketika menunggu Dryer, lalu Dipanggil dan Diproses kembali.
     */
    public function decorate(Transaction $transaction): Transaction
    {
        $transactionStatus = strtolower(trim((string) $transaction->status));
        $serviceType = (string) ($transaction->service?->type ?? '');
        $serviceName = mb_strtolower(trim(preg_replace(
            '/\s+/',
            ' ',
            (string) ($transaction->service?->name ?? '')
        )));

        $queues = $transaction->queues ?? collect();

        $washerQueue = $queues
            ->where('stage', 'washer')
            ->sortByDesc('id')
            ->first();

        $dryerQueue = $queues
            ->where('stage', 'dryer')
            ->sortByDesc('id')
            ->first();

        $isWashAndDry = $serviceType === 'coin' && (
            in_array($serviceName, self::WASH_AND_DRY_SERVICE_NAMES, true)
            || ($washerQueue && $dryerQueue)
        );

        if ($serviceType === 'coin') {
            $steps = [
                'Pending',
                'Dipanggil',
                'Diproses',
                'Selesai',
            ];

            $stepIcons = [
                'fa-list-ol',
                'fa-bell',
                'fa-gears',
                'fa-circle-check',
            ];
        } else {
            $steps = [
                'Pending',
                'Diterima',
                'Diproses',
                'Selesai',
            ];

            $stepIcons = [
                'fa-clock',
                'fa-check',
                'fa-gears',
                'fa-circle-check',
            ];
        }

        if (in_array($transactionStatus, [
            'cancelled',
            'canceled',
            'dibatalkan',
        ], true)) {
            $label = 'Dibatalkan';
            $progress = -1;
            $statusClass = 'danger';
        } elseif (
            $transaction->completed_at
            || in_array($transactionStatus, [
                'completed',
                'complete',
                'selesai',
            ], true)
        ) {
            $label = 'Selesai';
            $progress = 3;
            $statusClass = 'success';
        } elseif ($serviceType === 'regular') {
            [$label, $progress, $statusClass] = match ($transactionStatus) {
                'received',
                'accepted',
                'confirmed',
                'approved',
                'diterima' => [
                    'Diterima',
                    1,
                    'info',
                ],

                'processing',
                'proses',
                'in_progress' => [
                    'Diproses',
                    2,
                    'info',
                ],

                default => [
                    'Pending',
                    0,
                    'warning',
                ],
            };
        } elseif ($serviceType === 'coin') {
            // Untuk Cuci Kering, antrean Dryer menjadi tahap aktif begitu
            // antreannya dibuat. Status Washer yang lama tidak boleh menang.
            if ($isWashAndDry) {
                $currentQueue = $dryerQueue ?: $washerQueue;
            } elseif (in_array($serviceName, self::DRYER_ONLY_SERVICE_NAMES, true)) {
                $currentQueue = $dryerQueue ?: $queues->sortByDesc('id')->first();
            } else {
                $currentQueue = $washerQueue ?: $queues->sortByDesc('id')->first();
            }

            $stageLabel = ($currentQueue?->stage ?? '') === 'dryer'
                ? 'Pengering'
                : 'Mesin Cuci';

            if (!$currentQueue) {
                [$label, $progress, $statusClass] = match ($transactionStatus) {
                    'processing',
                    'proses',
                    'in_progress' => [
                        'Diproses',
                        2,
                        'info',
                    ],

                    default => [
                        'Pending – Menunggu Antrean',
                        0,
                        'warning',
                    ],
                };
            } else {
                [$label, $progress, $statusClass] = match ($currentQueue->status) {
                    'waiting' => [
                        "Pending – Antrean {$stageLabel}",
                        0,
                        'warning',
                    ],

                    'called' => [
                        "Dipanggil – {$stageLabel}",
                        1,
                        'info',
                    ],

                    'in_progress' => [
                        "Diproses – {$stageLabel}",
                        2,
                        'info',
                    ],

                    'completed' => $isWashAndDry && $currentQueue->stage === 'washer'
                        ? [
                            'Pending – Antrean Pengering',
                            0,
                            'warning',
                        ]
                        : [
                            'Menunggu Penyelesaian',
                            2,
                            'info',
                        ],

                    'skipped' => [
                        'Dilewati',
                        0,
                        'warning',
                    ],

                    default => [
                        'Pending – Menunggu Antrean',
                        0,
                        'warning',
                    ],
                };
            }
        } else {
            $label = 'Menunggu Verifikasi';
            $progress = 0;
            $statusClass = 'warning';
        }

        $transaction->setAttribute('dashboard_status', $label);
        $transaction->setAttribute('dashboard_progress', $progress);
        $transaction->setAttribute('dashboard_steps', $steps);
        $transaction->setAttribute('dashboard_step_icons', $stepIcons);
        $transaction->setAttribute('dashboard_status_class', $statusClass);
        $transaction->setAttribute(
            'dashboard_service_type_label',
            $serviceType === 'coin' ? 'Self Service / Coin' : 'Reguler / Drop Off'
        );

        return $transaction;
    }
}
