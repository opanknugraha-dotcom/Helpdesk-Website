<!DOCTYPE html>
<html>

<head>
    <style>
        .container {
            font-family: sans-serif;
            padding: 20px;
            color: #333;
            line-height: 1.6;
        }

        .header {
            border-bottom: 2px solid #3b82f6;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }

        .status-badge {
            display: inline-block;
            padding: 5px 15px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 0.85em;
        }

        .status-pending {
            background-color: #dbeafe;
            color: #1e40af;
        }

        .status-on_progress {
            background-color: #fef3c7;
            color: #92400e;
        }

        .status-resolved {
            background-color: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .priority-badge {
            display: inline-block;
            padding: 2px 10px;
            border-radius: 4px;
            font-size: 0.9em;
            font-weight: bold;
        }

        .priority-high {
            background-color: #fee2e2;
            color: #991b1b;
        }

        .priority-medium {
            background-color: #fef3c7;
            color: #b45309;
        }

        .priority-low {
            background-color: #d1fae5;
            color: #065f46;
        }

        .info-box {
            background: #f9fafb;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #f3f4f6;
        }

        .info-item {
            margin-bottom: 10px;
        }

        .footer {
            font-size: 12px;
            color: #9ca3af;
            margin-top: 30px;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h2>Update Tiket #{{ $ticket->code }}</h2>
        </div>

        <p>Halo <strong>{{ $ticket->user->name }}</strong>,</p>

        <p>Kami ingin menginformasikan bahwa terdapat perubahan status pada tiket bantuan Anda:</p>

        <div class="info-box">
            <div class="info-item">
                <strong>Judul:</strong> {{ $ticket->title }}
            </div>
            <div class="info-item">
                <strong>Prioritas:</strong>
                <span
                    class="priority-badge {{ $ticket->priority == 'high' ? 'priority-high' : ($ticket->priority == 'medium' ? 'priority-medium' : 'priority-low') }}">
                    {{ ucfirst($ticket->priority) }}
                </span>
            </div>
            <div class="info-item">
                <strong>Status Saat Ini:</strong>
                <span class="status-badge status-{{ $ticket->status }}">
                    {{ str_replace('_', ' ', $ticket->status) }}
                </span>
            </div>
            <div class="info-item">
                <strong>Tanggal Perbaruan:</strong> {{ $ticket->updated_at->format('d M Y, H:i') }} WIB
            </div>
        </div>

        <p>Silakan kunjungi Website Svara Helpdesk untuk melihat detail balasan dari tim kami atau memberikan respon
            balik.</p>

        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>. Mohon untuk tidak membalas
                email ini secara langsung.</p>
        </div>
    </div>
</body>

</html>
