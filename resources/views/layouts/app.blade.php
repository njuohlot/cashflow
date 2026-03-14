<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Cashflow') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <style>
         main{
    max-width: 50%;
    margin: auto;
    padding: 80px 0px;
}
.bg-white{
   box-shadow: rgba(149, 157, 165, 0.2) 0px 8px 24px !important; 
}
.dash{
    display: flex;
    align-items: center;
    justify-content: center;
}
a{
       display: inline-block;
        padding: 10px 20px;
        border-radius: 50px;
        border: none;
        background: linear-gradient(135deg, #6366f1, #4f46e5) !important;
        color: #ffffff !important;
        font-weight: 500;
        font-family: Arial, sans-serif;
        cursor: pointer;
        box-shadow: 0 4px 12px rgba(99,102,241,0.3);
        transition: all 0.3s ease;
}
        </style>
    </head>
    <body class="font-sans antialiased">
        <div class="min-h-screen bg-gray-100">
           

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-white shadow">
                    <div class="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main>
                {{ $slot }}
            </main>
        </div>

    </body>
</html>
