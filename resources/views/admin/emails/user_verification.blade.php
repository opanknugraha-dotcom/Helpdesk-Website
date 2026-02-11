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
        .status-approved { background-color: #d1fae5; color: #065f46; }
        .status-rejected { background-color: #fee2e2; color: #991b1b; }
        .info-box { background: #f9fafb; padding: 20px; border-radius: 8px; border: 1px solid #f3f4f6; }
        .footer { font-size: 12px; color: #9ca3af; margin-top: 30px; border-top: 1px solid #eee; padding-top: 10px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2>Status Verifikasi Akun</h2>
        </div>
        
        <p>Halo <strong>{{ $user->name }}</strong>,</p>
        
        @if($status === 'approved')
            <p>Kabar baik! Registrasi Anda telah **DISETUJUI**. Sekarang Anda dapat masuk ke dalam Website Svara Helpdesk menggunakan email Anda.</p>
        @else
            <p>Kami telah meninjau permohonan registrasi Anda, dan mohon maaf saat ini kami **BELUM DAPAT MENYETUJUI** akun Anda.</p>
        @endif
        
        <div class="info-box">
            <strong>Status Akun:</strong> 
            <span class="status-badge {{ $status === 'approved' ? 'status-approved' : 'status-rejected' }}">
                {{ $status === 'approved' ? 'Terverifikasi' : 'Ditolak' }}
            </span>
        </div>

        @if($status === 'approved')
            <p>Silakan klik tombol login pada website Svara Helpdesk.</p>
        @else
            <p>Jika Anda merasa ini adalah kesalahan, silakan hubungi tim administrasi kami.</p>
        @endif
        
        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.</p>
        </div>
    </div>
</body>
</html>