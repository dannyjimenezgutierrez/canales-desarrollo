<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @yield('htmlid')>
<head>

    <meta charset="utf-8">
    <title>{{ config('app.name', 'Aplicacion') }}</title>
    <meta name="description" content="">
    <meta name="author" content="">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <!-- #CSS Links -->
    <!-- Basic Styles -->
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/bootstrap.min.css') !!}">
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/font-awesome.min.css') !!}">
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('js/plugin/fontawesome-iconpicker/fontawesome-iconpicker.css') !!}">

    <!-- SmartAdmin Styles : Caution! DO NOT change the order -->
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/smartadmin-production-plugins.min.css') !!}">
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/smartadmin-production.min.css') !!}">
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/smartadmin-skins.min.css') !!}">

    <!-- SmartAdmin RTL Support -->
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/smartadmin-rtl.min.css') !!}">

    {{--<link rel="stylesheet" type="text/css" media="screen" href="https://cdn.datatables.net/1.10.18/css/dataTables.bootstrap.min.css">--}}

    {{--<link rel="stylesheet" type="text/css" media="screen" href="https://cdn.datatables.net/buttons/1.5.6/css/buttons.dataTables.min.css">--}}

    {{--<link rel="stylesheet" type="text/css" media="screen" href="https://cdn.datatables.net/responsive/2.2.2/css/responsive.bootstrap.min.css">--}}


    {{--<link rel="stylesheet" type="text/css" media="screen" href="https://cdn.datatables.net/buttons/1.5.6/css/buttons.bootstrap.min.css">--}}


    {{--<link rel="stylesheet" type="text/css" media="screen" href="https://cdn.datatables.net/select/1.3.0/css/select.dataTables.min.css">--}}

    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('js/plugin/datatables/datatables.min.css') !!}">
    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/compassbank.css') !!}">



    <!-- #FAVICONS -->
    <link rel="shortcut icon" href="{!! asset('img/favicon/favicon.ico') !!}" type="image/x-icon">
    <link rel="icon" href="{!! asset('img/favicon/favicon.ico') !!}" type="image/x-icon">

    <!-- #GOOGLE FONT -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Open+Sans:400italic,700italic,300,400,700">

    <link rel="stylesheet" type="text/css" media="screen" href="{!! asset('css/sweetalert2-11_26_3/sweetalert2.min.css') !!}">
    
    <style>
        span.selection > span {
            padding-left: 5px;
        }
    </style>


</head>
@yield('content')
</html>
