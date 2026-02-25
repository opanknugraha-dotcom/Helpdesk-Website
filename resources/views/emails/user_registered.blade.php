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

        /* PERBAIKAN INFO BOX AGAR BISA SCROLL */
        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 24px 0;
        }

        .info-box-title {
            padding: 12px 18px;
            background: #f1f5f9;
            border-bottom: 1px solid #e2e8f0;
            font-size: 12px;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-box-title i {
            margin-right: 7px;
        }

        /* Container scroll horizontal */
        .info-scroll {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
            min-width: 400px;
            /* Menjaga lebar kolom di HP */
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 120px;
            min-width: 120px;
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

        .info-value.password {
            font-family: 'Courier New', monospace;
            background: #e0e7ff;
            color: #3730a3;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 13px;
            white-space: nowrap;
            /* Password tidak akan patah baris */
        }

        .alert {
            border-radius: 8px;
            padding: 14px 18px;
            margin: 20px 0;
        }

        .alert-warning {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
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

        /* Mobile Adjustment */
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
                <i class="fa-solid fa-user-plus"></i>
            </div>
            <h1>Akun Baru Dibuat</h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <span class="badge"><i class="fa-solid fa-circle-check"></i> Akun Aktif</span>

            <p class="greeting">Halo, {{ $user->name }}!</p>
            <p class="text">
                Admin telah mendaftarkan akun Anda pada <strong>Website Svara Helpdesk</strong>.
                Sekarang Anda sudah bisa mengakses layanan kami menggunakan detail masuk berikut:
            </p>

            <div class="info-box">
                <div class="info-box-title"><i class="fa-solid fa-key"></i> Detail Masuk</div>
                <div class="info-scroll">
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-envelope fa-fw"></i> Email</span>
                        <span class="info-value">{{ $user->email }}</span>
                    </div>
                    <div class="info-row">
                        <span class="info-label"><i class="fa-solid fa-lock fa-fw"></i> Kata Sandi</span>
                        <span class="info-value"><span class="password">{{ $password }}</span></span>
                    </div>
                </div>
            </div>

            <div class="alert alert-warning">
                <p>
                    <i class="fa-solid fa-triangle-exclamation" style="color:#d97706;"></i>
                    <strong>Demi keamanan akun Anda</strong>, segera masuk dan ubah kata sandi Anda melalui menu profil
                    setelah masuk ke sistem.
                </p>
            </div>

            <div class="btn-wrapper">
                <a href="{{ config('app.frontend_url') }}/auth/login" class="btn">
                    <i class="fa-solid fa-right-to-bracket"></i> Masuk Sekarang
                </a>
            </div>
        </div>

        <div class="footer">
            <p>Email ini dikirim secara otomatis oleh sistem <strong>Svara Helpdesk</strong>.<br>Jangan balas email ini.
            </p>
        </div>
    </div>
</body>

</html>
