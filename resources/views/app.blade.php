<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <title>{{ app_brand_name(request()->routeIs('customer.dashboard') ? ($customer_page_title ?? null) : ($admin_page_title ?? null)) }}</title>
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="application-name" content="{{ config('app.name') }}">
    <link rel="apple-touch-icon" href="{{ asset(config('app.brand_logo')) }}">
    <link rel="icon" type="image/png" href="{{ asset(config('app.brand_logo')) }}">
    <link rel="manifest" href="{{ route('app.manifest') }}">
    <meta name="theme-color" content="#121212">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- Module Styles -->
    @foreach(\App\Services\Module\ModuleFacade::allStyles() as $name => $path)
        <link rel="stylesheet" href="/modules/styles/{{ $name }}">
    @endforeach

    @vite('resources/scripts/main.js')
</head>

<body
    class="h-full overflow-hidden bg-gray-50 font-base
    @if(isset($current_theme)) theme-{{ $current_theme }} @else theme-{{get_app_setting('admin_portal_theme') ?? 'invoiceshelf'}} @endif ">

    <!-- Module Scripts -->
    @foreach (\App\Services\Module\ModuleFacade::allScripts() as $name => $path)
        @if (\Illuminate\Support\Str::startsWith($path, ['http://', 'https://']))
            <script type="module" src="{!! $path !!}"></script>
        @else
            <script type="module" src="/modules/scripts/{{ $name }}"></script>
        @endif
    @endforeach

    <script type="module">
        @if(isset($customer_logo))

        window.customer_logo = "/storage/{{$customer_logo}}"

        @endif
        @if(isset($login_page_logo))

        window.login_page_logo = "/storage/{{$login_page_logo}}"

        @endif
        @if(isset($login_page_heading))

        window.login_page_heading = "{{$login_page_heading}}"

        @endif
        @if(isset($login_page_description))

        window.login_page_description = "{{$login_page_description}}"

        @endif
        @if(isset($copyright_text))

        window.copyright_text = "{{$copyright_text}}"

        @endif

        @if(config('app.env') === 'demo')
            window.demo_mode = true
        @endif

        window.InvoiceShelf.start()
    </script>
</body>

</html>
