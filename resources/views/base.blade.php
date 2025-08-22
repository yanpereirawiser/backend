<!DOCTYPE html>
<html lang="pt-br">
<head>

    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>@yield('title', 'Sistema Nacional Gás')</title>

</head>
<body class="bg-gray-100 text-gray-900 min-h-screen flex flex-col">
    @yield('content')

    <footer class="text-center text-sm text-gray-600 mt-6 mb-4">
        © {{ date('Y') }} Nacional Gás. Todos os direitos reservados.
    </footer>
</body>
</html>
