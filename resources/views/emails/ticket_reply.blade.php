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

        /* PERBAIKAN MESSAGE BOX */
        .message-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            margin: 20px 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .message-box .content {
            padding: 16px 20px;
            min-width: 300px;
        }

        .message-box p {
            font-size: 14px;
            color: #374151;
            line-height: 1.7;
            font-style: italic;
        }

        /* PERBAIKAN INFO BOX */
        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin: 20px 0;
            overflow-x: auto;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
            min-width: 400px;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 130px;
            min-width: 130px;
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
        }

        /* PERBAIKAN ATTACHMENT */
        .attachment-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 16px 18px;
            margin: 20px 0;
        }

        .attachment-title {
            font-size: 13px;
            font-weight: 700;
            color: #374151;
            margin-bottom: 12px;
        }

        .attachment-title i {
            margin-right: 8px;
            color: #94a3b8;
        }

        .attachment-item {
            display: flex;
            align-items: center;
            padding: 10px 14px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 8px;
            overflow: hidden;
        }

        .attachment-item:last-child {
            margin-bottom: 0;
        }

        .attachment-item i {
            font-size: 18px;
            color: #94a3b8;
            margin-right: 12px;
            flex-shrink: 0;
        }

        .attachment-info {
            overflow: hidden;
        }

        .attachment-name {
            font-size: 13px;
            font-weight: 600;
            color: #1e293b;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 100%;
        }

        .attachment-size {
            font-size: 11px;
            color: #94a3b8;
            margin-top: 2px;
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

        @media only screen and (max-width: 480px) {
            .body {
                padding: 25px 20px;
            }

            .header {
                padding: 30px 20px 20px;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="header">
            <div class="header-icon">
                <i class="fa-solid fa-reply"></i>
            </div>
            <h1>Balasan Tiket Baru</h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <span class="badge"><i class="fa-solid fa-headset"></i> Tim Support</span>

            <p class="greeting">Halo, {{ $ticket->user->name }}!</p>
            <p class="text">
                Tim Support PT. Svara Inovasi Indonesia — <strong>{{ $adminName }}</strong> —
                baru saja membalas tiket bantuan Anda:
            </p>

            <div class="message-box">
                <div class="content">
                    <p>{{ $reply->content }}</p>
                </div>
            </div>

            @if ($reply->attachments && $reply->attachments->count() > 0)
                <div class="attachment-box">
                    <p class="attachment-title"><i class="fa-solid fa-paperclip"></i> Lampiran</p>
                    @foreach ($reply->attachments as $attachment)
                        <div class="attachment-item">
                            <i class="fa-solid fa-file-lines"></i>
                            <div class="attachment-info">
                                <p class="attachment-name">{{ $attachment->file_name }}</p>
                                <p class="attachment-size">{{ number_format($attachment->file_size / 1024, 1) }} KB</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <div class="info-box">
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-hashtag fa-fw"></i> Nomor Tiket</span>
                    <span class="info-value">#{{ $ticket->code }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-tag fa-fw"></i> Judul</span>
                    <span class="info-value">{{ $ticket->title }}</span>
                </div>
            </div>

            <p class="text" style="margin-top: 20px;">Silakan kunjungi Website Svara Helpdesk untuk membalas pesan
                kami.</p>
        </div>

        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.<br>Jangan balas email ini.
            </p>
        </div>
    </div>
</body>

</html>
