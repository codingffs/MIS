@php
    $livewire ??= null;
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    <style>
        .vgip-page {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
            background: linear-gradient(135deg, #edf5ff 0%, #ffffff 48%, #e4f0ff 100%);
        }
        .vgip-dots {
            position: absolute;
            top: 24px;
            right: 28px;
            width: 110px;
            height: 60px;
            background-image: radial-gradient(#93c5fd 2px, transparent 2px);
            background-size: 16px 16px;
            opacity: 0.7;
            pointer-events: none;
        }
        .vgip-swoosh-bottom {
            position: absolute;
            bottom: 42px;
            left: 0;
            width: 100%;
            height: 180px;
            pointer-events: none;
            z-index: 1;
        }
        .vgip-main {
            flex: 1;
            position: relative;
            z-index: 2;
            max-width: 1200px;
            width: 100%;
            margin: 0 auto;
            padding: 32px 24px;
            display: grid;
            grid-template-columns: 1fr;
            align-items: center;
            gap: 32px;
        }
        @media (min-width: 1024px) {
            .vgip-main {
                grid-template-columns: 1fr 1fr;
                gap: 48px;
            }
        }
        .vgip-left {
            display: none;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            padding-bottom: 36px;
        }
        @media (min-width: 1024px) {
            .vgip-left {
                display: flex;
            }
        }
        .vgip-left img {
            max-width: 340px;
            width: 100%;
            height: auto;
            filter: drop-shadow(0 10px 24px rgba(11, 59, 117, 0.08));
        }
        .vgip-policy-pill {
            margin-top: 18px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 7px 16px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid #cbd5e1;
            font-size: 12px;
            font-weight: 600;
            color: #0b3b75;
            box-shadow: 0 4px 12px rgba(11, 59, 117, 0.06);
        }
        .vgip-right {
            display: flex;
            justify-content: center;
        }
        .vgip-card {
            width: 100%;
            max-width: 460px;
            background: #ffffff;
            border-radius: 18px;
            padding: 38px 36px 32px;
            box-shadow: 0 25px 60px -15px rgba(11, 59, 117, 0.16);
            border: 1px solid rgba(226, 232, 240, 0.9);
        }
        .vgip-mobile-brand {
            display: flex;
            justify-content: center;
            margin-bottom: 16px;
        }
        @media (min-width: 1024px) {
            .vgip-mobile-brand {
                display: none;
            }
        }
        .vgip-card .fi-btn.fi-color-primary,
        .vgip-card button[type="submit"] {
            background: linear-gradient(90deg, #0b3b75 0%, #15803d 100%) !important;
            border: none !important;
            color: #ffffff !important;
            font-weight: 700 !important;
            padding-top: 10px !important;
            padding-bottom: 10px !important;
            border-radius: 10px !important;
            box-shadow: 0 8px 20px -4px rgba(11, 59, 117, 0.35) !important;
        }
        .vgip-card .fi-btn.fi-color-primary:hover,
        .vgip-card button[type="submit"]:hover {
            opacity: 0.94;
        }
        .vgip-footer {
            position: relative;
            z-index: 3;
            background: #062757;
            color: #e2e8f0;
            padding: 12px 32px;
            font-size: 12px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }
        .vgip-footer-left {
            display: flex;
            align-items: center;
            gap: 8px;
            font-weight: 500;
        }
    </style>

    <div class="vgip-page">
        <div class="vgip-dots"></div>

        {{-- Subtle bottom curved swooshes matching brand --}}
        <svg class="vgip-swoosh-bottom" viewBox="0 0 1440 180" preserveAspectRatio="none">
            <path d="M0,45 C320,145 640,165 1120,175 L1440,180 L0,180 Z" fill="#16a34a" opacity="0.9"></path>
            <path d="M0,65 C300,155 620,170 1050,180 L0,180 Z" fill="#062757"></path>
        </svg>

        <div class="vgip-main">
            {{-- Left Brand Showcase --}}
            <div class="vgip-left">
                <img src="{{ asset('images/phoenix-full-transparent.png') }}" alt="Phoenix Consultancy - Subsidy & Loan Consultant" />
                
            </div>

            {{-- Right Login Card --}}
            <div class="vgip-right">
                <div class="vgip-card">
                    <div class="vgip-mobile-brand">
                        <img src="{{ asset('images/phoenix-full-transparent.png') }}" alt="Phoenix Consultancy" style="height: 88px; width: auto;" />
                    </div>

                    {{ $slot }}
                </div>
            </div>
        </div>

        <footer class="vgip-footer">
            <div class="vgip-footer-left">
                <span style="display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:4px;background:#16a34a;color:#fff;font-size:11px;font-weight:bold;">✓</span>
                <span>Secure &bull; Reliable &bull; Professional</span>
            </div>
            <div>&copy; {{ date('Y') }} Phoenix Consultancy. All rights reserved.</div>
        </footer>
    </div>
</x-filament-panels::layout.base>
