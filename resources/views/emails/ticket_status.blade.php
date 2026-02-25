<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: #f1f5f9;
            font-family: 'Segoe UI', Arial, sans-serif;
            padding: 40px 16px;
        }

        .wrapper {
            max-width: 600px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
        }

        .header {
            background: linear-gradient(135deg, #213b6d 0%, #3a7bd5 100%);
            padding: 36px 40px 28px;
            text-align: center;
        }

        .header-icon {
            width: 60px;
            height: 60px;
            background: rgba(255, 255, 255, 0.15);
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 14px;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .header-icon i {
            font-size: 26px;
            color: #bfdbfe;
        }

        .header h1 {
            color: #ffffff;
            font-size: 22px;
            font-weight: 800;
            margin-bottom: 4px;
        }

        .header p {
            color: rgba(255, 255, 255, 0.65);
            font-size: 13px;
        }

        .body {
            padding: 36px 40px;
        }

        .badge {
            display: inline-block;
            font-size: 11px;
            font-weight: 700;
            padding: 4px 12px;
            border-radius: 100px;
            margin-bottom: 20px;
            letter-spacing: 0.4px;
            text-transform: uppercase;
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge i {
            margin-right: 5px;
        }

        .greeting {
            font-size: 15px;
            color: #1f2937;
            font-weight: 600;
            margin-bottom: 10px;
        }

        .text {
            font-size: 14px;
            color: #6b7280;
            line-height: 1.75;
            margin-bottom: 20px;
        }

        /* BAGIAN YANG DIUBAH AGAR BISA SCROLL KE SAMPING */
        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin: 20px 0;
            overflow-x: auto;
            /* Aktifkan scroll horizontal */
            -webkit-overflow-scrolling: touch;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
            min-width: 480px;
            /* Memaksa lebar minimal agar bisa di-scroll */
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 160px;
            min-width: 160px;
            font-size: 13px;
            color: #94a3b8;
            font-weight: 500;
        }

        .info-label i {
            margin-right: 8px;
        }

        .info-value {
            font-size: 13px;
            color: #1e293b;
            font-weight: 600;
            white-space: nowrap;
        }

        /* --------------------------------------------- */

        .status {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .status-pending {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-on_progress {
            background: #fef3c7;
            color: #92400e;
        }

        .status-resolved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .priority {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .priority-high {
            background: #fee2e2;
            color: #991b1b;
        }

        .priority-medium {
            background: #fef3c7;
            color: #b45309;
        }

        .priority-low {
            background: #d1fae5;
            color: #065f46;
        }

        .footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 20px 40px;
            text-align: center;
        }

        .footer p {
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.6;
        }

        .footer strong {
            color: #64748b;
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="header">
            <div class="header-icon">
                <i class="fa-solid fa-ticket"></i>
            </div>
            <h1>Perubahan Status Tiket</h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <span class="badge"><i class="fa-solid fa-arrows-rotate"></i> Pembaruan Tiket</span>

            <p class="greeting">Halo, {{ $ticket->user->name }}!</p>
            <p class="text">Kami ingin menginformasikan bahwa terdapat perubahan status pada tiket bantuan Anda.
                Berikut adalah detail terkini:</p>

            <div class="info-box">
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-hashtag fa-fw" style="color:#94a3b8;"></i> Nomor
                        Tiket</span>
                    <span class="info-value">#{{ $ticket->code }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-tag fa-fw" style="color:#94a3b8;"></i> Judul</span>
                    <span class="info-value">{{ $ticket->title }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-flag fa-fw" style="color:#94a3b8;"></i>
                        Prioritas</span>
                    <span class="info-value">
                        <span class="priority priority-{{ $ticket->priority }}">
                            {{ ucfirst($ticket->priority) }}
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-circle-dot fa-fw" style="color:#94a3b8;"></i> Status
                        Saat Ini</span>
                    <span class="info-value">
                        <span class="status status-{{ $ticket->status }}">
                            {{ str_replace('_', ' ', $ticket->status) }}
                        </span>
                    </span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-clock fa-fw" style="color:#94a3b8;"></i> Tanggal
                        Perbaruan</span>
                    <span class="info-value">{{ $ticket->updated_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }}
                        WIB</span>
                </div>
            </div>

            <p class="text">Silakan kunjungi Website Svara Helpdesk untuk melihat detail balasan dari tim kami atau
                memberikan respon balik.</p>
        </div>

        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.<br>Mohon untuk tidak
                membalas email ini secara langsung.</p>
        </div>
    </div>
</body>

</html>
