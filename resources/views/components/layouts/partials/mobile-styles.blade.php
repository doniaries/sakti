    <style>
        @font-face {
            font-family: 'Material Symbols Rounded';
            font-style: normal;
            font-weight: 100 700;
            font-display: swap;
            src: url('/fonts/material-symbols-rounded.woff2') format('woff2');
        }

        @media (max-width: 639px) {
            html {
                font-size: 15px;
            }
        }

        * {
            -webkit-tap-highlight-color: transparent;
        }

        body {
            background-color: #E2E8F0;
            font-family: 'Roboto', -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", system-ui, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            transition: background-color 0.2s ease;
        }

        html.dark body {
            background-color: #060C1A;
        }

        .mobile-container {
            width: 100%;
            max-width: 440px;
            margin: 0 auto;
            background-color: #F8FAFC;
            background-image:
                radial-gradient(circle at 90% 6%, rgba(14, 165, 233, 0.14) 0%, transparent 42%),
                radial-gradient(circle at 10% 32%, rgba(16, 185, 129, 0.10) 0%, transparent 45%),


                linear-gradient(160deg, #F8FAFC 0%, #EFF6FF 48%, #ECFDF5 100%);
            background-size: 100% 100%, 100% 100%, 28px 28px, 28px 28px, 100% 100%;
            color: #0F172A;
            min-height: 100vh;
            position: relative;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.25);
            display: flex;
            flex-direction: column;
            transition: background-color 0.2s ease, color 0.2s ease, max-width 0.2s ease;
        }

        @media (min-width: 640px) {

            .mobile-container,
            .bottom-nav {
                max-width: 640px;
            }
        }

        @media (min-width: 768px) {

            .mobile-container,
            .bottom-nav {
                max-width: 768px;
            }
        }

        @media (min-width: 1024px) {

            .mobile-container,
            .bottom-nav {
                max-width: 960px;
            }
        }

        .mobile-container::before {
            content: '';
            position: sticky;
            top: 0;
            display: block;
            height: 3px;
            width: 100%;
            z-index: 60;
            background: linear-gradient(90deg, #0284C7 0%, #22D3EE 50%, #10B981 100%);
        }

        html.dark .mobile-container {
            background-color: #0B132B;
            background-image: none;
            color: #F1F5F9;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.65);
        }

        html.dark .mobile-container::before {
            background: linear-gradient(90deg, #22D3EE 0%, #38BDF8 50%, #34D399 100%);
            box-shadow: 0 0 12px rgba(34, 211, 238, 0.5);
        }

        .content-area {
            flex: 1;
            padding-bottom: 110px;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }

        /* Sticky Bottom Navigation Bar (Rata Bawah Tanpa Celah) */
        .bottom-nav-wrapper {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 50;
            display: flex;
            justify-content: center;
            pointer-events: none;
            padding: 0;
            margin: 0;
        }

        .bottom-nav {
            width: 100%;
            max-width: 440px;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-top: 1px solid rgba(226, 232, 240, 0.9);
            border-left: 1px solid rgba(226, 232, 240, 0.5);
            border-right: 1px solid rgba(226, 232, 240, 0.5);
            border-bottom: none;
            border-radius: 24px 24px 0 0;
            display: grid;
            grid-template-columns: 1fr 1fr 1fr 1fr 1fr;
            align-items: center;
            height: 68px;
            padding: 0 8px env(safe-area-inset-bottom, 0px) 8px;
            box-shadow: 0 -10px 25px -5px rgba(15, 23, 42, 0.08), 0 -1px 3px 0 rgba(0, 0, 0, 0.03);
            pointer-events: auto;
        }

        @media (min-width: 640px) {
            .bottom-nav {
                max-width: 640px;
            }
        }

        @media (min-width: 768px) {
            .bottom-nav {
                max-width: 768px;
            }
        }

        @media (min-width: 1024px) {
            .bottom-nav {
                max-width: 960px;
            }
        }

        html.dark .bottom-nav {
            background: rgba(16, 30, 48, 0.96);
            border-top-color: rgba(51, 65, 85, 0.7);
            border-left-color: rgba(51, 65, 85, 0.4);
            border-right-color: rgba(51, 65, 85, 0.4);
            box-shadow: 0 -10px 25px -5px rgba(0, 0, 0, 0.35);
        }

        .nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #64748B;
            font-size: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.25s ease;
            position: relative;
            height: 100%;
        }

        html.dark .nav-item {
            color: #94A3B8;
        }

        .material-symbols-rounded {
            font-family: 'Material Symbols Rounded';
            font-weight: normal;
            font-style: normal;
            line-height: 1;
            width: 1em;
            height: 1em;
            overflow: hidden;
            white-space: nowrap;
            flex-shrink: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            user-select: none;
            word-wrap: normal;
            direction: ltr;
            -webkit-font-smoothing: antialiased;
            font-variation-settings: 'FILL' 0, 'wght' 500, 'GRAD' 0, 'opsz' 24;
        }

        .nav-item i,
        .nav-item .material-symbols-rounded {
            font-size: 22px;
            margin-bottom: 2px;
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        }

        .nav-item.active {
            color: #0284C7;
            font-weight: 700;
        }

        html.dark .nav-item.active {
            color: #38BDF8;
        }

        .nav-item.active i,
        .nav-item.active .material-symbols-rounded {
            transform: translateY(-2px);
            color: #0284C7;
            font-variation-settings: 'FILL' 1, 'wght' 600, 'GRAD' 0, 'opsz' 24;
        }

        html.dark .nav-item.active i,
        html.dark .nav-item.active .material-symbols-rounded {
            color: #38BDF8;
        }

        .nav-item.active::after {
            content: '';
            position: absolute;
            bottom: 8px;
            width: 5px;
            height: 5px;
            background-color: #0284C7;
            border-radius: 50%;
        }

        html.dark .nav-item.active::after {
            background-color: #38BDF8;
        }

        /* Center Elevated Punch Button */
        .center-absen-btn-wrapper {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        .center-absen-btn {
            position: absolute;
            top: -24px;
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #0284C7 0%, #1D4ED8 100%);
            color: #FFFFFF;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 25px -3px rgba(2, 132, 199, 0.45), 0 0 0 5px #F8FAFC;
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
            text-decoration: none;
        }

        html.dark .center-absen-btn {
            background: linear-gradient(135deg, #22D3EE 0%, #0284C7 100%);
            color: #061326;
            box-shadow: 0 10px 25px -3px rgba(34, 211, 238, 0.45), 0 0 0 5px #0B132B;
        }

        .center-absen-btn:active {
            transform: scale(0.92) translateY(2px);
        }

        .center-absen-btn i,
        .center-absen-btn .material-symbols-rounded {
            font-size: 26px;
            margin-bottom: 1px;
        }

        .center-absen-btn span {
            font-size: 8.5px;
            font-weight: 800;
            letter-spacing: 0.3px;
            margin-top: 1px;
        }

        /* Unified Dark Navy Theme untuk semua halaman Mobile saat html.dark aktif */
        html.dark .content-area .bg-white {
            background-color: rgba(19, 35, 56, 0.92) !important;
            backdrop-filter: blur(12px);
        }

        html.dark .content-area .bg-slate-50,
        html.dark .content-area .bg-slate-50\/80,
        html.dark .content-area .bg-gray-50,
        html.dark .content-area .bg-zinc-50,
        html.dark .content-area .bg-sky-50,
        html.dark .content-area .bg-sky-50\/70,
        html.dark .content-area .bg-sky-50\/80,
        html.dark .content-area .bg-blue-50,
        html.dark .content-area [class*="from-sky-50"],
        html.dark .content-area [class*="from-blue-50"],
        html.dark .content-area [class*="from-slate-50"] {
            background: rgba(15, 28, 46, 0.88) !important;
        }

        html.dark .content-area .bg-orange-50 {
            background-color: rgba(234, 88, 12, 0.16) !important;
        }

        html.dark .content-area .bg-amber-50,
        html.dark .content-area .bg-amber-50\/90 {
            background-color: rgba(217, 119, 6, 0.16) !important;
        }

        html.dark .content-area .bg-rose-50,
        html.dark .content-area .bg-rose-50\/70 {
            background-color: rgba(225, 29, 72, 0.16) !important;
        }

        html.dark .content-area .bg-emerald-50,
        html.dark .content-area .bg-teal-50 {
            background-color: rgba(16, 185, 129, 0.16) !important;
        }

        html.dark .content-area .bg-indigo-50,
        html.dark .content-area .bg-violet-50 {
            background-color: rgba(99, 102, 241, 0.16) !important;
        }

        html.dark .content-area .bg-slate-100,
        html.dark .content-area .bg-gray-100,
        html.dark .content-area .bg-zinc-100,
        html.dark .content-area .bg-slate-200,
        html.dark .content-area .bg-slate-200\/80,
        html.dark .content-area .bg-slate-200\/70,
        html.dark .content-area .bg-gray-200 {
            background-color: rgba(30, 41, 59, 0.88) !important;
        }

        html.dark .content-area .border-slate-100,
        html.dark .content-area .border-slate-200,
        html.dark .content-area .border-slate-300,
        html.dark .content-area .border-gray-100,
        html.dark .content-area .border-gray-200,
        html.dark .content-area .border-zinc-200,
        html.dark .content-area .border-sky-100,
        html.dark .content-area .border-sky-200 {
            border-color: rgba(51, 65, 85, 0.65) !important;
        }

        html.dark .content-area .border-orange-200,
        html.dark .content-area .border-amber-200,
        html.dark .content-area .border-amber-300 {
            border-color: rgba(245, 158, 11, 0.35) !important;
        }

        html.dark .content-area .border-rose-200 {
            border-color: rgba(244, 63, 94, 0.35) !important;
        }

        html.dark .content-area .border-emerald-200,
        html.dark .content-area .border-teal-200 {
            border-color: rgba(16, 185, 129, 0.35) !important;
        }

        html.dark .content-area .border-indigo-100,
        html.dark .content-area .border-indigo-200 {
            border-color: rgba(99, 102, 241, 0.35) !important;
        }

        html.dark .content-area .text-sky-700,
        html.dark .content-area .text-sky-600,
        html.dark .content-area .text-blue-700,
        html.dark .content-area .text-blue-600 {
            color: #38BDF8 !important;
        }

        html.dark .content-area .text-orange-800,
        html.dark .content-area .text-orange-700 {
            color: #FDBA74 !important;
        }

        html.dark .content-area .text-amber-900,
        html.dark .content-area .text-amber-800,
        html.dark .content-area .text-amber-700 {
            color: #FCD34D !important;
        }

        html.dark .content-area .text-rose-800,
        html.dark .content-area .text-rose-700 {
            color: #FDA4AF !important;
        }

        html.dark .content-area .text-emerald-800,
        html.dark .content-area .text-emerald-700 {
            color: #6EE7B7 !important;
        }

        html.dark .content-area .text-teal-800,
        html.dark .content-area .text-teal-700 {
            color: #5EEAD4 !important;
        }

        html.dark .content-area .text-indigo-800,
        html.dark .content-area .text-indigo-700 {
            color: #A5B4FC !important;
        }

        @keyframes rhoePageEnter {
            from {
                opacity: 0;
                transform: translateY(10px) scale(0.99);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        .content-area>*,
        .rhoe-enter {
            animation: rhoePageEnter 260ms cubic-bezier(0.16, 1, 0.3, 1) both;
        }

        html.dark .content-area .text-slate-900,
        html.dark .content-area .text-slate-800,
        html.dark .content-area .text-gray-900,
        html.dark .content-area .text-gray-800,
        html.dark .content-area .text-zinc-900,
        html.dark .content-area .text-zinc-800 {
            color: #F8FAFC !important;
        }

        html.dark .content-area .text-slate-700,
        html.dark .content-area .text-gray-700,
        html.dark .content-area .text-zinc-700 {
            color: #E2E8F0 !important;
        }

        html.dark .content-area .text-slate-600,
        html.dark .content-area .text-gray-600,
        html.dark .content-area .text-zinc-600 {
            color: #CBD5E1 !important;
        }

        html.dark .content-area .text-slate-500,
        html.dark .content-area .text-gray-500,
        html.dark .content-area .text-zinc-500 {
            color: #94A3B8 !important;
        }

        html.dark .content-area input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        html.dark .content-area select,
        html.dark .content-area textarea {
            background-color: #0F1E33 !important;
            border-color: rgba(71, 85, 105, 0.7) !important;
            color: #F1F5F9 !important;
        }

        html.dark .content-area input::placeholder,
        html.dark .content-area textarea::placeholder {
            color: #64748B !important;
        }

        @keyframes androidPopIn {
            0% {
                opacity: 0;
                transform: translateY(28px) scale(0.94);
            }

            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes androidWaveDot {

            0%,
            80%,
            100% {
                transform: translateY(0);
                opacity: 0.45;
            }

            40% {
                transform: translateY(-6px);
                opacity: 1;
            }
        }

        .android-wave-dot {
            animation: androidWaveDot 1.1s ease-in-out infinite;
        }

        .android-modal-anim {
            animation: androidPopIn 0.28s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .center-absen-glass {
        position: relative;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1.5px solid rgba(255, 255, 255, 0.75);
        box-shadow: 0 8px 24px rgba(14, 165, 233, 0.25), inset 0 2px 6px rgba(255, 255, 255, 0.85);
    }
    .center-absen-glass::after {
        content: '';
        position: absolute;
        inset: -20%;
        width: 55%;
        background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.65) 50%, transparent 80%);
        animation: center-logo-shine 4s ease-in-out infinite;
        pointer-events: none;
        border-radius: 9999px;
    }
    @keyframes center-logo-shine {
        0% { transform: translateX(-160%) rotate(15deg); }
        30%, 100% { transform: translateX(240%) rotate(15deg); }
    }
    @media (prefers-reduced-motion: reduce) {
        .center-absen-glass::after { animation: none; display: none; }
    }
</style>
    @livewireStyles
    <style>
        html, body, body :not(.fa):not(.fa-solid):not(.fa-regular):not(.fa-brands):not(.fas):not(.far):not(.fab):not(.material-symbols-rounded) {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Helvetica Neue", Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        .center-absen-glass {
        position: relative;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1.5px solid rgba(255, 255, 255, 0.75);
        box-shadow: 0 8px 24px rgba(14, 165, 233, 0.25), inset 0 2px 6px rgba(255, 255, 255, 0.85);
    }
    .center-absen-glass::after {
        content: '';
        position: absolute;
        inset: -20%;
        width: 55%;
        background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.65) 50%, transparent 80%);
        animation: center-logo-shine 4s ease-in-out infinite;
        pointer-events: none;
        border-radius: 9999px;
    }
    @keyframes center-logo-shine {
        0% { transform: translateX(-160%) rotate(15deg); }
        30%, 100% { transform: translateX(240%) rotate(15deg); }
    }
    @media (prefers-reduced-motion: reduce) {
        .center-absen-glass::after { animation: none; display: none; }
    }
</style>
    <style>
        /* Optimasi performa mobile: kurangi transisi & efek GPU berat */
        .android-modal-anim { animation: none !important; }
        html.sakti-lite *, html.sakti-lite *::before, html.sakti-lite *::after {
            transition-duration: 0.01ms !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }
        html.sakti-lite .shadow-lg,
        html.sakti-lite .shadow-xl,
        html.sakti-lite .shadow-2xl {
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08) !important;
        }
        .center-absen-glass {
        position: relative;
        overflow: hidden;
        background: rgba(255, 255, 255, 0.35);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border: 1.5px solid rgba(255, 255, 255, 0.75);
        box-shadow: 0 8px 24px rgba(14, 165, 233, 0.25), inset 0 2px 6px rgba(255, 255, 255, 0.85);
    }
    .center-absen-glass::after {
        content: '';
        position: absolute;
        inset: -20%;
        width: 55%;
        background: linear-gradient(105deg, transparent 20%, rgba(255, 255, 255, 0.65) 50%, transparent 80%);
        animation: center-logo-shine 4s ease-in-out infinite;
        pointer-events: none;
        border-radius: 9999px;
    }
    @keyframes center-logo-shine {
        0% { transform: translateX(-160%) rotate(15deg); }
        30%, 100% { transform: translateX(240%) rotate(15deg); }
    }
    @media (prefers-reduced-motion: reduce) {
        .center-absen-glass::after { animation: none; display: none; }
    }
</style>
