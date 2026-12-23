{{--
    One Product Request Form. Used by the single PRF page (orders.prfprint) and
    by Bulk PRF (orders.prfbulk), so both always print the same form.

    Needs:    $order with customer, user and products loaded
    Optional: $showSignButton - show the E-Sign / Edit Signature button. The
              button opens a modal that exists on the single page only.
--}}
<!-- PRF Header -->
<div class="prf-header d-flex" style="height: 70px; border: 1px solid black; position: relative;">
    <!-- Left Section (Logo + Text) -->
    <div class="d-flex p-1" style="width: 155px; border-right: 1px solid black;">
        <img src="{{ asset('assets/images/mgrc/logo_title_mgrc.png') }}" alt="MGRC Logo" class="img-fluid" style="height: 100%;">
    </div>
    <!-- Right Section (Title) -->
    <div class="flex-grow-1 d-flex align-items-center justify-content-center pe-5">
        <h5 class="fw-bold m-0">PRODUCT REQUEST FORM</h5>
    </div>
</div>
<!-- Controlled Copy Stamp Overlay (always on top) -->
{{-- <img src="{{ asset('assets/images/mgrc/controlledcopy.png') }}" alt="Controlled Copy" class="controlled-copy-stamp"> --}}

<!-- Customer Details Section -->
<div class="prf-section mb-2">
    <div class="fw-bold small-text">A: Customer Details</div>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Customer Name</td>
            <td width="80%" colspan="3" class="small-text border-bottom border-dark">{{ $order->customer->name ?? 'N/A' }}</td>
        </tr>
    </table>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Email</td>
            <td width="30%" class="small-text border-bottom border-dark">{{ $order->customer->email ?? 'N/A' }}</td>
            <td width="10%" class="small-text text-center">Phone <br>Number</td>
            <td width="40%" class="small-text border-bottom border-dark">{{ $order->customer->phone ?? $order->customer->phoneNo ?? 'N/A' }}</td>
        </tr>
    </table>
    
    
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Order Date</td>
            <td width="30%" class="small-text border-bottom border-dark">{{ $order->order_date ? $order->order_date->format('d/m/Y') : 'N/A' }}</td>
            <td width="10%" class="small-text text-center">Order<br>Time</td>
            <td width="40%" class="small-text border-bottom border-dark">{{ $order->order_time ? $order->order_time->format('h:i A') : 'N/A' }}</td>
        </tr>
    </table>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Delivery Type</td>
            <td width="80%" class="small-text">
                <span class="me-4">
                    <input type="checkbox" disabled {{ $order->delivery_type === 'delivery' ? 'checked' : '' }}>
                    <span class="ms-1">Delivery</span>
                </span>
                <span>
                    <input type="checkbox" disabled {{ $order->delivery_type === 'self_collect' ? 'checked' : '' }}>
                    <span class="ms-1">Self Collect</span>
                </span>
            </td>
        </tr>
    </table>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Delivery Address</td>
            <td width="80%" class="small-text border-bottom border-dark">{{ $order->delivery_address ?? 'N/A' }}</td>
        </tr>
    </table>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Delivery Date</td>
            <td width="30%" class="small-text border-bottom border-dark">{{ $order->pickup_delivery_date ? $order->pickup_delivery_date->format('d/m/Y') : 'N/A' }}</td>
            <td width="10%" class="small-text text-center">Delivery<br>Time</td>
            <td width="40%" class="small-text border-bottom border-dark">
                {{ $order->pickup_delivery_time ? $order->pickup_delivery_time->format('h:i A') : 'N/A' }}
            </td>
        </tr>
    </table>
    
    <table class="w-100 mb-4">
        <tr>
            <td width="20%" class="small-text">Notes</td>
            <td width="80%" class="small-text border-bottom border-dark">{{ $order->remarks ?? 'N/A' }}</td>
        </tr>
    </table>
    
    <!-- Product List Table -->
    <div class="mb-2">
        <div class="small-text fw-bold mb-2">Products Requested:</div>
        <div class="table-responsive">
            <table class="w-100 table-bordered mb-3">
                <thead>
                    <tr>
                        <th width="10%" class="small-text py-1 text-center">No</th>
                        <th width="55%" class="small-text py-1">Product Name</th>
                        <th width="15%" class="small-text py-1 text-center">Quantity</th>
                        <th width="20%" class="small-text py-1 text-center">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($order->products as $index => $product)
                    <tr>
                        <td class="text-center small-text py-1">{{ $index + 1 }}</td>
                        <td class="small-text py-1">{{ $product->name }}</td>
                        <td class="text-center small-text py-1">{{ $product->pivot->quantity }}</td>
                        <td class="text-center small-text py-1">{{ $product->pivot->remarks ?? 'N/A' }}</td>
                    </tr>
                    @endforeach
                    @if(count($order->products) == 0)
                    <tr>
                        <td colspan="4" class="text-center small-text py-1">N/A</td>
                    </tr>
                    @endif
                </tbody>
            </table>
        </div>
    </div>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Requested by</td>
            <td width="30%" class="small-text border-bottom border-dark">
                {{ $order->order_placed_by ?? $order->user->name ?? 'N/A' }}
            </td>
            <td width="10%" class="small-text text-center">Ready<br>Time</td>
            <td width="40%" class="small-text border-bottom border-dark">
                {{ $order->item_ready_at ? $order->item_ready_at->format('h:i A') : 'N/A' }}
            </td>
        </tr>
        <tr>
            <td width="20%" class="small-text">Date</td>
            <td width="30%" class="small-text border-bottom border-dark">
                {{ $order->order_date ? $order->order_date->format('d/m/Y') : 'N/A' }}
            </td>
            <td width="10%" class="small-text text-center">Order<br>ID</td>
            <td width="40%" class="small-text border-bottom border-dark">
                {{ $order->id }}
            </td>
        </tr>
    </table>
</div>

<!-- Deliverables Section -->
<div class="prf-section mb-2">
    <div class="fw-bold small-text mb-2">B: Deliverables Details (For Cell Lab usage only)</div>
    
    <!-- Batch Information Table -->
    <div class="table-responsive">
        <table class="w-100 table-bordered mb-2">
            <thead>
                <tr>
                    <th width="10%" class="small-text py-1 text-center">No</th>
                    <th width="30%" class="small-text py-1">Product Name</th>
                    <th width="20%" class="small-text py-1 text-center">Batch Number</th>
                    <th width="20%" class="small-text py-1 text-center">QC Document No</th>
                    {{-- <th width="20%" class="small-text py-1 text-center">Remarks</th> --}}
                </tr>
            </thead>
            <tbody>
                @foreach($order->products as $index => $product)
                <tr>
                    <td class="text-center small-text py-1">{{ $index + 1 }}</td>
                    <td class="small-text py-1">{{ $product->name }}</td>
                    <td class="text-center small-text py-1">{{ $product->pivot->batch_number ?? 'N/A' }}</td>
                    <td class="text-center small-text py-1">{{ $product->pivot->qc_document_number ?? 'N/A' }}</td>
                    {{-- <td class="text-center small-text py-1">{{ $product->pivot->remarks ?? 'N/A' }}</td> --}}
                </tr>
                @endforeach
                @if(count($order->products) == 0)
                <tr>
                    <td colspan="5" class="text-center small-text py-1">N/A</td>
                </tr>
                @endif
            </tbody>
        </table>
    </div>
</div>

<!-- Product Collection Section -->
<div class="prf-section">
    <div class="fw-bold small-text mb-2">
        C: Product Collection at Lab
        @if($showSignButton ?? false)
        @if(!$order->signature_data)
            <button type="button" class="btn btn-sm btn-success ms-2" id="openSignatureModal" style="font-size: 0.7rem;">
                <i class="ri-pencil-line"></i> E-Sign Collection
            </button>
        @else
            <button type="button" class="btn btn-sm btn-warning ms-2" id="openSignatureModal" style="font-size: 0.7rem;">
                <i class="ri-edit-line"></i> Edit Signature
            </button>
        @endif
        @endif
    </div>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Collected by</td>
            <td width="80%" class="small-text border-bottom border-dark">{{ $order->collected_by ?? '' }}</td>
        </tr>
    </table>
    
    <table class="w-100 mb-3">
        <tr>
            <td width="20%" class="small-text">Sign</td>
            <td width="80%" class="small-text border-bottom border-dark" style="height: 25px; position: relative;">
                @if($order->signature_data)
                    <img src="{{ $order->signature_data }}" alt="Signature" style="max-height: 40px; max-width: 100%; object-fit: contain;">
                @endif
            </td>
        </tr>
    </table>
    
    <table class="w-100 mb-0">
        <tr>
            <td width="20%" class="small-text">Date</td>
            <td width="30%" class="small-text border-bottom border-dark">{{ $order->signature_date ? $order->signature_date->format('d/m/Y') : '' }}</td>
            <td width="10%" class="small-text text-center">Time</td>
            <td width="40%" class="small-text border-bottom border-dark">{{ $order->signature_date ? $order->signature_date->format('h:i A') : '' }}</td>
        </tr>
    </table>
    
    {{-- <table class="w-100 doc-footer mt-4 mb-0">
        <tr class="border-top border-dark">
            <td width="25%" class="xsmall-text pt-1 pb-0">Document No : LSD/CL/SRL/F03</td>
            <td width="25%" class="xsmall-text py-1">: LSD/CL/SRL/F03</td>
        </tr>
        <tr>
            <td width="25%" class="xsmall-text py-0">Revision : 1</td>
            <td width="25%" class="xsmall-text py-1">: 0</td>
        </tr>
        <tr>
            <td width="25%" class="xsmall-text py-0">Date : 03/06/2025</td>
            <td width="25%" class="xsmall-text py-1">: 16/06/2023</td>
        </tr>
    </table> --}}
</div>
