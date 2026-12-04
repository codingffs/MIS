<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $code }} - {{ $title }} | Phoenix Consultancy MIS</title>
    <link rel="icon" href="{{ asset('images/phoenix-brand.png') }}">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: linear-gradient(135deg, #eaf4ff 0%, #f8fbff 50%, #e6f2ff 100%);
            color: #0f172a;
            position: relative;
            overflow-x: hidden;
        }
        .topbar {
            position: relative;
            z-index: 3;
            max-width: 1180px;
            width: 100%;
            margin: 0 auto;
            padding: 18px 28px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid rgba(203, 213, 225, 0.7);
        }
        .topbar-brand img {
            height: 46px;
            width: auto;
            display: block;
        }
        .topbar-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.9);
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 9px 16px;
            font-size: 13px;
            font-weight: 700;
            color: #0b2e66;
            text-decoration: none;
            box-shadow: 0 2px 6px rgba(11, 59, 117, 0.06);
        }
        .topbar-btn:hover { background: #ffffff; border-color: #93c5fd; }
        .main-wrap {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 32px 110px;
            position: relative;
            z-index: 2;
        }
        .error-card {
            width: 100%;
            max-width: 1160px;
            background: transparent;
            padding: 16px 12px;
            display: grid;
            grid-template-columns: 1fr;
            gap: 36px;
            align-items: center;
        }
        @media (min-width: 860px) {
            .error-card {
                grid-template-columns: 1.1fr 0.95fr;
                gap: 56px;
            }
        }
        .illus-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .oops {
            font-size: 52px;
            font-weight: 800;
            color: #1d4ed8;
            line-height: 1.05;
        }
        .heading {
            margin-top: 6px;
            font-size: 46px;
            font-weight: 800;
            color: #0b2e66;
            letter-spacing: -0.02em;
            line-height: 1.12;
        }
        .desc {
            margin-top: 16px;
            font-size: 16.5px;
            line-height: 1.65;
            color: #475569;
            max-width: 480px;
        }
        .actions {
            margin-top: 28px;
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
        }
        .btn-blue {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(90deg, #1d4ed8 0%, #0b3b75 100%);
            color: #ffffff;
            text-decoration: none;
            padding: 13px 28px;
            border-radius: 9999px;
            font-size: 15px;
            font-weight: 700;
            box-shadow: 0 10px 22px -6px rgba(29, 78, 216, 0.45);
        }
        .btn-outline {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: rgba(255, 255, 255, 0.9);
            color: #0f172a;
            border: 1px solid #cbd5e1;
            padding: 13px 26px;
            border-radius: 9999px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }
        .btn-outline:hover { background: #f8fafc; }
        .support-bar {
            margin-top: 28px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .support-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .support-icon {
            width: 34px;
            height: 34px;
            border-radius: 9999px;
            background: #eff6ff;
            color: #1d4ed8;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .swoosh-bg {
            position: fixed;
            bottom: 42px;
            left: 0;
            width: 100%;
            height: 180px;
            pointer-events: none;
            z-index: 1;
        }
        footer {
            position: relative;
            z-index: 3;
            background: #062757;
            color: #e2e8f0;
            padding: 12px 32px;
            font-size: 12px;
            display: flex;
            flex-wrap: wrap;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
        }
        .footer-left {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
    </style>
</head>
<body>
    <header class="topbar">
        <a href="{{ url('/admin') }}" class="topbar-brand">
            <img src="{{ asset('images/phoenix-brand.png') }}" alt="Phoenix Consultancy">
        </a>

    </header>

    <main class="main-wrap">
        <div class="error-card">
            <div class="illus-wrap">
                {!! $illustration !!}
            </div>

            <div>
                <div class="oops">Oops!</div>
                <h1 class="heading">{{ $title }}</h1>
                <p class="desc">{{ $message }}</p>

                <div class="actions">
                    <a href="{{ url('/admin') }}" class="btn-blue">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M10 20v-6h4v6h5v-8h3L12 3 2 12h3v8z"/></svg>
                        Back to Dashboard
                    </a>
                    <button type="button" onclick="history.back()" class="btn-outline">
                        <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"/></svg>
                        Go Back
                    </button>
                </div>


            </div>
        </div>
    </main>

    <svg class="swoosh-bg" viewBox="0 0 1440 180" preserveAspectRatio="none">
        <path d="M0,45 C320,145 640,165 1120,175 L1440,180 L0,180 Z" fill="#16a34a" opacity="0.9"></path>
        <path d="M0,65 C300,155 620,170 1050,180 L0,180 Z" fill="#062757"></path>
    </svg>

    <footer>
        <div class="footer-left">
            <span style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:4px;background:#16a34a;color:#fff;font-size:11px;font-weight:bold;">✓</span>
            <span>Secure &bull; Reliable &bull; Professional</span>
        </div>
        <div>&copy; {{ date('Y') }} Phoenix Consultancy. All rights reserved.</div>
    </footer>
</body>
</html>
