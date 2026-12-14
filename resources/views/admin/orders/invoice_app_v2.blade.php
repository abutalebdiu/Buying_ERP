@php
    $logo = getFilePath('logoIcon') . '/favicon.png';
@endphp

<!DOCTYPE html>
<html>

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>TETRA Technology Ltd.</title>
    <style>
        @page {
            margin-top: 170px;
            margin-bottom: 125px;
        }

        .page-break {
            page-break-after: always;
            page-break-after: auto;
        }

        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
        }

        header {
            position: fixed;
            top: -160px;
            left: 0;
            right: 0;
            text-align: center;
            padding: 5px 20px !important;
        }

        header .header-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        header .header-container .logo {
            max-width: 100px;
            margin-bottom: 10px;
            margin-left: -20px !important;
        }

        header .header-container h1 {
            display: block;
            font-size: 24px;
            font-weight: normal;
            text-align: right;
            box-sizing: border-box;
            margin-top: -50px !important;
        }

        header .header-container .header-hr {
            position: relative;
            border: none;
            border-top: 2px solid #e21010;
            margin: -10px 0 10px 0;
            width: 100%;
        }

        header .header-container .header-hr::after {
            content: "";
            position: absolute;
            top: -2px;
            left: 0;
            right: 0;
            width: 60%;
            height: 3px;
            background-color: #ffffff !important;
            z-index: 1;
        }

        header .header-container h1 .logo-red {
            color: #e21010;
        }

        .watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            opacity: 0.1;
            font-size: 5rem;
            color: #000;
            z-index: -1;
            text-align: center;
            width: 100%;
        }

        .watermark img {
            width: 300px;
            height: auto;
            opacity: ;
        }

        .site-watermark {
            position: fixed;
            top: 50%;
            left: -350px;
            transform: rotate(-90deg);
            color: #555555;
            font-weight: bold;
            font-size: 25px;
            opacity: 0.2;
            letter-spacing: 1px;
            white-space: nowrap;
            font-style: italic;
        }

        main {
            padding: 10px 20px !important;
            margin-top: 0 !important;
        }

        main table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            line-height: 1.5;
        }

        .customer-info {
            margin-bottom: 30px;
        }

        footer {
            position: fixed;
            bottom: -115px;
            left: 0;
            right: 0;
            width: 100%;
            padding: 10px 0;
        }

        footer p {
            margin: 0px;
            font-size: 10px;
            text-align: left;
            line-height: 1;
            color: #777;
            padding: 2px 0px;
        }

        footer p strong {
            font-weight: bold;
            color: #1466ff;
        }

        footer p a {
            text-decoration: none;
            color: #777;
        }

        footer hr.hr-footer {
            border-bottom: 0;
            border-top: 1px dashed #000;
        }
    </style>
</head>

<body>
    <header>
        <div class="header-container">
            <div class="logo">
                <img src="{{ public_path($logo) }}" alt="Logo">
            </div>
            <h1><span class="logo-red">TETRA</span><span style="color:rgb(73, 180, 230);"> Technology Ltd.</span></h1>
            <hr class="header-hr">
            <h2 style="margin: 0;padding:0;text-align:right;color:#1466ff;">M<span
                    style="color:rgb(233, 0, 0);letter-spacing: -1px;">N</span>S Corporation</h2>
        </div>
    </header>

    <main>
        <div class="watermark">
            <img src="{{ public_path($logo) }}" alt="Watermark">
        </div>

        <div class="site-watermark">
            Your Ever-Lasting Satisfaction, Our Life-long Pursuit !
        </div>

        @yield('content')
    </main>

    <footer>
        <hr class="hr-footer">
        <p><strong>Head Office:</strong> House# 7 (2-A), Road# 14/C, Sector# 4, Uttara,
            Dhaka-1230,
            Bangladesh
            Tel: +88 02 48961697, Cell: 01622225533, 01716848937 </p>
        <p><strong>Chittagong Office:</strong> South Khulshi, zakir hosen society, House# 19, Ground floor, Road# 3,
            Chittagong, Cell: +8801622225522</p>
        <p><a href="https://tetramns.com">www:tetramns.com</a></p>
        <p><strong>Sri Lanka Office:</strong> LDM Technology (pvt) Ltd, 228/2 Athurugiria Road, Malapalla, Kottawa
            Colombo, Sri Lanka, Cell: +94766015454</p>

    </footer>
</body>

</html>
