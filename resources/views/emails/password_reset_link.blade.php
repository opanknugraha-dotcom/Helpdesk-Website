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

        .alert {
            border-radius: 8px;
            padding: 14px 18px;
            margin: 14px 0;
        }

        .alert-warning {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
        }

        .alert-info {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
        }

        .alert p {
            font-size: 13px;
            color: #374151;
            line-height: 1.65;
        }

        /* PERBAIKAN LINK FALLBACK AGAR BISA SCROLL KE SAMPING */
        .link-fallback {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 18px;
            margin: 20px 0;
            overflow: hidden;
        }

        .link-fallback p {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 8px;
        }

        .scroll-container {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
            padding-bottom: 4px;
        }

        .link-fallback a {
            font-size: 11px;
            color: #3b82f6;
            text-decoration: none;
            white-space: nowrap;
            /* Mencegah link patah ke bawah */
            display: inline-block;
            min-width: 100%;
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

        /* Optimasi HP */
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
                <i class="fa-solid fa-key"></i>
            </div>
            <h1>Atur Ulang Kata Sandi</h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <p class="greeting">Halo, {{ $user->name }}!</p>
            <p class="text">
                Kami menerima permintaan untuk mereset kata sandi akun Anda di <strong>Svara Helpdesk</strong>.
                Klik tombol di bawah ini untuk membuat kata sandi baru.
            </p>

            <div class="btn-wrapper">
                <a href="{{ $resetUrl }}" class="btn">
                    <i class="fa-solid fa-rotate-right"></i> Atur Ulang Kata Sandi Saya
                </a>
            </div>

            <div class="alert alert-warning">
                <p><i class="fa-solid fa-clock" style="color:#d97706; margin-right:6px;"></i> <strong>Tautan ini hanya
                        berlaku selama 60 menit.</strong></p>
            </div>

            <div class="alert alert-info">
                <p><i class="fa-solid fa-lock" style="color:#3b82f6; margin-right:6px;"></i> Jika Anda tidak meminta
                    pengaturan ulang kata sandi, abaikan email ini. Akun Anda tetap aman.</p>
            </div>

            <div class="link-fallback">
                <p><i class="fa-solid fa-link" style="margin-right:5px;"></i> Jika tombol di atas tidak berfungsi, salin
                    tautan berikut:</p>
                <div class="scroll-container">
                    <a href="{{ $resetUrl }}">{{ $resetUrl }}</a>
                </div>
            </div>
        </div>

        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.<br>Jangan balas email ini.
                Untuk bantuan, hubungi administrator sistem.</p>
        </div>
    </div>
</body>

</html>
