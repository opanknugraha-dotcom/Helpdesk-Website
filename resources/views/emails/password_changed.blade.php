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

        /* Update Badge untuk Mobile */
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

        .badge-green {
            background: #dcfce7;
            color: #15803d;
        }

        .badge-blue {
            background: #dbeafe;
            color: #1d4ed8;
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
            margin: 24px 0;
            overflow-x: auto;
            /* Memungkinkan scroll horizontal */
            -webkit-overflow-scrolling: touch;
            /* Scroll halus di iOS */
        }

        .info-row {
            display: flex;
            align-items: center;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
            min-width: 450px;
            /* Memastikan baris tidak menciut sehingga teks terpotong */
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 150px;
            min-width: 150px;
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

        .info-value.success {
            color: #15803d;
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
            color: #d97706;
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

        /* Media Query untuk Mobile agar padding tidak terlalu besar */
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
                @if ($recipient === 'admin')
                    <i class="fa-solid fa-bell"></i>
                @else
                    <i class="fa-solid fa-shield-halved"></i>
                @endif
            </div>
            <h1>
                @if ($recipient === 'admin')
                    Notifikasi Perubahan Kata Sandi
                @else
                    Kata Sandi Berhasil Diubah
                @endif
            </h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <span class="badge {{ $recipient === 'admin' ? 'badge-blue' : 'badge-green' }}">
                <i class="fa-solid {{ $recipient === 'admin' ? 'fa-circle-info' : 'fa-circle-check' }}"
                    style="margin-right:5px;"></i>
                {{ $recipient === 'admin' ? 'Notifikasi Admin' : 'Konfirmasi' }}
            </span>

            @if ($recipient === 'user')
                <p class="greeting">Halo, {{ $user->name }}!</p>
                <p class="text">Kata sandi akun Anda di <strong>Svara Helpdesk</strong> berhasil diperbarui. Berikut
                    adalah detail perubahan yang telah dilakukan:</p>
            @else
                <p class="greeting">Halo, Admin!</p>
                <p class="text">Seorang pengguna baru saja berhasil mengubah kata sandi akun mereka. Berikut adalah
                    detail perubahan tersebut:</p>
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
                    <span class="info-label"><i class="fa-solid fa-clock fa-fw"></i> Waktu Perubahan</span>
                    <span class="info-value">{{ now()->format('d M Y, H:i') }} WIB</span>
                </div>
                <div class="info-row">
                    <span class="info-label"><i class="fa-solid fa-circle-check fa-fw"></i> Status</span>
                    <span class="info-value success"><i class="fa-solid fa-check" style="margin-right:4px;"></i>
                        Berhasil</span>
                </div>
            </div>

            @if ($recipient === 'user')
                <div class="alert alert-warning">
                    <p>
                        <i class="fa-solid fa-triangle-exclamation"></i>
                        <strong>Bukan Anda yang melakukan ini?</strong><br>
                        Jika Anda tidak mengatur ulang kata sandi, segera hubungi administrator sistem.
                    </p>
                </div>
            @else
                <div class="btn-wrapper">
                    <a href="{{ config('app.frontend_url') }}/admin/users" class="btn">
                        <i class="fa-solid fa-arrow-up-right-from-square"></i> Dashboard Admin
                    </a>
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
