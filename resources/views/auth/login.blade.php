<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Login | Laundry Station</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap"
        rel="stylesheet">

    <style>
        * { font-family: 'Inter', sans-serif; }

        body {
            background: #f1f5f9;
        }

        .main-card {
            animation: appear .7s ease;
        }

        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(25px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .form-input {
            transition: all .25s ease;
        }

        .form-input:focus {
            background: white;
            border-color: #6d8fbe;
            box-shadow: 0 0 0 4px rgba(109,143,190,.15);
        }

        .submit-btn {
            transition: all .25s ease;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(52,90,151,.25);
        }

        .submit-btn:active {
            transform: scale(.97);
        }

        .illustration {
            animation: float 5s ease-in-out infinite;
        }

        @keyframes float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-10px); }
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4 sm:p-6">

<div class="main-card flex w-full max-w-7xl min-h-[85vh]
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
                Smart Laundry Management
            </span>

            <h1 class="text-3xl lg:text-4xl font-extrabold
                leading-tight mt-4 mb-5">
                Easy and reliable
                laundry management.
            </h1>

            <p class="text-base lg:text-lg leading-8 text-blue-50">
                Easily manage your laundry, monitor order
                progress, and keep everything organized
                in one system.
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
        bg-white p-7 sm:p-12 lg:p-16">

        <div class="w-full max-w-md">

            <!-- MOBILE LOGO -->
            <div class="md:hidden text-center mb-8">
                <img src="{{ asset('images/logo.png') }}"
                    class="w-32 mx-auto mb-3" alt="Logo">

                <p class="text-sm text-gray-500">
                    Smart Laundry Management
                </p>
            </div>

            <div class="mb-9">
                <span class="text-sm text-[#345a97] font-bold
                    tracking-wider">
                    WELCOME BACK!
                </span>

                <h2 class="text-3xl sm:text-4xl font-extrabold
                    text-gray-800 mt-2 mb-3">
                    Welcome Back!
                </h2>

                <p class="text-gray-500">
                    Log in to continue using Laundry Station.
                </p>
            </div>

            <!-- SUCCESS -->
            @if(session('success'))
                <div class="mb-5 p-4 rounded-xl bg-green-50
                    text-green-700 text-sm flex gap-3 items-center">
                    <i class="fa-solid fa-circle-check"></i>
                    {{ session('success') }}
                </div>
            @endif

            <!-- ERROR -->
            @if($errors->any())
                <div class="mb-5 p-4 rounded-xl bg-red-50
                    text-red-600 text-sm">
                    <div class="font-semibold mb-1">
                        <i class="fa-solid fa-circle-exclamation mr-2"></i>
                        Login gagal
                    </div>

                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach

                    @if(session('pending_verification_email'))
                        <div class="mt-3 pt-2 border-t border-red-200">
                            <a href="{{ route('verification.notice') }}"
                                class="inline-flex items-center font-semibold text-[#345a97] hover:underline">
                                <i class="fa-solid fa-envelope mr-1"></i>
                                Kirim ulang link verifikasi ke {{ session('pending_verification_email') }}
                            </a>
                        </div>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('login.process') }}"
                id="loginForm">

                @csrf

                <!-- USERNAME -->
                <div class="mb-6">
                    <label class="block mb-2 font-semibold
                        text-gray-700 text-sm">
                        Username
                    </label>

                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            type="text"
                            name="username"
                            value="{{ old('username') }}"
                            placeholder="Enter your username"
                            autocomplete="username"
                            required
                            autofocus
                            class="form-input w-full pl-11 pr-4 py-4
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">
                    </div>
                </div>

                <!-- PASSWORD -->
                <div class="mb-5">
                    <label class="block mb-2 font-semibold
                        text-gray-700 text-sm">
                        Password
                    </label>

                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4
                            top-1/2 -translate-y-1/2 text-gray-400"></i>

                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                            class="form-input w-full pl-11 pr-12 py-4
                            rounded-xl bg-gray-100 border border-transparent
                            outline-none text-sm">

                        <button type="button"
                            onclick="togglePassword()"
                            class="absolute right-4 top-1/2
                            -translate-y-1/2 text-gray-500
                            hover:text-blue-700">

                            <i id="eyeIcon" class="fa-solid fa-eye"></i>
                        </button>
                    </div>

                    <div class="flex justify-between items-center mt-3">

                        <label class="flex gap-2 items-center
                            text-sm text-gray-500 cursor-pointer">

                            <input type="checkbox" name="remember"
                                value="1"
                                class="accent-[#345a97] w-4 h-4">

                            Remember me
                        </label>

                        <a href="{{ route('password.request') }}"
                            class="text-sm text-blue-700
                            hover:underline font-medium">
                            Forgot Password?
                        </a>
                    </div>
                </div>

                <!-- LOGIN BUTTON -->
                <button type="submit" id="loginButton"
                    class="submit-btn w-full bg-[#345a97]
                    hover:bg-[#294a80] text-white py-4 rounded-xl
                    font-bold text-base shadow-lg shadow-blue-100">

                    <span id="buttonText">
                        <i class="fa-solid fa-right-to-bracket mr-2"></i>
                        Log In
                    </span>
                </button>

                <!-- REGISTER -->
                <div class="text-center mt-8 text-sm text-gray-500">
                    Don't have an account?

                    <a href="{{ route('register') }}"
                        class="text-[#345a97] font-bold hover:underline">
                        Sign Up
                    </a>
                </div>

            </form>

            <div class="text-center mt-10 text-xs text-gray-400">
                Laundry Station © {{ date('Y') }}
            </div>

        </div>
    </section>
</div>

<script>
    function togglePassword() {
        const input = document.getElementById('password');
        const icon = document.getElementById('eyeIcon');

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    document.getElementById('loginForm').addEventListener('submit', function() {
        const button = document.getElementById('loginButton');

        button.disabled = true;
        button.innerHTML =
            '<i class="fa-solid fa-spinner fa-spin mr-2"></i> Logging in...';
        button.classList.add('opacity-75', 'cursor-not-allowed');
    });
</script>

</body>
</html>
