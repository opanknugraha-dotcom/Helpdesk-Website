<!DOCTYPE html>
<html>
<head>
    <style>
        .container { font-family: sans-serif; padding: 20px; color: #333; line-height: 1.6; }
        .header { border-bottom: 2px solid #3b82f6; padding-bottom: 10px; margin-bottom: 20px; }
        .status-badge { 
            display: inline-block; padding: 5px 15px; border-radius: 20px; 
            font-weight: bold; text-transform: uppercase; font-size: 0.85em;
        }
        /* Badge biru untuk menandakan akun baru yang dibuat admin */
        .status-new { background-color: #dbeafe; color: #1e40af; }
        
        .info-box { background: #f9fafb; padding: 20px; border-radius: 8px; border: 1px solid #f3f4f6; }
        .info-box ul { list-style: none; padding: 0; margin: 10px 0 0 0; }
        .info-box li { margin-bottom: 5px; }
        
        .footer { font-size: 12px; color: #9ca3af; margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Pendaftaran Akun Baru</h2>
        </div>
        
        <p>Halo <strong>{{ $user->name }}</strong>,</p>
        
        <p>Admin telah mendaftarkan akun Anda pada <strong>Website Svara Helpdesk</strong>. Sekarang Anda sudah bisa mengakses layanan kami menggunakan detail login berikut:</p>
        
        <div class="info-box">
            <strong>Detail Login:</strong> 
            <span class="status-badge status-new">Akun Aktif</span>
            <ul>
                <li><strong>Email:</strong> {{ $user->email }}</li>
                <li><strong>Password:</strong> {{ $password }}</li>
            </ul>
        </div>

        <p>Demi keamanan akun Anda, silakan login dan segera **ubah password** Anda pada menu profil setelah masuk ke sistem.</p>
        
        <p>Silakan klik tombol login pada website Svara Helpdesk untuk memulai.</p>
        
        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.</p>
        </div>
    </div>
</body>
</html>