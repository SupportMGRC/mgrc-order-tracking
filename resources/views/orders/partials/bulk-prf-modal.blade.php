{{--
    Bulk PRF popup on Order History. Include only for users who pass
    User::canBulkPrintPrf(). The page and the counts are checked again in
    PRFController.
--}}
@php
    $bulkMonths = collect(range(0, 23))->map(fn ($i) => now()->startOfMonth()->subMonths($i));
@endphp

<div class="modal fade" id="bulkPrfModal" tabindex="-1" aria-labelledby="bulkPrfModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="bulkPrfModalLabel">Bulk PRF</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="bulkPrfField" class="form-label">Date</label>
                    <select class="form-select" id="bulkPrfField">
                        @foreach(\App\Http\Controllers\PRFController::BULK_DATE_FIELDS as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-2">
                    <span class="form-label d-block">Period</span>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="bulk_prf_mode" id="bulkPrfModeMonth" value="month" checked>
                        <label class="form-check-label" for="bulkPrfModeMonth">Month</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="bulk_prf_mode" id="bulkPrfModeCustom" value="custom">
                        <label class="form-check-label" for="bulkPrfModeCustom">Custom range</label>
                    </div>
                </div>

                <div class="mb-3" id="bulkPrfMonthRow">
                    <select class="form-select" id="bulkPrfMonth" aria-label="Month">
                        <option value="" selected>Choose a month</option>
                        @foreach($bulkMonths as $month)
                            <option value="{{ $month->format('Y-m') }}">{{ $month->format('F Y') }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="row g-2 mb-3 d-none" id="bulkPrfCustomRow">
                    <div class="col-6">
                        <input type="text" class="form-control" id="bulkPrfFrom" placeholder="From" aria-label="From">
                    </div>
                    <div class="col-6">
                        <input type="text" class="form-control" id="bulkPrfTo" placeholder="To" aria-label="To">
                    </div>
                </div>

                <div id="bulkPrfSummary" aria-live="polite"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="bulkPrfOpen" disabled>
                    <i class="ri-external-link-line align-bottom me-1"></i> Open PRFs
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const BULK_URL = @json(route('orders.prf.bulk'));
    const SUMMARY_URL = @json(route('orders.prf.bulk.summary'));
    const PRF_URL = @json(route('orders.prf', ['order' => '__ID__']));

    const modal = document.getElementById('bulkPrfModal');
    const field = document.getElementById('bulkPrfField');
    const month = document.getElementById('bulkPrfMonth');
    const from = document.getElementById('bulkPrfFrom');
    const to = document.getElementById('bulkPrfTo');
    const summary = document.getElementById('bulkPrfSummary');
    const openBtn = document.getElementById('bulkPrfOpen');

    // Only the newest request may update the popup.
    let latest = 0;

    if (typeof flatpickr !== 'undefined') {
        flatpickr(from, { dateFormat: 'Y-m-d', onChange: refresh });
        flatpickr(to, { dateFormat: 'Y-m-d', onChange: refresh });
    }

    function isCustom() {
        return document.getElementById('bulkPrfModeCustom').checked;
    }

    function query() {
        const params = new URLSearchParams({ date_field: field.value });
        if (isCustom()) {
            params.set('date_from', from.value);
            params.set('date_to', to.value);
        } else {
            params.set('month', month.value);
        }
        return params.toString();
    }

    function line(type, text) {
        const div = document.createElement('div');
        div.className = 'alert alert-' + type + ' py-2 px-3 mb-2';
        div.append(text);
        summary.append(div);
        return div;
    }

    function link(text, href) {
        const a = document.createElement('a');
        a.href = href;
        a.target = '_blank';
        a.textContent = text;
        a.className = 'alert-link';
        return a;
    }

    function orders(count) {
        return count + (count === 1 ? ' order' : ' orders');
    }

    // PRF links for the first few order IDs, then how many more there are.
    function orderLinks(div, ids, total) {
        ids.forEach(function (id, i) {
            if (i > 0) div.append(', ');
            div.append(link('#' + id, PRF_URL.replace('__ID__', id)));
        });
        if (total > ids.length) {
            div.append(' and ' + (total - ids.length) + ' more');
        }
    }

    function show(data) {
        summary.replaceChildren();

        if (data.included === 0) {
            line('light', 'No orders to include in this period.');
        } else if (data.included > data.limit) {
            line('danger', orders(data.included) + '. Please choose a shorter period, up to ' + data.limit + ' orders.');
        } else {
            line('success', orders(data.included) + ' will be included.');
        }

        if (data.unsigned > 0) {
            orderLinks(line('warning', orders(data.unsigned) + ' without a collection signature: '), data.unsigned_ids, data.unsigned);
        }

        if (data.testing > 0) {
            orderLinks(line('light', orders(data.testing) + ' for testing, not included: '), data.testing_ids, data.testing);
        }

        if (data.ready > 0) {
            const div = line('warning', orders(data.ready) + ' still marked Ready, not included. ');
            div.append(link('View', data.ready_url));
        }

        openBtn.disabled = data.included === 0 || data.included > data.limit;
    }

    function refresh() {
        const request = ++latest;
        openBtn.disabled = true;
        summary.replaceChildren();

        if (isCustom() && (!from.value || !to.value)) {
            line('light', 'Choose a start and end date.');
            return;
        }

        if (!isCustom() && !month.value) {
            line('light', 'Choose a month to see how many orders are included.');
            return;
        }

        line('light', 'Checking orders...');

        fetch(SUMMARY_URL + '?' + query(), { headers: { 'Accept': 'application/json' } })
            .then(async function (response) {
                const data = await response.json();
                if (request !== latest) return;
                if (response.ok) {
                    show(data);
                    return;
                }
                summary.replaceChildren();
                line('danger', data.errors ? Object.values(data.errors)[0][0] : 'Could not check the orders. Please refresh the page and try again.');
            })
            .catch(function () {
                if (request !== latest) return;
                summary.replaceChildren();
                line('danger', 'Could not check the orders. Please refresh the page and try again.');
            });
    }

    document.querySelectorAll('input[name="bulk_prf_mode"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.getElementById('bulkPrfMonthRow').classList.toggle('d-none', isCustom());
            document.getElementById('bulkPrfCustomRow').classList.toggle('d-none', !isCustom());
            refresh();
        });
    });

    field.addEventListener('change', refresh);
    month.addEventListener('change', refresh);
    modal.addEventListener('show.bs.modal', refresh);

    openBtn.addEventListener('click', function () {
        window.open(BULK_URL + '?' + query(), '_blank');
    });
});
</script>
