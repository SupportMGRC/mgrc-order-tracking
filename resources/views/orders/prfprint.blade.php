@extends('layouts.master')

@section('content')

<div class="row">
    <div class="col-12">
        <div class="page-title-box d-sm-flex align-items-center justify-content-between">
            <h4 class="mb-sm-0">Product Request Form</h4>
            <div class="page-title-right">
                <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="{{ route('orderhistory') }}">Order</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('orderdetails', $order->id) }}">Order Details</a></li>
                    <li class="breadcrumb-item active">Print PRF</li>
                </ol>
            </div>
        </div>
    </div>
</div>

<div class="row justify-content-center">
    <div class="col-lg-7 col-md-10 col-sm-12">
        <div class="card">
            <div class="card-body">
                <div class="prf-container">
                    <div class="d-flex justify-content-between align-items-center mb-4">
                        {{-- The breadcrumb links back too, but it is easy to miss up
                             there. This sits next to Print where the eye already is.
                             Outside #printSection, so the print CSS hides it. --}}
                        <a href="{{ route('orderdetails', $order->id) }}" class="btn btn-light">
                            <i class="ri-arrow-left-line align-bottom me-1"></i> Back to Order Details
                        </a>
                        <button class="btn btn-primary" onclick="window.print()">
                            <i class="ri-printer-line align-bottom me-1"></i> Print
                        </button>
                    </div>
                    
                    <div class="prf-document" id="printSection" style="position: relative;">
                        @include('orders.partials.prf-document', ['showSignButton' => true])
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media print {
        @page {
            size: A4 portrait;
            margin: 1cm;
        }
        
        body * {
            visibility: hidden;
        }
        
        #printSection, #printSection * {
            visibility: visible;
        }
        
        #printSection {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
            padding: 0 !important;
            margin: 0 !important;
        }
        
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        
        .card-body {
            padding: 0 !important;
        }
        
        .btn {
            display: none;
        }
        
        #openSignatureModal {
            display: none !important;
        }
        
        .prf-document {
            padding: 0 !important;
            border: none !important;
        }
        
        .controlled-copy-stamp {
            opacity: 1 !important;
            display: block !important;
        }
        
        .prf-header img {
            filter: grayscale(100%) contrast(200%);
        }
    }
</style>

@include('orders.partials.prf-styles')

<!-- E-Signature Modal -->
<div class="modal fade" id="signatureModal" tabindex="-1" aria-labelledby="signatureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="signatureModalLabel">Product Collection E-Signature</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form id="signatureForm">
                    @csrf
                    <div class="mb-3">
                        <label for="collectedBy" class="form-label">Collected by (Full Name) <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="collectedBy" name="collected_by" required>
                        <div class="invalid-feedback">Please enter your full name.</div>
                    </div>
                    
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <label for="signatureDate" class="form-label">Date <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="signatureDate" name="signature_date" 
                                data-provider="flatpickr" data-date-format="Y-m-d" required>
                            <div class="invalid-feedback">Please select a date.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="signatureTime" class="form-label">Time <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="signatureTime" name="signature_time" 
                                data-provider="flatpickr" data-date-format="h:i K" required>
                            <div class="invalid-feedback">Please select a time.</div>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label class="form-label">Signature <span class="text-danger">*</span></label>
                        <div class="signature-container">
                            <canvas id="signatureCanvas" class="border" style="width: 100%; height: 200px; touch-action: none;"></canvas>
                            <div class="mt-2">
                                <button type="button" class="btn btn-sm btn-secondary" id="clearSignature">
                                    <i class="ri-eraser-line"></i> Clear
                                </button>
                                <small class="text-muted ms-2">
                                    Use your mouse (computer) or finger (mobile/tablet) to sign
                                </small>
                            </div>
                        </div>
                        <div class="invalid-feedback" id="signatureError">Please provide your signature.</div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveSignature">
                    <i class="ri-save-line"></i> Save Signature
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.0.0/dist/signature_pad.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const modal = new bootstrap.Modal(document.getElementById('signatureModal'));
    const canvas = document.getElementById('signatureCanvas');
    const signaturePad = new SignaturePad(canvas, {
        backgroundColor: 'rgba(255, 255, 255, 0)',
        penColor: 'rgb(0, 0, 0)',
        velocityFilterWeight: 0.7,
        minWidth: 1,
        maxWidth: 3,
    });

    // Resize canvas
    function resizeCanvas() {
        const ratio = Math.max(window.devicePixelRatio || 1, 1);
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width * ratio;
        canvas.height = rect.height * ratio;
        canvas.getContext('2d').scale(ratio, ratio);
        signaturePad.clear();
    }

    // Open modal
    document.getElementById('openSignatureModal')?.addEventListener('click', function() {
        modal.show();
        
        // Initialize Flatpickr after modal is shown
        setTimeout(() => {
            initializeDateTimePickers();
            
            // Check if we're editing existing signature or creating new one
            const hasExistingSignature = {{ $order->signature_data ? 'true' : 'false' }};
            
            if (hasExistingSignature) {
                // Populate with existing data
                document.getElementById('collectedBy').value = '{{ $order->collected_by ?? '' }}';
                
                @if($order->signature_date)
                    const existingDate = new Date('{{ $order->signature_date->toISOString() }}');
                    const existingDateString = existingDate.toISOString().split('T')[0];
                    const existingTimeString = existingDate.toLocaleTimeString('en-US', {
                        hour: '2-digit',
                        minute: '2-digit',
                        hour12: true
                    });
                    
                    if (datePickerInstance) {
                        datePickerInstance.setDate(existingDateString);
                    }
                    if (timePickerInstance) {
                        timePickerInstance.setDate(existingTimeString);
                    }
                @else
                    updateDateTime();
                @endif
            } else {
                // New signature - use current date/time
                updateDateTime();
            }
            
            resizeCanvas(); // Resize canvas after modal is fully shown
        }, 300);
    });

    // Clear signature
    document.getElementById('clearSignature').addEventListener('click', function() {
        signaturePad.clear();
    });

    // Initialize Flatpickr for date and time fields
    let datePickerInstance = null;
    let timePickerInstance = null;
    
    function initializeDateTimePickers() {
        if (typeof flatpickr !== 'undefined') {
            // Initialize date picker
            datePickerInstance = flatpickr("#signatureDate", {
                dateFormat: "Y-m-d",
                allowInput: true,
                enableTime: false,
                time_24hr: false
            });
            
            // Initialize time picker
            timePickerInstance = flatpickr("#signatureTime", {
                enableTime: true,
                noCalendar: true,
                dateFormat: "h:i K",
                time_24hr: false,
                minuteIncrement: 15,
                allowInput: true
            });
        }
    }
    
    // Update date/time
    function updateDateTime() {
        const now = new Date();
        const dateString = now.toISOString().split('T')[0]; // YYYY-MM-DD format
        const timeString = now.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            hour12: true
        }); // 12-hour format with AM/PM
        
        // Set values using Flatpickr instances if available
        if (datePickerInstance) {
            datePickerInstance.setDate(dateString);
        } else {
            document.getElementById('signatureDate').value = dateString;
        }
        
        if (timePickerInstance) {
            timePickerInstance.setDate(timeString);
        } else {
            document.getElementById('signatureTime').value = timeString;
        }
    }

    // Save signature
    document.getElementById('saveSignature').addEventListener('click', function() {
        const collectedBy = document.getElementById('collectedBy').value.trim();
        const signatureDate = document.getElementById('signatureDate').value;
        const signatureTime = document.getElementById('signatureTime').value;
        
        const nameInput = document.getElementById('collectedBy');
        const dateInput = document.getElementById('signatureDate');
        const timeInput = document.getElementById('signatureTime');
        const signatureError = document.getElementById('signatureError');
        
        // Reset validation states
        nameInput.classList.remove('is-invalid');
        dateInput.classList.remove('is-invalid');
        timeInput.classList.remove('is-invalid');
        signatureError.style.display = 'none';
        
        let hasError = false;
        
        // Validate name
        if (!collectedBy) {
            nameInput.classList.add('is-invalid');
            hasError = true;
        }
        
        // Validate date
        if (!signatureDate) {
            dateInput.classList.add('is-invalid');
            hasError = true;
        }
        
        // Validate time
        if (!signatureTime) {
            timeInput.classList.add('is-invalid');
            hasError = true;
        }
        
        // Validate signature
        if (signaturePad.isEmpty()) {
            signatureError.style.display = 'block';
            hasError = true;
        }
        
        if (hasError) {
            return;
        }

        // Get signature data
        const signatureData = signaturePad.toDataURL();
        
        // Show loading state
        const saveBtn = this;
        const originalText = saveBtn.innerHTML;
        saveBtn.innerHTML = '<i class="ri-loader-4-line animate-spin"></i> Saving...';
        saveBtn.disabled = true;

        // Submit via AJAX
        fetch('{{ route("orders.signature", $order->id) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
            },
            body: JSON.stringify({
                collected_by: collectedBy,
                signature_data: signatureData,
                signature_date: signatureDate,
                signature_time: signatureTime
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update the form display - simply reload the page to show updated data
                window.location.reload();
            } else {
                throw new Error(data.message || 'Failed to save signature');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Error saving signature: ' + error.message);
        })
        .finally(() => {
            saveBtn.innerHTML = originalText;
            saveBtn.disabled = false;
        });
    });

    // Handle modal shown event
    document.getElementById('signatureModal').addEventListener('shown.bs.modal', function() {
        resizeCanvas();
        document.getElementById('collectedBy').focus();
    });

    // Handle window resize
    window.addEventListener('resize', resizeCanvas);
});
</script>

@endsection