<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Order Management') — Just Udhari Jewellery ERP</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/custom.css') }}?v={{ filemtime(public_path('css/custom.css')) }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
    <div class="erp-wrapper">
        @include('layouts.sidebar')

        <div id="erpSidebarBackdrop" class="erp-sidebar-backdrop"></div>

        <div class="erp-main">
            @include('layouts.navbar')

            <main class="erp-content">
                @yield('content')
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/common/notification.js') }}?v={{ filemtime(public_path('js/common/notification.js')) }}"></script>
    <script src="{{ asset('js/common/ajax.js') }}?v={{ filemtime(public_path('js/common/ajax.js')) }}"></script>
    <script src="{{ asset('js/common/validation.js') }}?v={{ filemtime(public_path('js/common/validation.js')) }}"></script>
    <script src="{{ asset('js/common/calculation.js') }}?v={{ filemtime(public_path('js/common/calculation.js')) }}"></script>
    <script src="{{ asset('js/common/modal.js') }}?v={{ filemtime(public_path('js/common/modal.js')) }}"></script>
    <script src="{{ asset('js/common/attachments.js') }}?v={{ filemtime(public_path('js/common/attachments.js')) }}"></script>
    <script src="{{ asset('js/custom.js') }}?v={{ filemtime(public_path('js/custom.js')) }}"></script>
    @stack('scripts')
    <x-loading-spinner />
</body>
</html>
