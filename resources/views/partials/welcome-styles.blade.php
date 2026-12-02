    <style>
        * {
            -webkit-tap-highlight-color: transparent;
        }

        body {
            font-family: 'MiSans', sans-serif;
        }

        /* ===== Starry Sky (Bintang Diam / Tidak Bergerak) ===== */
        .sky-canvas {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }

        .static-star {
            position: absolute;
            background: #ffffff;
            border-radius: 50%;
            pointer-events: none;
            animation: starTwinkle var(--twinkle-dur, 3s) ease-in-out infinite alternate;
        }

        @keyframes starTwinkle {
            0% {
                opacity: var(--min-op, 0.15);
                transform: scale(0.8);
            }

            100% {
                opacity: var(--max-op, 0.85);
                transform: scale(1.25);
                box-shadow: 0 0 5px rgba(255, 255, 255, 0.85);
            }
        }

        /* Bintang Berkilau Silang (Static Cross Glint) */
        .glint-star {
            position: absolute;
            width: 3px;
            height: 3px;
            background: #ffffff;
            border-radius: 50%;
            box-shadow: 0 0 6px rgba(186, 230, 253, 0.9);
            animation: glintPulse 4s ease-in-out infinite alternate;
        }

        .glint-star::before,
        .glint-star::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            background: rgba(186, 230, 253, 0.75);
            border-radius: 50%;
        }

        .glint-star::before {
            width: 12px;
            height: 1.5px;
        }

        .glint-star::after {
            width: 1.5px;
            height: 12px;
        }

        @keyframes glintPulse {
            0% {
                transform: scale(0.6) rotate(0deg);
                opacity: 0.2;
            }

            50% {
                transform: scale(1.1) rotate(45deg);
                opacity: 0.95;
            }

            100% {
                transform: scale(0.6) rotate(90deg);
                opacity: 0.2;
            }
        }

        /* ===== Komet Melayang / Bergerak ===== */
        .comet {
            position: absolute;
            width: 4px;
            height: 4px;
            background: #ffffff;
            border-radius: 50%;
            box-shadow: 0 0 10px 2px rgba(147, 197, 253, 0.95), 0 0 22px 6px rgba(56, 189, 248, 0.7);
            pointer-events: none;
            opacity: 0;
            z-index: 1;
        }

        .comet::before {
            content: '';
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            width: var(--tail-len, 150px);
            height: 2px;
            background: linear-gradient(90deg, rgba(255, 255, 255, 0.95) 0%, rgba(147, 197, 253, 0.75) 25%, rgba(56, 189, 248, 0.35) 60%, transparent 100%);
            box-shadow: 0 0 10px rgba(147, 197, 253, 0.6);
            border-radius: 50%;
        }

        @keyframes cometFlight {
            0% {
                transform: translate(0, 0) rotate(var(--angle, -35deg));
                opacity: 0;
            }

            8% {
                opacity: 1;
            }

            70% {
                opacity: 0.95;
            }

            100% {
                transform: translate(var(--travel-x, -700px), var(--travel-y, 500px)) rotate(var(--angle, -35deg));
                opacity: 0;
            }
        }

        .logo-hover {
            transition: transform .3s ease;
        }

        .logo-hover:hover {
            transform: scale(1.08) rotate(-2deg);
        }

        [x-cloak] {
            display: none !important;
        }

        /* ===== AUTO DAYTIME / LIGHT MODE ===== */
        html.portal-light body {
            background-color: #f0f9ff !important;
            color: #0f172a !important;
        }

        html.portal-light .portal-bg-layer {
            background: linear-gradient(180deg, #7dd3fc 0%, #bae6fd 32%, #e0f2fe 65%, #fef3c7 100%) !important;
        }

        #dayScenery {
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.5s ease;
        }

        html.portal-light #dayScenery {
            opacity: 1;
        }

        @keyframes cloudFloatSlow {

            0%,
            100% {
                transform: translateX(0px);
            }

            50% {
                transform: translateX(28px);
            }
        }

        @keyframes cloudFloatReverse {

            0%,
            100% {
                transform: translateX(0px);
            }

            50% {
                transform: translateX(-24px);
            }
        }

        .day-cloud-1 {
            animation: cloudFloatSlow 18s ease-in-out infinite;
        }

        .day-cloud-2 {
            animation: cloudFloatReverse 24s ease-in-out infinite;
        }

        .day-cloud-3 {
            animation: cloudFloatSlow 21s ease-in-out infinite;
        }

        html.portal-light #skyStars,
        html.portal-light #cometLayer {
            opacity: 0 !important;
            transition: opacity 0.4s ease;
        }

        html.portal-light header h1 {
            background-image: linear-gradient(to right, #0f172a, #0369a1, #0284c7) !important;
        }

        html.portal-light header h2 {
            color: #1e293b !important;
        }

        html.portal-light header p {
            color: #475569 !important;
        }

        html.portal-light header .bg-emerald-500\/15 {
            background-color: rgba(16, 185, 129, 0.12) !important;
            border-color: rgba(5, 150, 105, 0.3) !important;
            color: #047857 !important;
        }

        html.portal-light header .bg-white\/\[0\.04\] {
            background-color: rgba(255, 255, 255, 0.85) !important;
            border-color: rgba(148, 163, 184, 0.35) !important;
            color: #334155 !important;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.05);
        }

        html.portal-light header .bg-amber-500\/15 {
            background-color: rgba(245, 158, 11, 0.15) !important;
            border-color: rgba(217, 119, 6, 0.35) !important;
            color: #b45309 !important;
        }

        html.portal-light header .text-amber-300 {
            color: #b45309 !important;
        }

        html.portal-light .portal-topbar-mobile {
            background-color: rgba(255, 255, 255, 0.9) !important;
            border-color: rgba(148, 163, 184, 0.25) !important;
        }

        html.portal-light .portal-topbar-mobile .text-white {
            color: #0f172a !important;
        }

        html.portal-light .portal-topbar-mobile .text-slate-400,
        html.portal-light .portal-topbar-mobile .text-slate-300 {
            color: #475569 !important;
        }

        html.portal-light .portal-bottom-nav {
            background-color: rgba(255, 255, 255, 0.95) !important;
            border-color: rgba(148, 163, 184, 0.3) !important;
            box-shadow: 0 -8px 25px rgba(15, 23, 42, 0.08) !important;
        }

        html.portal-light .portal-cat-inactive {
            background-color: rgba(255, 255, 255, 0.85) !important;
            color: #334155 !important;
            border-color: rgba(148, 163, 184, 0.35) !important;
        }

        html.portal-light .portal-cat-inactive:hover {
            color: #0f172a !important;
            background-color: #ffffff !important;
        }

        html.portal-light .portal-footer {
            background-color: rgba(255, 255, 255, 0.85) !important;
            border-color: rgba(148, 163, 184, 0.35) !important;
            color: #334155 !important;
        }

        html.portal-light .portal-footer .portal-footer-sub {
            color: #475569 !important;
        }
    </style>
