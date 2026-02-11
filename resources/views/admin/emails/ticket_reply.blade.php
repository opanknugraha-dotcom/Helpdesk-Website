<!DOCTYPE html>
<html>
<head>
    <style>
        .container { font-family: sans-serif; padding: 20px; color: #333; line-height: 1.6; }
        .header { border-bottom: 2px solid #3b82f6; padding-bottom: 10px; margin-bottom: 20px; }
        .message-box { background: #f3f4f6; padding: 15px; border-radius: 10px; border-left: 4px solid #3b82f6; margin: 20px 0; }
        .attachment-box { background: #f9fafb; padding: 15px; border-radius: 10px; margin: 20px 0; }
        .attachment-item { display: flex; align-items: center; padding: 10px; background: white; border: 1px solid #e5e7eb; border-radius: 8px; margin-bottom: 10px; }
        .footer { font-size: 12px; color: #9ca3af; margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px; }
        .button { display: inline-block; padding: 10px 20px; background-color: #3b82f6; color: #ffffff; text-decoration: none; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Pesan Baru dari Svara Helpdesk</h2>
        </div>
        
        <p>Halo <strong>{{ $ticket->user->name }}</strong>,</p>
        <p>Tim Support PT. Svara Inovasi Indonesia <strong>{{ $adminName }}</strong> baru saja membalas tiket bantuan Anda:</p>
        
        <div class="message-box">
            <p style="margin: 0; font-style: italic;">"{{ $reply->content }}"</p>
        </div>

        @if($reply->attachments && $reply->attachments->count() > 0)
        <div class="attachment-box">
            <h4>Lampiran:</h4>
            @foreach($reply->attachments as $attachment)
            <div class="attachment-item">
                <div style="margin-right: 10px;">
                    <svg width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M13 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/>
                        <polyline points="13 2 13 9 20 9"/>
                    </svg>
                </div>
                <div>
                    <p style="margin: 0; font-weight: bold;">{{ $attachment->file_name }}</p>
                    <p style="margin: 0; font-size: 12px; color: #6b7280;">{{ number_format($attachment->file_size / 1024, 1) }} KB</p>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <p><strong>Detail Tiket:</strong><br>
        Nomor: #{{ $ticket->code }}<br>
        Judul: {{ $ticket->title }}</p>

        <p>Silakan kunjungi Website Svara Helpdesk untuk membalas pesan kami.</p>
        
        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.</p>
        </div>
    </div>
</body>
</html>