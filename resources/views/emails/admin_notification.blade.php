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

        /* PERBAIKAN MESSAGE BOX DENGAN SCROLL SAMPING */
        .message-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #3b82f6;
            border-radius: 8px;
            margin: 20px 0;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .message-content {
            padding: 16px 20px;
            min-width: 450px;
        }

        .message-box p {
            font-size: 14px;
            color: #374151;
            line-height: 1.7;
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

        /* Optimasi layar kecil */
        @media only screen and (max-width: 480px) {
            body {
                padding: 20px 10px;
            }

            .body {
                padding: 25px 20px;
            }

            .header {
                padding: 30px 20px 20px;
            }

            .header h1 {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>
    <div class="wrapper">
        <div class="header">
            <div class="header-icon">
                <i class="fa-solid fa-bell"></i>
            </div>
            <h1>{{ $title }}</h1>
            <p>Svara Helpdesk</p>
        </div>

        <div class="body">
            <span class="badge"><i class="fa-solid fa-circle-info"></i> Notifikasi Admin</span>

            <p class="greeting">Halo, Admin!</p>
            <p class="text">Anda menerima notifikasi baru dari sistem Svara Helpdesk:</p>

            <div class="message-box">
                <div class="message-content">
                    <p>{{ $notificationMessage }}</p>
                </div>
            </div>

            <p class="text">Silakan login ke dashboard admin untuk melihat detail lebih lanjut.</p>

            <div class="btn-wrapper">
                <a href="{{ config('app.frontend_url') }}/admin/dashboard" class="btn">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Buka Dashboard Admin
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
