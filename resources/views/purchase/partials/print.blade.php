{{-- ================================
    SAMPLE-INVOICE STYLE (PRINT)
    Keep your dynamic data, redesign layout
================================ --}}

<style>
    /* Screen + Print base */
    .inv-wrap {
        max-width: 820px;
        margin: 0 auto;
        color: #111;
        font-family: "Times New Roman", Times, serif;
        font-size: 13px;
        line-height: 1.25;
    }

    .inv-center { text-align: center; }
    .inv-right { text-align: right; }
    .inv-bold { font-weight: 700; }
    .inv-muted { color: #333; }

    .inv-hr { border: 0; border-top: 2px solid #222; margin: 10px 0; }
    .inv-hr-thin { border: 0; border-top: 1px solid #222; margin: 8px 0; }

    .inv-header-title { font-size: 18px; font-weight: 700; letter-spacing: .3px; }
    .inv-subtitle { font-size: 12px; margin-top: 2px; }
    .inv-invoice-label { font-size: 16px; font-weight: 700; margin-top: 6px; }

    .inv-top-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        column-gap: 16px;
        margin-top: 6px;
        align-items: start;
    }

    .inv-kv {
        width: 100%;
        border-collapse: collapse;
        border: 1px solid #e6e6e6;
    }

    .inv-kv td {
        padding: 4px 6px;
        vertical-align: top;
        border: 1px solid #e6e6e6;
    }

    .inv-kv td:first-child {
        width: 120px;
        font-weight: 700;
    }

    .inv-block-title {
        font-size: 18px;
        font-weight: 700;
        margin: 6px 0 4px;
    }

    /* Items table like sample */
    .inv-items {
        width: 100%;
        border-collapse: collapse;
        margin-top: 6px;
        border: 1px solid #e6e6e6;
    }

    .inv-items th {
        font-weight: 700;
        border-bottom: 1px solid #e6e6e6;
        padding: 6px 6px;
    }

    .inv-items td {
        padding: 6px 6px;
        vertical-align: top;
        border-top: 1px solid #e6e6e6;
    }

    .inv-items th:nth-child(1),
    .inv-items td:nth-child(1) { width: 35px; text-align: left; }

    .inv-items th:nth-child(3),
    .inv-items td:nth-child(3) { width: 170px; text-align: center; }

    .inv-items th:nth-child(4),
    .inv-items td:nth-child(4) { width: 140px; text-align: right; }

    .inv-items th:nth-child(5),
    .inv-items td:nth-child(5) { width: 150px; text-align: right; }

    /* === RIGHT BOXES (like sample) === */
    .inv-totals,
    .inv-dues {
        width: 280px;          /* fixed right-side box */
        margin-left: auto;     /* push to right */
        border-collapse: collapse;
        border: 1px solid #e6e6e6;
    }

    .inv-totals td,
    .inv-dues td {
        padding: 6px 8px;
        border: 1px solid #e6e6e6;
        vertical-align: middle;
        text-align: right;
    }

    .inv-totals .label,
    .inv-dues .label {
        text-align: right;     /* label beside amount */
        font-weight: 700;
        color: #111;
        white-space: nowrap;
    }

    .inv-totals .value,
    .inv-dues .value {
        text-align: right;
        width: 150px;
        white-space: nowrap;
    }

    .inv-totals .big {
        font-size: 16px;
        font-weight: 800;
    }

    .inv-footer { margin-top: 10px; text-align: center; }
    .inv-dev { margin-top: 6px; font-size: 12px; }

    /* Print rules */
    @media print {
        .no-print, .modal-header, .modal-footer, .close { display: none !important; }
        body { background: #fff !important; }
        .inv-wrap { max-width: 100% !important; }
        .inv-items th { background: transparent !important; }
    }
</style>

@php
    $title =
        $purchase->type == 'purchase_order'
            ? __('lang_v1.purchase_order_details')
            : __('purchase.purchase_details');

    $custom_labels = json_decode(session('business.custom_labels'), true);

    $total_qty = 0;
    $total_paid = 0;

    foreach ($purchase->purchase_lines as $pl) {
        $total_qty += $pl->quantity * ($pl->sub_unit_multiplier ?? 1);
    }

    foreach ($purchase->payment_lines as $payLine) {
        $total_paid += $payLine->amount;
    }

    $current_due = ($purchase->final_total ?? 0) - ($total_paid ?? 0);

    $previous_due = $previous_due ?? 0;
    $total_due = $total_due ?? $previous_due + $current_due;
@endphp

<div class="inv-wrap">

    {{-- HEADER --}}
    <div class="inv-center">
        @if (!empty($logo))
            <img src="{{ $logo }}" alt="Logo" style="max-height: 80px; margin-bottom: 6px;">
        @endif
        <div class="inv-header-title">{{ $purchase->business->name ?? '' }}</div>

        <div class="inv-subtitle inv-muted">
            {{ $purchase->location->landmark ?? '' }}
            @php
                $locLine = implode(
                    ', ',
                    array_filter([
                        $purchase->location->city ?? null,
                        $purchase->location->state ?? null,
                        $purchase->location->country ?? null,
                    ]),
                );
            @endphp
            @if (!empty($locLine))
                {{ !empty($purchase->location->landmark) ? ', ' : '' }}{{ $locLine }}
            @endif
        </div>

        @if (!empty($purchase->location->mobile))
            <div class="inv-subtitle"><span class="inv-bold">Mobile:</span> {{ $purchase->location->mobile }}</div>
        @endif

        @if (!empty($purchase->location->email))
            <div class="inv-subtitle"><span class="inv-bold">Email:</span> {{ $purchase->location->email }}</div>
        @endif

        <div class="inv-invoice-label">Invoice</div>
    </div>

    <hr class="inv-hr">

    {{-- TOP INFO --}}
    <div class="inv-top-grid">
        <div>
            <div class="inv-block-title">Supplier</div>
            <div>
                {!! $purchase->contact->contact_address ?? '' !!}
                @if (!empty($purchase->contact->tax_number))
                    <div><span class="inv-bold">@lang('contact.tax_no'):</span> {{ $purchase->contact->tax_number }}</div>
                @endif
                @if (!empty($purchase->contact->mobile))
                    <div><span class="inv-bold">@lang('contact.mobile'):</span> {{ $purchase->contact->mobile }}</div>
                @endif
                @if (!empty($purchase->contact->email))
                    <div><span class="inv-bold">@lang('business.email'):</span> {{ $purchase->contact->email }}</div>
                @endif
            </div>

            @if ($purchase->document_path)
                <div class="no-print" style="margin-top:8px;">
                    <a href="{{ $purchase->document_path }}" download="{{ $purchase->document_name }}"
                        class="btn btn-sm btn-success">
                        <i class="fa fa-download"></i> &nbsp;{{ __('purchase.download_document') }}
                    </a>
                </div>
            @endif
        </div>

        <div class="inv-right">
            <table class="inv-kv" style="margin-left:auto;">
                <tr>
                    <td>Invoice No.</td>
                    <td class="inv-right">#{{ $purchase->ref_no }}</td>
                </tr>
                <tr>
                    <td>Date</td>
                    <td class="inv-right">{{ @format_date($purchase->transaction_date) }}</td>
                </tr>
                @if (!empty($purchase->status))
                    <tr>
                        <td>@lang('purchase.purchase_status')</td>
                        <td class="inv-right">
                            @if ($purchase->type == 'purchase_order')
                                {{ $po_statuses[$purchase->status]['label'] ?? '' }}
                            @else
                                {{ __('lang_v1.' . $purchase->status) }}
                            @endif
                        </td>
                    </tr>
                @endif
                @if (!empty($purchase->payment_status))
                    <tr>
                        <td>@lang('purchase.payment_status')</td>
                        <td class="inv-right">{{ __('lang_v1.' . $purchase->payment_status) }}</td>
                    </tr>
                @endif
            </table>
        </div>
    </div>

    <hr class="inv-hr-thin">

    {{-- ITEMS TABLE --}}
    <table class="inv-items">
        <thead>
            <tr>
                <th>#</th>
                <th>Product</th>
                <th>Quantity</th>
                <th>Unit Price</th>
                <th>Subtotal</th>
            </tr>
        </thead>

        @php
            $total_before_tax = 0.0;
            $total_discount_in_qty_amount = 0.0;
        @endphp

        <tbody>
            @foreach ($purchase->purchase_lines as $purchase_line)
                @php
                    $unitName = !empty($purchase_line->sub_unit)
                        ? $purchase_line->sub_unit->short_name
                        : ($purchase_line->product->unit->short_name ?? '');

                    $qtyToShow = $purchase_line->quantity * ($purchase_line->sub_unit_multiplier ?? 1);

                    $unitPrice = $purchase_line->purchase_price_inc_tax ?? 0;

                    $lineSubtotal =
                        isset($isView) && $isView == true
                            ? ($purchase_line->purchase_price_inc_tax * $purchase_line->quantity -
                                $purchase_line->discount_in_qty_amount_inc_tax)
                            : ($purchase_line->purchase_price_inc_tax *
                                ($purchase_line->quantity - $purchase_line->discount_in_qty));
                @endphp

                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>
                        {{ $purchase_line->product->name }}
                        @if ($purchase_line->product->type == 'variable')
                            - {{ $purchase_line->variations->product_variation->name ?? '' }}
                            - {{ $purchase_line->variations->name ?? '' }}
                        @endif
                        @if (session('business.enable_lot_number') && !empty($purchase_line->lot_number))
                            <br><small>@lang('lang_v1.lot_number'): {{ $purchase_line->lot_number }}</small>
                        @endif
                        @if (session('business.enable_product_expiry') && !empty($purchase_line->exp_date))
                            <br><small>@lang('product.exp_date'): {{ @format_date($purchase_line->exp_date) }}</small>
                        @endif
                    </td>
                    <td class="inv-center">
                        <span class="display_currency" data-is_quantity="true" data-currency_symbol="false">
                            {{ $qtyToShow }}
                        </span>
                        {{ $unitName }}
                    </td>
                    <td class="inv-right">
                        <span class="display_currency" data-currency_symbol="true">
                            {{ $unitPrice }}
                        </span>
                    </td>
                    <td class="inv-right">
                        <span class="display_currency" data-currency_symbol="true">
                            {{ $lineSubtotal }}
                        </span>
                    </td>
                </tr>

                @php
                    $total_before_tax += $purchase_line->quantity * $purchase_line->purchase_price;
                    $total_discount_in_qty_amount += $purchase_line->discount_in_qty_amount;
                @endphp
            @endforeach
        </tbody>
    </table>

    <hr class="inv-hr-thin">

    {{-- TOTALS (RIGHT BOX: label + amount side-by-side) --}}
    <table class="inv-totals">
        <tr>
            <td class="inv-muted">Total quantity</td>
            <td class="value">
                <span class="display_currency" data-is_quantity="true" data-currency_symbol="false">{{ $total_qty }}</span>
            </td>
        </tr>

        <tr>
            <td class=" inv-bold">Subtotal:</td>
            <td class="value inv-bold">
                <span class="display_currency" data-currency_symbol="true">{{ $total_before_tax }}</span>
            </td>
        </tr>

        @if (!empty($purchase->shipping_charges))
            <tr>
                <td class=" inv-muted">Shipping Charges</td>
                <td class="value">
                    <span class="display_currency" data-currency_symbol="true">{{ $purchase->shipping_charges }}</span>
                </td>
            </tr>
        @endif

        <tr>
            <td class=" inv-muted">
                Discount
                @if ($purchase->discount_type == 'percentage')
                    ({{ $purchase->discount_amount }}%)
                @endif
                :
            </td>
            <td class="value">
                <b>(-)</b>
                <span class="display_currency" data-currency_symbol="true">
                    @if ($purchase->discount_type == 'percentage')
                        {{ ($purchase->discount_amount * $total_before_tax) / 100 }}
                    @else
                        {{ $purchase->discount_amount }}
                    @endif
                </span>
            </td>
        </tr>

        <tr>
            <td class=" inv-muted">Discount (in qty):</td>
            <td class="value">
                <b>(-)</b>
                <span class="display_currency" data-currency_symbol="true">{{ $total_discount_in_qty_amount }}</span>
            </td>
        </tr>

        <tr>
            <td class=" inv-muted">Tax:</td>
            <td class="value">
                <b>(+)</b>
                @if (!empty($purchase_taxes))
                    @php $taxSum = 0; @endphp
                    @foreach ($purchase_taxes as $k => $v)
                        @php $taxSum += $v; @endphp
                    @endforeach
                    <span class="display_currency" data-currency_symbol="true">{{ $taxSum }}</span>
                @else
                    <span class="display_currency" data-currency_symbol="true">0</span>
                @endif
            </td>
        </tr>

        <tr>
            <td class=" inv-bold big">Total Payable:</td>
            <td class="value inv-bold big">
                <span class="display_currency" data-currency_symbol="true">{{ $purchase->final_total }}</span>
            </td>
        </tr>
    </table>

    <hr class="inv-hr-thin">

    {{-- PAYMENT / DUE SUMMARY (RIGHT BOX: label + amount side-by-side) --}}
    <table class="inv-dues">
        <tr>
            <td class="">Current Paid Amount</td>
            <td class="value">
                <span class="display_currency" data-currency_symbol="true">{{ $total_paid }}</span>
            </td>
        </tr>
        <tr>
            <td class="">Current Due Amount</td>
            <td class="value">
                <span class="display_currency" data-currency_symbol="true">{{ $current_due }}</span>
            </td>
        </tr>
        <tr>
            <td class="">Previous Due Amount</td>
            <td class="value">
                <span class="display_currency" data-currency_symbol="true">{{ $previous_due }}</span>
            </td>
        </tr>
        <tr>
            <td class=" inv-bold">Total Due Amount</td>
            <td class="value inv-bold">
                <span class="display_currency" data-currency_symbol="true">{{ $total_due }}</span>
            </td>
        </tr>
    </table>

    <hr class="inv-hr-thin">

    {{-- BARCODE --}}
    <div class="inv-footer print_section">
        <img class="center-block"
            src="data:image/png;base64,{{ DNS1D::getBarcodePNG($purchase->ref_no, 'C128', 2, 30, [39, 48, 54], true) }}">

        <div class="inv-dev">
            Software Development By: <span class="inv-bold">Glorious IT</span>
        </div>
    </div>

</div>
