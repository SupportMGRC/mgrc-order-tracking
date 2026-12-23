{{-- PRF form styles, shared by the single PRF page and Bulk PRF. --}}
<style>
    .prf-document {
        font-family: Arial, sans-serif;
        padding: 1.5em;
        background-color: #fff;
        height: auto;
        width: 100%;
        max-width: 21cm;
        margin: 0 auto;
        box-sizing: border-box;
    }
    
    /* Content styles */
    .prf-header {
        margin-bottom: 8px;
    }
    
    /* .prf-section {
        margin-bottom: 10px;
    } */
    
    .small-text {
        font-size: 0.8rem;
        line-height: 1.4;
    }
    
    .xsmall-text {
        font-size: 0.75rem;
        line-height: 1.2;
    }
    
    /* Table styles */
    .w-100 {
        width: 100%;
    }
    
    .table-bordered {
        border-collapse: collapse;
        table-layout: fixed;
    }
    
    .table-bordered,
    .table-bordered th,
    .table-bordered td {
        border: 1px solid #000;
        word-wrap: break-word;
    }
    
    th, td {
        padding: 2px 4px;
    }
    
    .border-bottom {
        border-bottom-width: 1px !important;
        border-bottom-style: solid !important;
    }
    
    .border-dark {
        border-color: #000 !important;
    }
    
    .py-1 {
        padding-top: 4px;
        padding-bottom: 4px;
    }
    
    .mb-1 {
        margin-bottom: 0.25rem !important;
    }
    
    .mb-2 {
        margin-bottom: 0.5rem !important;
    }
    
    .mb-3 {
        margin-bottom: 0.75rem !important;
    }
    
    .mt-2 {
        margin-top: 0.5rem !important;
    }
    
    .ps-2 {
        padding-left: 0.5rem !important;
    }
    
    .doc-footer {
        font-size: 0.7rem;
        color: #333;
    }
    
    /* Responsive styles */
    @media (max-width: 768px) {
        .prf-document {
            padding: 0.75em;
            width: 100%;
        }
        
        .small-text {
            font-size: 0.75rem;
        }
        
        .xsmall-text {
            font-size: 0.7rem;
        }
        
        h4 {
            font-size: 1.2rem;
        }
        
        h5 {
            font-size: 1rem;
        }
        
        h6 {
            font-size: 0.9rem;
        }
        
        .row.justify-content-center .col-lg-7 {
            padding-left: 5px;
            padding-right: 5px;
        }
        
        .table-responsive {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        /* Adjust form layout for smaller screens */
        table tr td[width="20%"] {
            width: 25%;
        }
        
        table tr td[width="30%"] {
            width: 25%;
        }
        
        .prf-header .row .col-7 {
            padding-left: 0;
        }
    }
    
    @media (max-width: 576px) {
        .prf-document {
            padding: 0.5em;
        }
        
        .small-text {
            font-size: 0.7rem;
        }
        
        .xsmall-text {
            font-size: 0.65rem;
        }
        
        th, td {
            padding: 1px 2px;
        }
        
        h4 {
            font-size: 1.1rem;
        }
        
        h6 {
            font-size: 0.85rem;
        }
        
        .col-2 img {
            max-height: 45px !important;
        }
        
        /* Further adjust form layout for mobile screens */
        table tr td[width="20%"] {
            width: 30%;
        }
        
        .table-responsive-sm {
            display: block;
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
    }
    
    .controlled-copy-stamp {
        position: absolute;
        top: -30px;
        right: -5px;
        width: 260px;
        opacity: 1;
        z-index: 9999;
        pointer-events: none;
    }
</style>
