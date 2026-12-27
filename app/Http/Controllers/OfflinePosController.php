<?php

namespace App\Http\Controllers;

use App\Account;
use App\Brands;
use App\Business;
use App\BusinessLocation;
use App\CashRegister;
use App\Category;
use App\Contact;
use App\CustomerGroup;
use App\InvoiceLayout;
use App\Media;
use App\OfflineSyncLog;
use App\Product;
use App\PurchaseLine;
use App\Restaurant\ResTable;
use App\SellingPriceGroup;
use App\TaxRate;
use App\Transaction;
use App\TypesOfService;
use App\User;
use App\Utils\BusinessUtil;
use App\Utils\CashRegisterUtil;
use App\Utils\ContactUtil;
use App\Utils\ModuleUtil;
use App\Utils\NotificationUtil;
use App\Utils\ProductUtil;
use App\Utils\TransactionUtil;
use App\Variation;
use App\VariationLocationDetails;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OfflinePosController extends Controller
{
    protected $contactUtil;
    protected $productUtil;
    protected $businessUtil;
    protected $transactionUtil;
    protected $cashRegisterUtil;
    protected $moduleUtil;
    protected $notificationUtil;

    public function __construct(
        ContactUtil $contactUtil,
        ProductUtil $productUtil,
        BusinessUtil $businessUtil,
        TransactionUtil $transactionUtil,
        CashRegisterUtil $cashRegisterUtil,
        ModuleUtil $moduleUtil,
        NotificationUtil $notificationUtil
    ) {
        $this->contactUtil = $contactUtil;
        $this->productUtil = $productUtil;
        $this->businessUtil = $businessUtil;
        $this->transactionUtil = $transactionUtil;
        $this->cashRegisterUtil = $cashRegisterUtil;
        $this->moduleUtil = $moduleUtil;
        $this->notificationUtil = $notificationUtil;
    }

    /**
     * Lightweight heartbeat & CSRF refresh endpoint.
     */
    public function ping(Request $request)
    {
        return response()->json([
            'ok' => true,
            'server_time' => Carbon::now()->toIso8601String(),
            'csrf_token' => csrf_token(),
            'user_id' => auth()->id(),
            'business_id' => $request->session()->get('user.business_id'),
        ]);
    }

    /**
     * Full POS bootstrap snapshot for offline IndexedDB storage.
     */
    public function bootstrap(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        if (! (auth()->user()->can('superadmin') || auth()->user()->can('sell.create') || auth()->user()->can('sell.view'))) {
            return response()->json(['success' => false, 'msg' => 'Unauthorized'], 403);
        }

        $business_details = $this->businessUtil->getDetails($business_id);
        $pos_settings = empty($business_details->pos_settings)
            ? $this->businessUtil->defaultPosSettings()
            : json_decode($business_details->pos_settings, true);
        $enabled_modules = $this->transactionUtil->allModulesEnabled();

        // Permitted locations
        $permitted_locations = auth()->user()->permitted_locations($business_id);
        $locations_query = BusinessLocation::where('business_id', $business_id)->active();
        if ($permitted_locations !== 'all') {
            $locations_query->whereIn('id', $permitted_locations);
        }
        $location_models = $locations_query->get();
        $location_ids = $location_models->pluck('id')->toArray();

        $locations = $location_models->map(function ($loc) {
            return [
                'id' => $loc->id,
                'name' => $loc->name,
                'landmark' => $loc->landmark,
                'city' => $loc->city,
                'state' => $loc->state,
                'country' => $loc->country,
                'zip_code' => $loc->zip_code,
                'mobile' => $loc->mobile,
                'alternate_number' => $loc->alternate_number,
                'email' => $loc->email,
                'website' => $loc->website,
                'invoice_layout_id' => $loc->invoice_layout_id,
                'invoice_scheme_id' => $loc->invoice_scheme_id,
                'receipt_printer_type' => $loc->receipt_printer_type ?: 'browser',
                'default_payment_accounts' => $loc->default_payment_accounts,
                'selling_price_group_id' => $loc->selling_price_group_id,
                'featured_products' => is_array($loc->featured_products)
                    ? $loc->featured_products
                    : (json_decode($loc->featured_products, true) ?: []),
            ];
        })->values();

        // Invoice layouts
        $invoice_layouts = InvoiceLayout::where('business_id', $business_id)
            ->get()
            ->keyBy('id')
            ->map(function ($layout) {
                return [
                    'id' => $layout->id,
                    'name' => $layout->name,
                    'design' => $layout->design ?: 'classic',
                    'header_text' => $layout->header_text,
                    'footer_text' => $layout->footer_text,
                    'invoice_heading' => $layout->invoice_heading ?: 'Invoice',
                    'invoice_no_prefix' => $layout->invoice_no_prefix ?: 'Invoice No.',
                    'date_label' => $layout->date_label ?: 'Date',
                    'customer_label' => $layout->customer_label ?: 'Customer',
                    'table_label' => $layout->table_label ?: 'Table',
                    'service_staff_label' => $layout->service_staff_label ?: 'Service Staff',
                    'sub_total_label' => $layout->sub_total_label ?: 'Subtotal',
                    'discount_label' => $layout->discount_label ?: 'Discount',
                    'tax_label' => $layout->tax_label ?: 'Tax',
                    'total_label' => $layout->total_label ?: 'Total',
                    'total_paid_label' => $layout->total_paid_label ?: 'Total Paid',
                    'total_due_label' => $layout->total_due_label ?: 'Total Due',
                    'change_return_label' => $layout->change_return_label ?: 'Change Return',
                    'show_business_name' => (bool) $layout->show_business_name,
                    'show_location_name' => (bool) $layout->show_location_name,
                    'show_landmark' => (bool) $layout->show_landmark,
                    'show_city' => (bool) $layout->show_city,
                    'show_state' => (bool) $layout->show_state,
                    'show_country' => (bool) $layout->show_country,
                    'show_zip_code' => (bool) $layout->show_zip_code,
                    'show_mobile_number' => (bool) $layout->show_mobile_number,
                    'show_alternate_number' => (bool) $layout->show_alternate_number,
                    'show_email' => (bool) $layout->show_email,
                    'show_tax_1' => (bool) $layout->show_tax_1,
                    'show_tax_2' => (bool) $layout->show_tax_2,
                    'show_customer' => (bool) $layout->show_customer,
                    'show_table' => (bool) ($layout->module_info['tables']['show_table'] ?? true),
                    'show_service_staff' => (bool) ($layout->module_info['service_staff']['show_service_staff'] ?? true),
                    'show_kot_with_receipt' => (bool) ($layout->show_kot_with_receipt ?? false),
                    'show_logo' => (bool) $layout->show_logo,
                    'logo' => ! empty($layout->logo) ? asset('uploads/invoice_logos/' . $layout->logo) : null,
                    'letter_head' => ! empty($layout->letter_head) ? asset('uploads/invoice_logos/' . $layout->letter_head) : null,
                    'sub_heading_line1' => $layout->sub_heading_line1,
                    'sub_heading_line2' => $layout->sub_heading_line2,
                    'sub_heading_line3' => $layout->sub_heading_line3,
                    'sub_heading_line4' => $layout->sub_heading_line4,
                    'sub_heading_line5' => $layout->sub_heading_line5,
                    'is_default' => (bool) $layout->is_default,
                ];
            });

        // Categories & Brands
        $categories = Category::catAndSubCategories($business_id);
        $brands = Brands::where('business_id', $business_id)->get(['id', 'name']);

        // Tax rates with sub-tax total
        $tax_rates = TaxRate::where('business_id', $business_id)
            ->with(['sub_taxes'])
            ->get()
            ->map(function ($tax) {
                $effective_amount = (float) $tax->amount;
                if ($tax->is_tax_group && $tax->sub_taxes->count() > 0) {
                    $effective_amount = (float) $tax->sub_taxes->sum('amount');
                }
                return [
                    'id' => $tax->id,
                    'name' => $tax->name,
                    'amount' => $effective_amount,
                    'is_tax_group' => (bool) $tax->is_tax_group,
                ];
            })->values();

        // Price groups allowed
        $price_groups = SellingPriceGroup::where('business_id', $business_id)
            ->active()
            ->get(['id', 'name'])
            ->filter(function ($pg) {
                return auth()->user()->can('selling_price_group.' . $pg->id);
            })->values();

        // Customer groups
        $customer_groups = CustomerGroup::where('business_id', $business_id)
            ->get(['id', 'name', 'amount', 'price_calculation_type', 'selling_price_group_id']);

        // Types of service
        $types_of_service = [];
        if ($this->moduleUtil->isModuleEnabled('types_of_service')) {
            $tos_models = TypesOfService::where('business_id', $business_id)->get();
            foreach ($tos_models as $tos) {
                $modal_html = view('types_of_service.pos_form_modal')
                    ->with(['types_of_service' => $tos])
                    ->render();
                $types_of_service[] = [
                    'id' => $tos->id,
                    'name' => $tos->name,
                    'location_price_group' => $tos->location_price_group ?: [],
                    'packing_charge' => (float) $tos->packing_charge,
                    'packing_charge_type' => $tos->packing_charge_type,
                    'enable_custom_fields' => (bool) $tos->enable_custom_fields,
                    'modal_html' => $modal_html,
                ];
            }
        }

        // Tables and Service Staff grouped by location
        $tables_by_location = [];
        $staff_by_location = [];
        foreach ($location_ids as $loc_id) {
            if ($this->moduleUtil->isModuleEnabled('tables')) {
                $tables_by_location[$loc_id] = ResTable::where('business_id', $business_id)
                    ->where('location_id', $loc_id)
                    ->get(['id', 'name'])
                    ->toArray();
            }
            if ($this->moduleUtil->isModuleEnabled('service_staff')) {
                $staff_dropdown = $this->productUtil->serviceStaffDropdown($business_id, $loc_id);
                $staff_list = [];
                foreach ($staff_dropdown as $sid => $sname) {
                    $staff_list[] = ['id' => $sid, 'name' => $sname];
                }
                $staff_by_location[$loc_id] = $staff_list;
            }
        }

        // Products & Variations across permitted locations
        $variations = Variation::join('products as p', 'variations.product_id', '=', 'p.id')
            ->join('product_variations as pv', 'variations.product_variation_id', '=', 'pv.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->leftJoin('units as u2', 'p.secondary_unit_id', '=', 'u2.id')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('brands as b', function ($join) {
                $join->on('p.brand_id', '=', 'b.id')->whereNull('b.deleted_at');
            })
            ->where('p.business_id', $business_id)
            ->where('p.type', '!=', 'modifier')
            ->where('p.is_inactive', 0)
            ->whereNull('variations.deleted_at')
            ->whereExists(function ($q) use ($location_ids) {
                $q->select(DB::raw(1))
                    ->from('product_locations as pl')
                    ->whereColumn('pl.product_id', 'p.id')
                    ->whereIn('pl.location_id', $location_ids);
            })
            ->select(
                'variations.id as variation_id',
                'p.id as product_id',
                'p.name as product_actual_name',
                'pv.name as product_variation_name',
                'pv.is_dummy',
                'variations.name as variation_name',
                'variations.sub_sku',
                'p.sku',
                'p.type as product_type',
                'p.enable_stock',
                'p.enable_sr_no',
                'p.not_for_selling',
                'p.category_id',
                'p.sub_category_id',
                'c.name as category_name',
                'p.brand_id',
                'b.name as brand',
                'p.tax as tax_id',
                'p.tax_type',
                'p.unit_id',
                'u.short_name as unit_name',
                'u.allow_decimal as unit_allow_decimal',
                'u2.short_name as second_unit',
                'p.image as product_image',
                'p.warranty_id',
                'variations.dpp_inc_tax as last_purchased_price',
                'variations.default_sell_price',
                'variations.sell_price_inc_tax',
                'variations.combo_variations'
            )
            ->with(['media', 'group_prices'])
            ->orderBy('p.name', 'asc')
            ->get();

        // Preload product_locations, variation_location_details, lot_numbers, modifier_sets, sub_units
        $product_ids = $variations->pluck('product_id')->unique()->values()->toArray();
        $variation_ids = $variations->pluck('variation_id')->unique()->values()->toArray();

        $prod_locations_map = DB::table('product_locations')
            ->whereIn('product_id', $product_ids)
            ->whereIn('location_id', $location_ids)
            ->get()
            ->groupBy('product_id')
            ->map(function ($rows) {
                return $rows->pluck('location_id')->values()->toArray();
            });

        $vld_map = VariationLocationDetails::whereIn('variation_id', $variation_ids)
            ->whereIn('location_id', $location_ids)
            ->get()
            ->groupBy('variation_id')
            ->map(function ($rows) {
                $by_loc = [];
                foreach ($rows as $row) {
                    $by_loc[$row->location_id] = (float) $row->qty_available;
                }
                return $by_loc;
            });

        // Preload active lot numbers / expiry dates for pharmacy products
        $enable_lot_number = (int) ($business_details->enable_lot_number ?? 0);
        $enable_product_expiry = (int) ($business_details->enable_product_expiry ?? 0);
        $lot_numbers_map = [];
        if (($enable_lot_number === 1 || $enable_product_expiry === 1) && ! empty($variation_ids) && ! empty($location_ids)) {
            $lot_query = PurchaseLine::join('transactions as T', 'purchase_lines.transaction_id', '=', 'T.id')
                ->where('T.business_id', $business_id)
                ->whereIn('T.location_id', $location_ids)
                ->whereIn('purchase_lines.variation_id', $variation_ids)
                ->whereRaw('(purchase_lines.quantity_sold + purchase_lines.quantity_adjusted + purchase_lines.quantity_returned) < purchase_lines.quantity');

            if ($enable_product_expiry === 0) {
                $lot_query->whereNotNull('purchase_lines.lot_number');
            }

            $lot_rows = $lot_query->select(
                'purchase_lines.id as purchase_line_id',
                'purchase_lines.variation_id',
                'T.location_id',
                'purchase_lines.lot_number',
                'purchase_lines.exp_date',
                DB::raw('(purchase_lines.quantity - (purchase_lines.quantity_sold + purchase_lines.quantity_adjusted + purchase_lines.quantity_returned)) AS qty_available')
            )->get();

            foreach ($lot_rows as $lr) {
                $exp_formatted = '';
                if (! empty($lr->exp_date)) {
                    try {
                        $exp_formatted = $this->productUtil->format_date($lr->exp_date);
                    } catch (\Exception $ex) {
                        $exp_formatted = $lr->exp_date;
                    }
                }
                $lot_numbers_map[$lr->variation_id][$lr->location_id][] = [
                    'purchase_line_id' => $lr->purchase_line_id,
                    'lot_number' => $lr->lot_number,
                    'exp_date' => $lr->exp_date,
                    'exp_date_formatted' => $exp_formatted,
                    'qty_available' => (float) $lr->qty_available,
                ];
            }
        }

        // Modifier sets per product
        $modifiers_by_product = [];
        if ($this->transactionUtil->isModuleEnabled('modifiers') && ! empty($product_ids)) {
            $modifier_links = DB::table('res_product_modifier_sets')
                ->whereIn('product_id', $product_ids)
                ->get();
            $modifier_set_ids = $modifier_links->pluck('modifier_set_id')->unique()->values()->toArray();
            $modifier_sets = [];
            if (! empty($modifier_set_ids)) {
                $ms_models = Product::whereIn('id', $modifier_set_ids)
                    ->with(['variations' => function ($q) {
                        $q->whereNull('deleted_at');
                    }])
                    ->get();
                foreach ($ms_models as $ms) {
                    $modifier_sets[$ms->id] = [
                        'id' => $ms->id,
                        'name' => $ms->name,
                        'variations' => $ms->variations->map(function ($mv) {
                            return [
                                'id' => $mv->id,
                                'name' => $mv->name,
                                'default_sell_price' => (float) $mv->default_sell_price,
                                'sell_price_inc_tax' => (float) $mv->sell_price_inc_tax,
                                'product_id' => $mv->product_id,
                            ];
                        })->values()->toArray(),
                    ];
                }
            }
            foreach ($modifier_links as $link) {
                if (isset($modifier_sets[$link->modifier_set_id])) {
                    $modifiers_by_product[$link->product_id][] = $modifier_sets[$link->modifier_set_id];
                }
            }
        }

        // Sub units per product
        $sub_units_cache = [];
        $products_payload = $variations->map(function ($v) use (
            $business_id,
            $prod_locations_map,
            $vld_map,
            $lot_numbers_map,
            $modifiers_by_product,
            &$sub_units_cache
        ) {
            $sub_units_key = $v->unit_id . '_' . $v->product_id;
            if (! isset($sub_units_cache[$sub_units_key])) {
                $sub_units_cache[$sub_units_key] = $this->productUtil->getSubUnits($business_id, $v->unit_id, false, $v->product_id);
            }

            $image_url = asset('/img/default.png');
            if ($v->media && $v->media->count() > 0) {
                $image_url = $v->media->first()->display_url;
            } elseif (! empty($v->product_image)) {
                $image_url = asset('/uploads/img/' . rawurlencode($v->product_image));
            }

            $group_prices = [];
            if ($v->group_prices) {
                foreach ($v->group_prices as $gp) {
                    $group_prices[$gp->price_group_id] = (float) $gp->price_inc_tax;
                }
            }

            $product_display_name = $v->is_dummy == 0
                ? $v->product_actual_name . ' (' . $v->product_variation_name . ':' . $v->variation_name . ')'
                : $v->product_actual_name;

            $combo_products = [];
            if ($v->product_type === 'combo' && ! empty($v->combo_variations)) {
                $decoded_combo = is_array($v->combo_variations)
                    ? $v->combo_variations
                    : json_decode($v->combo_variations, true);
                if (is_array($decoded_combo)) {
                    foreach ($decoded_combo as $item) {
                        if (! empty($item['variation_id'])) {
                            $cv = Variation::find($item['variation_id']);
                            if ($cv) {
                                $combo_products[] = [
                                    'product_id' => $cv->product_id,
                                    'variation_id' => $cv->id,
                                    'qty_required' => (float) ($item['quantity'] ?? 1),
                                ];
                            }
                        }
                    }
                }
            }

            return [
                'variation_id' => $v->variation_id,
                'product_id' => $v->product_id,
                'name' => $v->product_actual_name,
                'product_name' => $product_display_name,
                'product_variation_name' => $v->product_variation_name,
                'is_dummy' => (int) $v->is_dummy,
                'variation_name' => $v->variation_name,
                'sub_sku' => $v->sub_sku,
                'sku' => $v->sku,
                'product_type' => $v->product_type,
                'enable_stock' => (int) $v->enable_stock,
                'enable_sr_no' => (int) $v->enable_sr_no,
                'not_for_selling' => (int) $v->not_for_selling,
                'category_id' => $v->category_id,
                'sub_category_id' => $v->sub_category_id,
                'category_name' => $v->category_name,
                'brand_id' => $v->brand_id,
                'brand' => $v->brand,
                'tax_id' => $v->tax_id,
                'tax_type' => $v->tax_type,
                'unit_id' => $v->unit_id,
                'unit' => $v->unit_name,
                'unit_allow_decimal' => (int) $v->unit_allow_decimal,
                'sub_units' => $sub_units_cache[$sub_units_key],
                'second_unit' => $v->second_unit,
                'warranty_id' => $v->warranty_id,
                'last_purchased_price' => (float) ($v->last_purchased_price ?? 0),
                'default_sell_price' => (float) $v->default_sell_price,
                'sell_price_inc_tax' => (float) $v->sell_price_inc_tax,
                'group_prices' => $group_prices,
                'combo_products' => $combo_products,
                'modifier_sets' => $modifiers_by_product[$v->product_id] ?? [],
                'image_url' => $image_url,
                'location_ids' => $prod_locations_map[$v->product_id] ?? [],
                'location_stocks' => $vld_map[$v->variation_id] ?? [],
                'lot_numbers_by_location' => $lot_numbers_map[$v->variation_id] ?? [],
            ];
        })->values();

        // Customers
        $customer_groups_map = $customer_groups->keyBy('id');
        $customers = Contact::where('business_id', $business_id)
            ->whereIn('type', ['customer', 'both'])
            ->where('contact_status', 'active')
            ->orderBy('name', 'asc')
            ->get()
            ->map(function ($c) use ($customer_groups_map) {
                $cg = ! empty($c->customer_group_id) ? ($customer_groups_map[$c->customer_group_id] ?? null) : null;
                return [
                    'id' => $c->id,
                    'text' => $c->name,
                    'name' => $c->name,
                    'supplier_business_name' => $c->supplier_business_name,
                    'mobile' => $c->mobile,
                    'contact_id' => $c->contact_id,
                    'offline_contact_uuid' => $c->offline_contact_uuid,
                    'balance' => (float) $c->balance,
                    'credit_limit' => $c->credit_limit !== null ? (float) $c->credit_limit : null,
                    'pay_term_number' => $c->pay_term_number,
                    'pay_term_type' => $c->pay_term_type,
                    'customer_group_id' => $c->customer_group_id,
                    'price_calculation_type' => $cg ? $cg->price_calculation_type : null,
                    'selling_price_group_id' => $cg ? $cg->selling_price_group_id : null,
                    'customer_group_discount' => ($cg && $cg->price_calculation_type == 'percentage')
                        ? (float) $cg->amount : 0,
                    'shipping_address' => $c->shipping_address,
                    'is_default' => (int) $c->is_default,
                ];
            })->values();

        $walk_in_customer = $this->contactUtil->getWalkInCustomer($business_id);

        // Suspended sales for offline suspended viewer
        $suspended_sales = Transaction::where('business_id', $business_id)
            ->where('type', 'sell')
            ->where('is_suspend', 1)
            ->with(['contact', 'table', 'service_staff', 'sell_lines.product', 'sell_lines.variations'])
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'invoice_no' => $s->invoice_no,
                    'offline_sale_uuid' => $s->offline_sale_uuid,
                    'offline_invoice_no' => $s->offline_invoice_no,
                    'transaction_date' => $s->transaction_date,
                    'contact_id' => $s->contact_id,
                    'customer_name' => optional($s->contact)->name,
                    'final_total' => (float) $s->final_total,
                    'additional_notes' => $s->additional_notes,
                    'res_table_id' => $s->res_table_id,
                    'table_name' => optional($s->table)->name,
                    'res_waiter_id' => $s->res_waiter_id,
                    'service_staff_name' => optional($s->service_staff)->user_full_name,
                    'total_items' => $s->sell_lines->count(),
                    'sub_type' => $s->sub_type,
                ];
            })->values();

        // Recent transactions
        $recent_transactions = Transaction::where('business_id', $business_id)
            ->where('created_by', auth()->id())
            ->where('type', 'sell')
            ->where('is_direct_sale', 0)
            ->with(['contact', 'table'])
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get()
            ->map(function ($t) {
                return [
                    'id' => $t->id,
                    'invoice_no' => $t->invoice_no,
                    'offline_invoice_no' => $t->offline_invoice_no,
                    'status' => $t->status,
                    'sub_status' => $t->sub_status,
                    'is_suspend' => (int) $t->is_suspend,
                    'transaction_date' => $t->transaction_date,
                    'customer_name' => optional($t->contact)->name,
                    'customer_mobile' => optional($t->contact)->mobile,
                    'table_name' => optional($t->table)->name,
                    'final_total' => (float) $t->final_total,
                ];
            })->values();

        return response()->json([
            'success' => true,
            'snapshot_at' => Carbon::now()->toIso8601String(),
            'csrf_token' => csrf_token(),
            'user' => [
                'id' => auth()->id(),
                'name' => auth()->user()->user_full_name,
                'username' => auth()->user()->username,
            ],
            'business' => [
                'id' => $business_id,
                'name' => $business_details->name,
                'logo' => ! empty($business_details->logo) ? asset('uploads/business_logos/' . $business_details->logo) : null,
                'currency' => [
                    'code' => $request->session()->get('currency.code', ''),
                    'symbol' => $business_details->currency_symbol ?: $request->session()->get('currency.symbol', ''),
                    'thousand_separator' => $business_details->thousand_separator ?: ',',
                    'decimal_separator' => $business_details->decimal_separator ?: '.',
                    'symbol_placement' => $business_details->currency_symbol_placement ?: 'before',
                ],
                'currency_precision' => (int) ($business_details->currency_precision ?? 2),
                'quantity_precision' => (int) ($business_details->quantity_precision ?? 2),
                'sell_price_tax' => $business_details->sell_price_tax,
                'enable_inline_tax' => (int) $request->session()->get('business.enable_inline_tax', 0),
                'enable_lot_number' => $enable_lot_number,
                'enable_product_expiry' => $enable_product_expiry,
                'default_sales_discount' => (float) ($business_details->default_sales_discount ?? 0),
                'default_sales_tax' => $business_details->default_sales_tax,
                'item_addition_method' => (int) ($business_details->item_addition_method ?? 0),
                'enable_rp' => (int) $request->session()->get('business.enable_rp', 0),
                'time_zone' => $business_details->time_zone ?: config('app.timezone'),
                'pos_settings' => $pos_settings,
                'enabled_modules' => $enabled_modules,
            ],
            'permissions' => [
                'edit_price' => auth()->user()->can('edit_product_price_from_pos_screen'),
                'edit_discount' => auth()->user()->can('edit_product_discount_from_pos_screen'),
                'edit_price_sale_screen' => auth()->user()->can('edit_product_price_from_sale_screen'),
                'view_purchase_price' => auth()->user()->can('view_purchase_price_from_pos_screen'),
                'customer_create' => auth()->user()->can('customer.create'),
                'print_invoice' => auth()->user()->can('print_invoice'),
                'sell_update' => auth()->user()->can('sell.update'),
                'sell_delete' => auth()->user()->can('sell.delete'),
                'allow_overselling' => ! empty($pos_settings['allow_overselling']),
            ],
            'locations' => $locations,
            'invoice_layouts' => $invoice_layouts,
            'categories' => $categories ?: [],
            'brands' => $brands,
            'tax_rates' => $tax_rates,
            'price_groups' => $price_groups,
            'customer_groups' => $customer_groups,
            'types_of_service' => $types_of_service,
            'tables_by_location' => $tables_by_location,
            'staff_by_location' => $staff_by_location,
            'products' => $products_payload,
            'customers' => $customers,
            'walk_in_customer' => $walk_in_customer,
            'suspended_sales' => $suspended_sales,
            'recent_transactions' => $recent_transactions,
            'payment_types' => $this->productUtil->payment_types(null, true, $business_id),
            'accounts' => $this->moduleUtil->isModuleEnabled('account')
                ? Account::forDropdown($business_id, true, false, true)
                : [],
        ]);
    }

    /**
     * Idempotent sync for offline-created customers.
     */
    public function syncCustomer(Request $request)
    {
        if (! auth()->user()->can('customer.create') && ! auth()->user()->can('sell.create')) {
            return response()->json(['success' => false, 'msg' => 'Unauthorized'], 403);
        }

        $business_id = $request->session()->get('user.business_id');
        $uuid = $request->input('offline_contact_uuid');

        if (empty($uuid)) {
            return response()->json(['success' => false, 'msg' => 'Missing offline_contact_uuid'], 422);
        }

        $existing = Contact::where('business_id', $business_id)
            ->where('offline_contact_uuid', $uuid)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'duplicate' => true,
                'data' => $existing,
            ]);
        }

        try {
            $input = $request->only([
                'type', 'supplier_business_name', 'prefix', 'first_name', 'middle_name', 'last_name',
                'tax_number', 'pay_term_number', 'pay_term_type', 'mobile', 'landline', 'alternate_number',
                'city', 'state', 'country', 'address_line_1', 'address_line_2', 'customer_group_id',
                'zip_code', 'contact_id', 'email', 'shipping_address', 'position', 'dob',
                'custom_field1', 'custom_field2', 'custom_field3', 'custom_field4',
            ]);

            if (empty($input['type'])) {
                $input['type'] = 'customer';
            }

            $name_parts = array_filter([
                $input['prefix'] ?? null,
                $input['first_name'] ?? null,
                $input['middle_name'] ?? null,
                $input['last_name'] ?? null,
            ]);
            $input['name'] = trim(implode(' ', $name_parts));
            if (empty($input['name'])) {
                $input['name'] = trim((string) $request->input('name', 'Walk-In Customer'));
                $input['first_name'] = $input['name'];
            }

            if (! empty($input['dob'])) {
                $input['dob'] = $this->contactUtil->uf_date($input['dob']);
            }

            $input['business_id'] = $business_id;
            $input['created_by'] = $request->session()->get('user.id');
            $input['offline_contact_uuid'] = $uuid;
            $input['credit_limit'] = $request->input('credit_limit') != ''
                ? $this->contactUtil->num_uf($request->input('credit_limit')) : null;
            $input['opening_balance'] = $request->input('opening_balance') != ''
                ? $this->contactUtil->num_uf($request->input('opening_balance')) : 0;

            DB::beginTransaction();
            $output = $this->contactUtil->createNewContact($input);
            if (! empty($output['data'])) {
                $output['data']->offline_contact_uuid = $uuid;
                $output['data']->save();
                $this->contactUtil->activityLog($output['data'], 'added');
            }
            DB::commit();

            return response()->json([
                'success' => ! empty($output['success']),
                'msg' => $output['msg'] ?? '',
                'data' => $output['data'] ?? null,
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('Offline customer sync failed: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'msg' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Idempotent sync for an offline POS sale / suspended sale / draft / quotation.
     */
    public function syncSale(Request $request)
    {
        if (! auth()->user()->can('sell.create') && ! auth()->user()->can('direct_sell.access') && ! auth()->user()->can('superadmin')) {
            return response()->json(['success' => false, 'msg' => 'Unauthorized'], 403);
        }

        $business_id = $request->session()->get('user.business_id');
        $user_id = $request->session()->get('user.id');
        $uuid = $request->input('offline_sale_uuid');

        if (empty($uuid)) {
            return response()->json(['success' => false, 'msg' => 'Missing offline_sale_uuid'], 422);
        }

        // Idempotency check: never duplicate a synced sale
        $existing = Transaction::where('business_id', $business_id)
            ->where('offline_sale_uuid', $uuid)
            ->first();

        if ($existing) {
            return response()->json([
                'success' => true,
                'duplicate' => true,
                'transaction_id' => $existing->id,
                'invoice_no' => $existing->invoice_no,
                'offline_invoice_no' => $existing->offline_invoice_no,
            ]);
        }

        $offline_invoice_no = $request->input('offline_invoice_no');
        $offline_created_at = $request->input('offline_created_at');
        $device_id = $request->input('device_id');
        $payload = $request->input('payload', []);
        if (! is_array($payload) || empty($payload)) {
            $payload = $request->except(['_token', 'offline_sale_uuid', 'offline_invoice_no', 'offline_created_at', 'device_id', 'offline_contact_uuid', 'offline_customer']);
        }

        if (empty($payload['products']) || ! is_array($payload['products'])) {
            return response()->json(['success' => false, 'msg' => 'No products in offline sale'], 422);
        }

        // Strict SaaS tenant ownership checks
        $location_id = $payload['location_id'] ?? null;
        if (empty($location_id) || ! BusinessLocation::where('business_id', $business_id)->where('id', $location_id)->exists()) {
            return response()->json(['success' => false, 'msg' => 'Invalid location for this business'], 403);
        }
        $payload_product_ids = collect($payload['products'])->pluck('product_id')->filter()->unique()->values()->toArray();
        if (! empty($payload_product_ids)) {
            $valid_count = Product::where('business_id', $business_id)->whereIn('id', $payload_product_ids)->count();
            if ($valid_count !== count($payload_product_ids)) {
                return response()->json(['success' => false, 'msg' => 'Invalid product(s) for this business'], 403);
            }
        }

        try {
            DB::beginTransaction();

            // Resolve offline-created customer if needed
            $offline_contact_uuid = $request->input('offline_contact_uuid') ?? ($payload['offline_contact_uuid'] ?? null);
            if (! empty($offline_contact_uuid)) {
                $mapped_contact = Contact::where('business_id', $business_id)
                    ->where('offline_contact_uuid', $offline_contact_uuid)
                    ->first();

                if (! $mapped_contact && ! empty($request->input('offline_customer'))) {
                    $c_input = $request->input('offline_customer');
                    $c_input['business_id'] = $business_id;
                    $c_input['created_by'] = $user_id;
                    $c_input['type'] = $c_input['type'] ?? 'customer';
                    $c_input['offline_contact_uuid'] = $offline_contact_uuid;
                    if (empty($c_input['name'])) {
                        $c_input['name'] = trim(($c_input['first_name'] ?? '') . ' ' . ($c_input['last_name'] ?? '')) ?: 'Offline Customer';
                        $c_input['first_name'] = $c_input['name'];
                    }
                    $c_res = $this->contactUtil->createNewContact($c_input);
                    if (! empty($c_res['data'])) {
                        $mapped_contact = $c_res['data'];
                        $mapped_contact->offline_contact_uuid = $offline_contact_uuid;
                        $mapped_contact->save();
                    }
                }

                if ($mapped_contact) {
                    $payload['contact_id'] = $mapped_contact->id;
                }
            }

            // Fallback to walk-in customer if contact_id is missing or non-numeric
            if (empty($payload['contact_id']) || ! is_numeric($payload['contact_id']) || ! Contact::where('business_id', $business_id)->where('id', $payload['contact_id'])->exists()) {
                $walk_in = $this->contactUtil->getWalkInCustomer($business_id);
                $payload['contact_id'] = $walk_in['id'];
            }

            // Normalize status
            $status = $payload['status'] ?? 'final';
            $payload['is_quotation'] = 0;
            if ($status === 'quotation') {
                $payload['status'] = 'draft';
                $payload['is_quotation'] = 1;
                $payload['sub_status'] = 'quotation';
            } elseif ($status === 'proforma') {
                $payload['status'] = 'draft';
                $payload['sub_status'] = 'proforma';
            } else {
                $payload['status'] = $status;
            }

            // Payment normalization (matches SellPosController::store)
            $change_return = [
                'method' => 'cash',
                'note' => '',
            ];
            if (! empty($payload['payment']['change_return']) && is_array($payload['payment']['change_return'])) {
                $change_return = $payload['payment']['change_return'];
                unset($payload['payment']['change_return']);
            }
            $change_return['amount'] = $payload['change_return'] ?? 0;
            $change_return['is_return'] = 1;
            if (empty($change_return['method'])) {
                $change_return['method'] = 'cash';
            }

            $products = $payload['products'];
            ksort($products);
            foreach ($products as $k => $p_line) {
                if (! is_array($p_line)) {
                    continue;
                }
                foreach (['tax_id', 'sub_unit_id', 'discount_id', 'res_service_staff_id', 'so_line_id', 'lot_no_line_id'] as $fk) {
                    if (array_key_exists($fk, $p_line) && $p_line[$fk] === '') {
                        $products[$k][$fk] = null;
                    } elseif (! array_key_exists($fk, $p_line)) {
                        $products[$k][$fk] = null;
                    }
                }
                if (! array_key_exists('item_tax', $products[$k])) {
                    $products[$k]['item_tax'] = 0;
                }
                if (! array_key_exists('unit_price_inc_tax', $products[$k])) {
                    $products[$k]['unit_price_inc_tax'] = $products[$k]['unit_price'] ?? 0;
                }
                if (! array_key_exists('unit_price', $products[$k])) {
                    $products[$k]['unit_price'] = $products[$k]['unit_price_inc_tax'];
                }
                if (! array_key_exists('line_discount_type', $products[$k])) {
                    $products[$k]['line_discount_type'] = 'fixed';
                }
                if (! array_key_exists('line_discount_amount', $products[$k])) {
                    $products[$k]['line_discount_amount'] = 0;
                }
            }
            $payload['products'] = $products;
            foreach (['tax_rate_id', 'res_table_id', 'res_waiter_id', 'types_of_service_id', 'commission_agent', 'invoice_scheme_id', 'selling_price_group_id'] as $tx_fk) {
                if (array_key_exists($tx_fk, $payload) && $payload[$tx_fk] === '') {
                    $payload[$tx_fk] = null;
                }
            }

            $discount = [
                'discount_type' => $payload['discount_type'] ?? 'percentage',
                'discount_amount' => $payload['discount_amount'] ?? 0,
            ];

            $invoice_total = $this->productUtil->calculateInvoiceTotal(
                $payload['products'],
                $payload['tax_rate_id'] ?? null,
                $discount
            );

            // Preserve original offline sale timestamp in the business timezone
            $business_tz = $request->session()->get('business.time_zone') ?: config('app.timezone');
            $tx_date = Carbon::now($business_tz);
            if (! empty($offline_created_at)) {
                try {
                    $tx_date = Carbon::parse($offline_created_at)->setTimezone($business_tz);
                } catch (\Exception $ex) {
                    $tx_date = Carbon::now($business_tz);
                }
            }
            $tx_date_str = $tx_date->toDateTimeString();
            $payload['transaction_date'] = $tx_date;

            $payload['commission_agent'] = ! empty($payload['commission_agent']) ? $payload['commission_agent'] : null;
            if ($request->session()->get('business.sales_cmsn_agnt') == 'logged_in_user') {
                $payload['commission_agent'] = $user_id;
            }

            if (isset($payload['exchange_rate']) && $this->transactionUtil->num_uf($payload['exchange_rate']) == 0) {
                $payload['exchange_rate'] = 1;
            }

            $cg = $this->contactUtil->getCustomerGroup($business_id, $payload['contact_id']);
            $payload['customer_group_id'] = (empty($cg) || empty($cg->id)) ? null : $cg->id;

            $price_group_id = $payload['price_group'] ?? null;
            if (($price_group_id == 0 || $price_group_id === '') && ! empty($payload['default_price_group'])) {
                $price_group_id = $payload['default_price_group'];
            }
            if (! empty($payload['types_of_service_price_group'])) {
                $price_group_id = $payload['types_of_service_price_group'];
            }
            $payload['selling_price_group_id'] = $price_group_id ?: null;

            $payload['is_suspend'] = isset($payload['is_suspend']) && (int) $payload['is_suspend'] === 1 ? 1 : 0;
            if ($payload['is_suspend']) {
                $payload['sale_note'] = ! empty($payload['additional_notes']) ? $payload['additional_notes'] : null;
            }

            $payload['packing_charge'] = ! empty($payload['packing_charge'])
                ? $this->transactionUtil->num_uf($payload['packing_charge']) : 0;

            // If this sale finalized a previously synced offline suspended/KOT sale, remove/void it first
            if (! empty($payload['offline_kot_uuid']) && $payload['status'] === 'final' && ! $payload['is_suspend']) {
                $prev_kot = Transaction::where('business_id', $business_id)
                    ->where('offline_sale_uuid', $payload['offline_kot_uuid'])
                    ->where('is_suspend', 1)
                    ->first();
                if ($prev_kot) {
                    $prev_kot->sell_lines()->delete();
                    $prev_kot->delete();
                }
            }

            // Create transaction (server generates official invoice_no)
            $transaction = $this->transactionUtil->createSellTransaction($business_id, $payload, $invoice_total, $user_id);
            $transaction->offline_sale_uuid = $uuid;
            $transaction->offline_invoice_no = $offline_invoice_no;
            $transaction->is_offline_synced = true;
            $transaction->synced_at = Carbon::now();
            $transaction->save();

            // Create sell lines
            $this->transactionUtil->createOrUpdateSellLines($transaction, $payload['products'], $payload['location_id']);

            $raw_payments = is_array($payload['payment'] ?? null) ? $payload['payment'] : [];
            $payments = [];
            foreach ($raw_payments as $pmt) {
                if (! is_array($pmt)) {
                    continue;
                }
                $pmt['amount'] = $this->transactionUtil->num_uf($pmt['amount'] ?? 0);
                if (empty($pmt['method'])) {
                    $pmt['method'] = 'cash';
                }
                $pmt['paid_on'] = $tx_date_str;
                $payments[] = $pmt;
            }
            $change_return['amount'] = $this->transactionUtil->num_uf($change_return['amount'] ?? 0);
            $change_return['paid_on'] = $tx_date_str;
            $payments[] = $change_return;
            $is_credit_sale = isset($payload['is_credit_sale']) && (int) $payload['is_credit_sale'] === 1;

            if (! $transaction->is_suspend && ! empty($payments) && ! $is_credit_sale) {
                $this->transactionUtil->createOrUpdatePaymentLines($transaction, $payments, $business_id, $user_id, false);
            }

            $negative_stock_items = [];

            if ($payload['status'] === 'final') {
                // Decrease stock (allows negative stock across multi-device offline sync)
                foreach ($payload['products'] as $product) {
                    $decrease_qty = $this->productUtil->num_uf($product['quantity']);
                    if (! empty($product['base_unit_multiplier'])) {
                        $decrease_qty = $decrease_qty * $this->productUtil->num_uf($product['base_unit_multiplier']);
                    }

                    if (! empty($product['enable_stock'])) {
                        $this->productUtil->decreaseProductQuantity(
                            $product['product_id'],
                            $product['variation_id'],
                            $payload['location_id'],
                            $decrease_qty
                        );

                        $vld = VariationLocationDetails::where('variation_id', $product['variation_id'])
                            ->where('location_id', $payload['location_id'])
                            ->first();

                        if ($vld && (float) $vld->qty_available < 0) {
                            $p_obj = Product::find($product['product_id']);
                            $v_obj = Variation::find($product['variation_id']);
                            $negative_stock_items[] = [
                                'product_id' => $product['product_id'],
                                'variation_id' => $product['variation_id'],
                                'product_name' => $p_obj ? $p_obj->name : ('Product #' . $product['product_id']),
                                'sub_sku' => $v_obj ? $v_obj->sub_sku : '',
                                'sold_qty' => (float) $decrease_qty,
                                'current_qty' => (float) $vld->qty_available,
                            ];
                        }
                    }

                    if (($product['product_type'] ?? '') === 'combo' && ! empty($product['combo'])) {
                        $this->productUtil->decreaseProductQuantityCombo(
                            $product['combo'],
                            $payload['location_id']
                        );
                    }
                }

                // Safely add to Cash Register ONLY if user currently has an open register
                if (! $transaction->is_suspend && ! empty($payments) && ! $is_credit_sale) {
                    $open_register = CashRegister::where('user_id', $user_id)
                        ->where('status', 'open')
                        ->first();
                    if ($open_register) {
                        $this->cashRegisterUtil->addSellPayments($transaction, $payments);
                    }
                }

                $payment_status = $this->transactionUtil->updatePaymentStatus($transaction->id, $transaction->final_total);
                $transaction->payment_status = $payment_status;
                $transaction->save();

                if ($request->session()->get('business.enable_rp') == 1) {
                    $redeemed = ! empty($payload['rp_redeemed']) ? $payload['rp_redeemed'] : 0;
                    $this->transactionUtil->updateCustomerRewardPoints($payload['contact_id'], $transaction->rp_earned, 0, $redeemed);
                }

                // Force allow_overselling = true during offline sync so PurchaseSellMismatch never blocks sync
                $business_details = $this->businessUtil->getDetails($business_id);
                $pos_settings = empty($business_details->pos_settings)
                    ? $this->businessUtil->defaultPosSettings()
                    : json_decode($business_details->pos_settings, true);
                $pos_settings['allow_overselling'] = 1;

                $business = [
                    'id' => $business_id,
                    'accounting_method' => $request->session()->get('business.accounting_method'),
                    'location_id' => $payload['location_id'],
                    'pos_settings' => $pos_settings,
                ];
                $this->transactionUtil->mapPurchaseSell($business, $transaction->sell_lines, 'purchase');
            }

            $this->transactionUtil->activityLog($transaction, 'added');

            // Ensure all related timestamps (activity log, payments, account transactions, cash register) reflect offline sale time
            DB::table('transactions')
                ->where('id', $transaction->id)
                ->update(['created_at' => $tx_date_str]);
            DB::table('transaction_sell_lines')
                ->where('transaction_id', $transaction->id)
                ->update(['created_at' => $tx_date_str]);
            DB::table('transaction_payments')
                ->where('transaction_id', $transaction->id)
                ->update(['paid_on' => $tx_date_str, 'created_at' => $tx_date_str]);
            DB::table('account_transactions')
                ->where('transaction_id', $transaction->id)
                ->update(['operation_date' => $tx_date_str, 'created_at' => $tx_date_str]);
            DB::table('cash_register_transactions')
                ->where('transaction_id', $transaction->id)
                ->update(['created_at' => $tx_date_str]);
            DB::table('activity_log')
                ->where('subject_type', Transaction::class)
                ->where('subject_id', $transaction->id)
                ->update(['created_at' => $tx_date_str, 'updated_at' => $tx_date_str]);

            OfflineSyncLog::create([
                'business_id' => $business_id,
                'location_id' => $payload['location_id'] ?? null,
                'user_id' => $user_id,
                'transaction_id' => $transaction->id,
                'offline_sale_uuid' => $uuid,
                'offline_invoice_no' => $offline_invoice_no,
                'server_invoice_no' => $transaction->invoice_no,
                'device_id' => $device_id,
                'status' => 'synced',
                'has_negative_stock' => count($negative_stock_items) > 0,
                'negative_stock_details' => $negative_stock_items,
                'offline_created_at' => $tx_date,
                'synced_at' => Carbon::now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'transaction_id' => $transaction->id,
                'invoice_no' => $transaction->invoice_no,
                'offline_invoice_no' => $offline_invoice_no,
                'has_negative_stock' => count($negative_stock_items) > 0,
                'negative_stock_items' => $negative_stock_items,
                'msg' => trans('sale.pos_sale_added'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::emergency('Offline sale sync failed [' . $uuid . ']: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());

            try {
                OfflineSyncLog::updateOrCreate(
                    ['offline_sale_uuid' => $uuid],
                    [
                        'business_id' => $business_id,
                        'location_id' => $payload['location_id'] ?? null,
                        'user_id' => $user_id,
                        'offline_invoice_no' => $offline_invoice_no,
                        'device_id' => $device_id,
                        'status' => 'failed',
                        'error_message' => $e->getMessage(),
                        'offline_created_at' => ! empty($offline_created_at) ? Carbon::parse($offline_created_at) : null,
                    ]
                );
            } catch (\Exception $ignored) {
            }

            return response()->json([
                'success' => false,
                'msg' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Returns recent offline sync logs & negative stock warnings for the business.
     */
    public function logs(Request $request)
    {
        $business_id = $request->session()->get('user.business_id');
        $query = OfflineSyncLog::where('business_id', $business_id);
        if (! auth()->user()->can('sell.view') && ! auth()->user()->can('superadmin')) {
            $query->where('user_id', auth()->id());
        }
        $logs = $query->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        return response()->json([
            'success' => true,
            'logs' => $logs,
            'negative_stock_count' => $logs->where('has_negative_stock', true)->count(),
        ]);
    }
}
