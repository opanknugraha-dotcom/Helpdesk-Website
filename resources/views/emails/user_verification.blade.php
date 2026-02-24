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
        }

        .badge i {
            margin-right: 5px;
        }

        .badge-green {
            background: #dcfce7;
            color: #15803d;
        }

        .badge-red {
            background: #fee2e2;
            color: #991b1b;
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

        /* PERBAIKAN INFO BOX AGAR BISA SCROLL DI MOBILE */
        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            margin: 20px 0;
            overflow-x: auto;
            /* Memungkinkan scroll horizontal */
            -webkit-overflow-scrolling: touch;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
            min-width: 450px;
            /* Menjaga agar konten tidak menciut ke bawah */
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 140px;
            min-width: 140px;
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

        .status {
            display: inline-block;
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .alert {
            border-radius: 8px;
            padding: 14px 18px;
            margin: 20px 0;
        }

        .alert-success {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
        }

        .alert-danger {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
        }

        .alert p {
            font-size: 13px;
            color: #374151;
            line-height: 1.65;
        }

        .alert i {
            margin-right: 6px;
        }

        .btn-wrapper {
            text-align: center;
            margin: 28px 0;
        }

        .btn {
            display: inline-block;
            padding: 13px 32px;
            background: #213b6d !important;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
        }

        .btn i {
            margin-right: 8px;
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

        /* Optimasi Tampilan HP */
        @media only screen and (max-width: 480px) {
            .body {
                padding: 25px 20px;
            }

            .header {
                padding: 30px 20px 20px;
            }

            .header h1 {
                font-size: 20px;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="header">
            <div class="header-icon">
                @if ($status === 'approved')
                    <i class="fa-solid fa-user-check"></i>
                @else
                    <i class="fa-solid fa-user-xmark"></i>
                @endif
            </div>
            <h1>Status Verifikasi Akun</h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <span class="badge {{ $status === 'approved' ? 'badge-green' : 'badge-red' }}">
                <i class="fa-solid {{ $status === 'approved' ? 'fa-circle-check' : 'fa-circle-xmark' }}"></i>
                {{ $status === 'approved' ? 'Akun Disetujui' : 'Akun Ditolak' }}
            </span>

            <p class="greeting">Halo, {{ $user->name }}!</p>

            @if ($status === 'approved')
                <p class="text">
                    Kabar baik! Registrasi Anda telah <strong>disetujui</strong> oleh administrator.
                    Sekarang Anda dapat masuk ke dalam Website Svara Helpdesk menggunakan akun Anda.
                </p>
            @else
                <p class="text">
                    Kami telah meninjau permohonan registrasi Anda. Mohon maaf, saat ini kami
                    <strong>belum dapat menyetujui</strong> akun Anda.
                </p>
            @endif

            <div class="info-box">
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-user fa-fw"></i> Nama</span>
                    <span class="info-value">{{ $user->name }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-envelope fa-fw"></i> Email</span>
                    <span class="info-value">{{ $user->email }}</span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-circle-dot fa-fw"></i> Status Akun</span>
                    <span class="info-value">
                        <span class="status status-{{ $status }}">
                            {{ $status === 'approved' ? 'Terverifikasi' : 'Ditolak' }}
                        </span>
                    </span>
                </div>
            </div>

            @if ($status === 'approved')
                <div class="alert alert-success">
                    <p><i class="fa-solid fa-circle-check" style="color:#22c55e;"></i> Akun Anda telah aktif. Silakan
                        login dan mulai gunakan layanan Svara Helpdesk.</p>
                </div>
                <div class="btn-wrapper">
                    <a href="{{ config('app.frontend_url') }}/auth/login" class="btn">
                        <i class="fa-solid fa-right-to-bracket"></i> Login Sekarang
                    </a>
                </div>
            @else
                <div class="alert alert-danger">
                    <p><i class="fa-solid fa-circle-exclamation" style="color:#ef4444;"></i> Jika Anda merasa ini adalah
                        kesalahan, silakan hubungi tim administrasi kami.</p>
                </div>
            @endif
        </div>

        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.<br>Jangan balas email ini.
            </p>
        </div>
    </div>
</body>

</html>
