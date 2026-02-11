<!DOCTYPE html>
<html>
<head>
    <style>
        .container { font-family: sans-serif; padding: 20px; color: #333; line-height: 1.6; }
        .header { border-bottom: 2px solid #3b82f6; padding-bottom: 10px; margin-bottom: 20px; }
        .message-box { background: #f3f4f6; padding: 15px; border-radius: 10px; border-left: 4px solid #3b82f6; margin: 20px 0; }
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