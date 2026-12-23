@extends('layouts.master')

@section('content')

<div class="row prf-bulk-screen-only">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">Bulk PRF</h4>
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('orderhistory') }}">Order History</a></li>
                    <li class="breadcrumb-item active">Bulk PRF</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="card prf-bulk-screen-only prf-bulk-toolbar">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h5 class="mb-1">{{ $period }}</h5>
            <div class="text-muted">
                {{ $orders->count() }} delivered {{ \Illuminate\Support\Str::plural('order', $orders->count()) }}, by {{ $fieldLabel }}
            </div>
        </div>
        @if($orders->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-3">
            <span class="text-muted">To get one PDF, click Print and choose "Save as PDF".</span>
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="ri-printer-line align-bottom me-1"></i> Print
            </button>
        </div>
        @endif
    </div>
</div>

@forelse($orders as $order)
    <div class="prf-bulk-page">
        <div class="prf-document">
            @include('orders.partials.prf-document')
        </div>
    </div>
@empty
    <div class="card">
        <div class="card-body text-center text-muted py-5">No delivered orders in this period.</div>
    </div>
@endforelse

@include('orders.partials.prf-styles')

<style>
    .prf-bulk-toolbar {
        position: sticky;
        top: 80px;
        z-index: 10;
    }

    .prf-bulk-page {
        max-width: 21cm;
        margin: 0 auto 1.5rem;
        background-color: #fff;
        box-shadow: 0 1px 2px rgba(56, 65, 74, 0.15);
    }

    @media print {
        @page {
            size: A4 portrait;
            margin: 1cm;
        }

        /* Everything around the forms is removed rather than hidden, so it
           takes no space and each form can start on its own page. */
        #page-topbar,
        .navbar-menu,
        .sidebar-background,
        .vertical-overlay,
        .footer,
        .customizer-setting,
        #preloader,
        #theme-settings-offcanvas,
        .modal,
        .modal-backdrop,
        .toastify,
        .prf-bulk-screen-only {
            display: none !important;
        }

        html,
        body {
            background: #fff !important;
        }

        #layout-wrapper,
        .main-content,
        .page-content,
        .page-content > .container-fluid {
            display: block !important;
            width: auto !important;
            max-width: none !important;
            min-height: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: visible !important;
        }

        .prf-bulk-page {
            max-width: none;
            margin: 0;
            box-shadow: none;
        }

        .prf-bulk-page + .prf-bulk-page {
            break-before: page;
        }

        .prf-document {
            max-width: none;
            padding: 0 !important;
        }

        .prf-header img {
            filter: grayscale(100%) contrast(200%);
        }

        /* An order too long for one page runs on to the next without cutting
           a row in half. */
        .prf-document .table-responsive {
            overflow: visible !important;
        }

        .prf-document tr {
            break-inside: avoid;
        }

        .prf-document .prf-section:last-child {
            break-inside: avoid;
        }
    }
</style>

@endsection

@section('script')
<script>
    // Browsers suggest the page title as the PDF file name.
    document.title = @json($fileName);
</script>
@endsection
