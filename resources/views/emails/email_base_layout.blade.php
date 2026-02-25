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

        /* HEADER */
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
            letter-spacing: -0.3px;
        }

        .header p {
            color: rgba(255, 255, 255, 0.65);
            font-size: 13px;
        }

        /* BODY */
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

        /* INFO BOX */
        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 24px 0;
        }

        .info-row {
            display: flex;
            padding: 12px 18px;
            border-bottom: 1px solid #e2e8f0;
        }

        .info-row:last-child {
            border-bottom: none;
        }

        .info-label {
            width: 160px;
            min-width: 160px;
            font-size: 13px;
            color: #94a3b8;
            font-weight: 500;
            padding-right: 12px;
        }

        .info-value {
            font-size: 13px;
            color: #1e293b;
            font-weight: 600;
        }

        /* BADGE */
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

        .badge-blue {
            background: #dbeafe;
            color: #1d4ed8;
        }

        .badge-green {
            background: #dcfce7;
            color: #15803d;
        }

        .badge-orange {
            background: #ffedd5;
            color: #c2410c;
        }

        /* ALERT BOXES */
        .alert {
            border-radius: 8px;
            padding: 14px 18px;
            margin: 20px 0;
        }

        .alert-warning {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
        }

        .alert-danger {
            background: #fef2f2;
            border-left: 4px solid #ef4444;
        }

        .alert-info {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
        }

        .alert-success {
            background: #f0fdf4;
            border-left: 4px solid #22c55e;
        }

        .alert p {
            font-size: 13px;
            color: #374151;
            line-height: 1.65;
        }

        .alert i {
            margin-right: 8px;
        }

        /* BUTTON */
        .btn-wrapper {
            text-align: center;
            margin: 28px 0;
        }

        .btn {
            display: inline-block;
            padding: 13px 32px;
            background: #213b6d;
            color: #ffffff !important;
            text-decoration: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.3px;
        }

        /* LINK FALLBACK */
        .link-fallback {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px 16px;
            margin: 16px 0;
        }

        .link-fallback p {
            font-size: 12px;
            color: #94a3b8;
            margin-bottom: 6px;
        }

        .link-fallback a {
            font-size: 11px;
            color: #3b82f6;
            word-break: break-all;
            text-decoration: none;
        }

        /* STATUS BADGE */
        .status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        .status-pending {
            background: #dbeafe;
            color: #1e40af;
        }

        .status-on_progress {
            background: #fef3c7;
            color: #92400e;
        }

        .status-resolved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }

        /* PRIORITY */
        .priority {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: 700;
        }

        .priority-high {
            background: #fee2e2;
            color: #991b1b;
        }

        .priority-medium {
            background: #fef3c7;
            color: #b45309;
        }

        .priority-low {
            background: #d1fae5;
            color: #065f46;
        }

        /* FOOTER */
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
    </style>
</head>

<body>
    @yield('content')
</body>

</html>
