<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Register | Laundry Station</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <style>
        * {
            font-family: 'Inter', sans-serif;
            box-sizing: border-box;
        }

        body {
            background: #f1f5f9;
            margin: 0;
        }

        /* KARTU UTAMA */
        .main-card {
            height: min(900px, calc(100svh - 48px));
            min-height: 0;
            max-height: 900px;
            animation: appear .7s ease;
            flex-shrink: 0;
        }

        /* ANIMASI */
        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* INPUT */
        .form-input {
            transition: all .25s ease;
        }

        .form-input:focus {
            background: white;
            border-color: #6d8fbe;
            box-shadow: 0 0 0 4px rgba(109, 143, 190, .15);
        }

        /* PANEL KANAN */
        .main-card section:last-child {
            padding: 20px 38px;
        }

        .main-card section:last-child>div {
            max-width: 410px;
        }

        /* JUDUL */
        .main-card h2 {
            font-size: 27px;
        }

        .main-card section:last-child>div>div:first-child {
            margin-bottom: 16px;
        }

        /* JARAK FORM */
        #registerForm>div {
            margin-bottom: 9px !important;
        }

        /* LABEL */
        #registerForm label {
            margin-bottom: 4px !important;
            font-size: 12px;
        }

        /* KOLOM INPUT */
        #registerForm input:not([type="checkbox"]) {
            padding-top: 10px;
            padding-bottom: 10px;
            font-size: 12px;
            border-radius: 10px;
        }

        /* KETERANGAN EMAIL */
        #registerForm p {
            font-size: 10px;
            margin-top: 3px;
        }

        /* INDIKATOR PASSWORD */
        #registerForm .h-1 {
            height: 3px;
        }

        /* TOMBOL */
        #registerButton {
            padding: 12px;
            font-size: 13px;
            border-radius: 10px;
        }

        /* ILUSTRASI */
        .illustration {
            animation: float 5s ease-in-out infinite;
        }

        @keyframes float {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-10px);
            }
        }

        /* LAPTOP DENGAN LAYAR PENDEK */
        @media (min-width: 768px) and (max-height: 800px) {
            .main-card section:last-child {
                padding: 10px 28px;
            }

            .main-card h2 {
                font-size: 23px;
            }

            #registerForm>div {
                margin-bottom: 6px !important;
            }

            #registerForm input:not([type="checkbox"]) {
                padding-top: 8px;
                padding-bottom: 8px;
            }

            #registerButton {
                padding: 10px;
            }
        }

        /* HP: BOLEH SCROLL AGAR SEMUA FORM TETAP TERJANGKAU */
        @media (max-width: 767px) {
            body {
                height: auto;
                min-height: 100svh;
                overflow-y: auto;
                padding: 16px;
            }

            .main-card {
                height: auto;
                min-height: 0;
                max-height: none;
            }

            .main-card section:last-child {
                padding: 28px 22px;
            }
        }
    </style>

</head>

<body class="h-screen overflow-hidden flex items-center justify-center p-4">

    <div class="main-card flex w-full max-w-7xl
    bg-white shadow-2xl rounded-[30px] overflow-hidden">

        <!-- LEFT SIDE -->
        <section class="hidden md:flex md:w-1/2 bg-[#6d8fbe]
        text-white p-12 lg:p-16 relative overflow-hidden flex-col">

            <div class="absolute w-80 h-80 bg-white opacity-10
            rounded-full -top-32 -left-20"></div>

            <div class="absolute w-96 h-96 bg-blue-300 opacity-20
            rounded-full -bottom-48 -right-32"></div>

            <div class="relative z-10">
                <img src="{{ asset('images/logo.png') }}"
                    class="w-40 lg:w-44 mx-auto mb-10"
                    alt="Laundry Station Logo">
            </div>

            <div class="relative z-10 pr-12 lg:pr-24 mt-4">
                <span class="text-xs font-semibold tracking-[3px]
                text-blue-100 uppercase">
                    Join Our Community
                </span>

                <h1 class="text-3xl lg:text-4xl font-extrabold
                leading-tight mt-4 mb-5">
                    Easy and reliable
                    laundry management.
                </h1>

                <p class="text-base lg:text-lg leading-8 text-blue-50">
                    Create your account and enjoy an easier
                    laundry experience with Laundry Station.
                </p>
            </div>

            <img src="{{ asset('images/mesin cc.png') }}"
                class="illustration absolute bottom-[-35px] right-[-25px]
            w-[300px] lg:w-[380px] z-0"
                alt="Laundry Machine">

            <div class="relative z-10 mt-auto pt-8 text-xs text-blue-100">
                © {{ date('Y') }} Laundry Station. All rights reserved.
            </div>
        </section>

        <!-- RIGHT SIDE -->
        <section class="w-full md:w-1/2 flex justify-center items-center
        bg-white">

            <div class="w-full max-w-md">

                <!-- MOBILE LOGO -->
                <div class="md:hidden text-center mb-6">
                    <img src="{{ asset('images/logo.png') }}"
                        class="w-28 mx-auto mb-2" alt="Logo">
                </div>

                <div class="mb-7">
                    <span class="text-sm text-[#345a97] font-bold
                    tracking-wider">
                        NEW ACCOUNT
                    </span>

                    <h2 class="text-3xl font-extrabold text-gray-800 mt-2">
                        Create Your Profile
                    </h2>

                    <p class="text-gray-500 text-sm mt-2">
                        Join the Laundry Station ecosystem today.
                    </p>
                </div>

                <!-- SUCCESS -->
                @if(session('success'))
                <div class="mb-4 p-3 rounded-xl bg-green-50
                    text-green-700 text-sm">
                    {{ session('success') }}
                </div>
                @endif

                <!-- ERRORS -->
                @if($errors->any())
                <div class="mb-4 p-4 rounded-xl bg-red-50
                    text-red-600 text-sm">

                    <div class="font-bold mb-2">
                        <i class="fa-solid fa-circle-exclamation mr-2"></i>
                        Please check your information.
                    </div>

                    @foreach($errors->all() as $error)
                    <p class="mb-1">• {{ $error }}</p>
                    @endforeach
                </div>
                @endif

                <form method="POST" action="{{ route('register.store') }}"
                    id="registerForm">

                    @csrf

                    <!-- FULL NAME -->
                    <div class="mb-4">
                        <label class="block mb-2 text-sm font-semibold
                        text-gray-700">
                            Full Name
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-user absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input type="text" name="name"
                                value="{{ old('name') }}"
                                placeholder="Enter your full name"
                                autocomplete="name"
                                required
                                class="form-input w-full pl-11 pr-4 py-3.5
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">
                        </div>
                    </div>

                    <!-- PHONE -->
                    <div class="mb-4">
                        <label class="block mb-2 text-sm font-semibold
                        text-gray-700">
                            Phone Number
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-phone absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input type="tel" name="phone"
                                value="{{ old('phone') }}"
                                placeholder="Enter your phone number"
                                autocomplete="tel"
                                required
                                class="form-input w-full pl-11 pr-4 py-3.5
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">
                        </div>
                    </div>

                    <!-- EMAIL -->
                    <div class="mb-4">
                        <label class="block mb-2 text-sm font-semibold
                        text-gray-700">
                            Email Address
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-envelope absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input type="email" name="email"
                                value="{{ old('email') }}"
                                placeholder="Enter your email address"
                                autocomplete="email"
                                required
                                class="form-input w-full pl-11 pr-4 py-3.5
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">
                        </div>

                        <p class="text-xs text-gray-400 mt-1">
                            Link verifikasi akan dikirim ke email ini sebelum Anda dapat login.
                        </p>
                    </div>

                    <!-- USERNAME -->
                    <div class="mb-4">
                        <label class="block mb-2 text-sm font-semibold
                        text-gray-700">
                            Username
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-at absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input type="text" name="username"
                                value="{{ old('username') }}"
                                placeholder="Create your username"
                                autocomplete="username"
                                required
                                class="form-input w-full pl-11 pr-4 py-3.5
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">
                        </div>
                    </div>

                    <!-- PASSWORD -->
                    <div class="mb-4">
                        <label class="block mb-2 text-sm font-semibold
                        text-gray-700">
                            Password
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-lock absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input type="password" id="password"
                                name="password"
                                placeholder="Create your password"
                                autocomplete="new-password"
                                required
                                minlength="8"
                                class="form-input w-full pl-11 pr-12 py-3.5
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">

                            <button type="button"
                                onclick="togglePassword('password','eyePassword')"
                                class="absolute right-4 top-1/2
                            -translate-y-1/2 text-gray-500">

                                <i id="eyePassword" class="fa-solid fa-eye"></i>
                            </button>
                        </div>

                        <!-- PASSWORD STRENGTH -->
                        <div class="mt-3">
                            <div class="flex gap-1.5">
                                <div id="bar1" class="h-1 flex-1 rounded-full bg-gray-200"></div>
                                <div id="bar2" class="h-1 flex-1 rounded-full bg-gray-200"></div>
                                <div id="bar3" class="h-1 flex-1 rounded-full bg-gray-200"></div>
                                <div id="bar4" class="h-1 flex-1 rounded-full bg-gray-200"></div>
                            </div>

                            <p id="strengthText" class="text-xs text-gray-400 mt-2">
                                Minimal 8 karakter.
                            </p>
                        </div>
                    </div>

                    <!-- CONFIRM PASSWORD -->
                    <div class="mb-6">
                        <label class="block mb-2 text-sm font-semibold
                        text-gray-700">
                            Confirm Password
                        </label>

                        <div class="relative">
                            <i class="fa-solid fa-lock absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                            <input type="password" id="passwordConfirmation"
                                name="password_confirmation"
                                placeholder="Confirm your password"
                                autocomplete="new-password"
                                required
                                class="form-input w-full pl-11 pr-12 py-3.5
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">

                            <button type="button"
                                onclick="togglePassword('passwordConfirmation','eyeConfirm')"
                                class="absolute right-4 top-1/2
                            -translate-y-1/2 text-gray-500">

                                <i id="eyeConfirm" class="fa-solid fa-eye"></i>
                            </button>
                        </div>

                        <p id="matchText" class="text-xs mt-2 text-gray-400">
                            Masukkan ulang password kamu.
                        </p>
                    </div>

                    <!-- REGISTER BUTTON -->
                    <button type="submit" id="registerButton"
                        class="submit-btn w-full bg-[#345a97]
                    hover:bg-[#294a80] text-white py-4 rounded-xl
                    font-bold text-base shadow-lg shadow-blue-100">

                        <span id="buttonText">
                            <i class="fa-solid fa-user-plus mr-2"></i>
                            Create Account
                        </span>
                    </button>

                    <!-- LOGIN -->
                    <div class="text-center mt-7 text-sm text-gray-500">
                        Already have an account?

                        <a href="{{ route('login') }}"
                            class="text-[#345a97] font-bold hover:underline">
                            Log In
                        </a>
                    </div>

                </form>

                <div class="text-center mt-7 text-xs text-gray-400">
                    Laundry Station © {{ date('Y') }}
                </div>

            </div>
        </section>
    </div>

    <script>
        // SHOW / HIDE PASSWORD
        function togglePassword(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);

            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // PASSWORD STRENGTH
        const password = document.getElementById('password');
        const strengthText = document.getElementById('strengthText');

        password.addEventListener('input', function() {
            const value = password.value;

            let strength = 0;

            if (value.length >= 8) strength++;
            if (/[A-Z]/.test(value)) strength++;
            if (/[0-9]/.test(value)) strength++;
            if (/[^A-Za-z0-9]/.test(value)) strength++;

            const messages = [
                'Password belum diisi.',
                'Password lemah.',
                'Password cukup.',
                'Password bagus.',
                'Password sangat kuat.'
            ];

            strengthText.textContent = messages[strength];

            for (let i = 1; i <= 4; i++) {
                const bar = document.getElementById('bar' + i);

                bar.style.backgroundColor =
                    i <= strength ?
                    (strength <= 1 ? '#ef4444' :
                        strength === 2 ? '#f59e0b' :
                        '#22c55e') :
                    '#e5e7eb';
            }

            checkPasswordMatch();
        });

        // PASSWORD MATCH
        const confirmation = document.getElementById('passwordConfirmation');
        const matchText = document.getElementById('matchText');

        function checkPasswordMatch() {
            if (!confirmation.value) {
                matchText.textContent = 'Masukkan ulang password kamu.';
                matchText.style.color = '#9ca3af';
                return;
            }

            if (password.value === confirmation.value) {
                matchText.innerHTML =
                    '<i class="fa-solid fa-circle-check mr-1"></i> Password cocok.';
                matchText.style.color = '#16a34a';
            } else {
                matchText.innerHTML =
                    '<i class="fa-solid fa-circle-xmark mr-1"></i> Password tidak cocok.';
                matchText.style.color = '#ef4444';
            }
        }

        confirmation.addEventListener('input', checkPasswordMatch);

        // SUBMIT LOADING
        document.getElementById('registerForm')
            .addEventListener('submit', function(event) {

                if (password.value !== confirmation.value) {
                    event.preventDefault();
                    checkPasswordMatch();
                    confirmation.focus();
                    return;
                }

                const button = document.getElementById('registerButton');

                button.disabled = true;
                button.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Creating account...';

                button.classList.add('opacity-75', 'cursor-not-allowed');
            });
    </script>

</body>

</html>