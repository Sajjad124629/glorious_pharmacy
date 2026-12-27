(function (window, $) {
    'use strict';

    var cache = {
        bootstrap: null,
        productsByVariation: {},
        productsList: [],
        customersById: {},
        customersList: [],
        taxRatesById: {},
        locationsById: {},
        typesOfServiceById: {}
    };

    var bootstrapPromise = null;
    var readyPromise = null;

    function whenReady() {
        if (!readyPromise) {
            readyPromise = loadFromIndexedDB();
        }
        return readyPromise;
    }

    function getBaseUrl() {
        return (typeof base_path !== 'undefined' && base_path) ? base_path.replace(/\/$/, '') : '';
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function numFormat(val, precision) {
        var n = parseFloat(val);
        if (isNaN(n)) n = 0;
        var p = typeof precision === 'number' ? precision : (cache.bootstrap ? cache.bootstrap.business.currency_precision : 2);
        return n.toFixed(p);
    }

    function qtyFormat(val) {
        var n = parseFloat(val);
        if (isNaN(n)) n = 0;
        var p = cache.bootstrap ? cache.bootstrap.business.quantity_precision : 2;
        return n.toFixed(p);
    }

    function formatCurrency(val) {
        var b = cache.bootstrap ? cache.bootstrap.business : null;
        var sym = b && b.currency ? b.currency.symbol : '';
        var placement = b && b.currency ? b.currency.symbol_placement : 'before';
        var formatted = numFormat(val);
        if (placement === 'after') {
            return formatted + ' ' + sym;
        }
        return sym + ' ' + formatted;
    }

    function parseFormNumber(val) {
        if (typeof __read_number === 'function' && val && val.jquery) {
            return __read_number(val);
        }
        if (typeof __number_uf === 'function') {
            return parseFloat(__number_uf(String(val || 0))) || 0;
        }
        return parseFloat(String(val || '0').replace(/,/g, '')) || 0;
    }

    function indexBootstrapData(data, pendingSales, offlineCustomers) {
        if (!data) return;
        cache.bootstrap = data;
        cache.locationsById = {};
        (data.locations || []).forEach(function (loc) {
            cache.locationsById[String(loc.id)] = loc;
        });

        cache.taxRatesById = {};
        (data.tax_rates || []).forEach(function (t) {
            cache.taxRatesById[String(t.id)] = t;
        });

        cache.typesOfServiceById = {};
        (data.types_of_service || []).forEach(function (tos) {
            cache.typesOfServiceById[String(tos.id)] = tos;
        });

        // Compute pending local deductions per (variation_id, location_id) and per lot_no_line_id
        var pendingDeductions = {};
        var pendingLotDeductions = {};
        (pendingSales || []).forEach(function (s) {
            if (s.status === 'synced') return;
            var p = s.payload || {};
            if (p.status !== 'final' || p.is_suspend == 1) return;
            var locId = String(p.location_id || s.location_id || '');
            var prods = p.products || {};
            Object.keys(prods).forEach(function (k) {
                var item = prods[k];
                if (!item || !item.variation_id) return;
                var q = parseFormNumber(item.quantity) * (parseFormNumber(item.base_unit_multiplier) || 1);
                var dk = locId + ':' + item.variation_id;
                pendingDeductions[dk] = (pendingDeductions[dk] || 0) + q;
                if (item.lot_no_line_id) {
                    var lk = dk + ':' + String(item.lot_no_line_id);
                    pendingLotDeductions[lk] = (pendingLotDeductions[lk] || 0) + q;
                }
            });
        });

        cache.productsByVariation = {};
        cache.productsList = (data.products || []).map(function (prod) {
            var copy = Object.assign({}, prod);
            var stocks = Object.assign({}, prod.location_stocks || {});
            Object.keys(stocks).forEach(function (locId) {
                var dk = locId + ':' + prod.variation_id;
                if (pendingDeductions[dk]) {
                    stocks[locId] = (parseFloat(stocks[locId]) || 0) - pendingDeductions[dk];
                }
            });
            copy.location_stocks = stocks;

            var lotsByLoc = {};
            if (prod.lot_numbers_by_location) {
                Object.keys(prod.lot_numbers_by_location).forEach(function (locId) {
                    var dk = locId + ':' + prod.variation_id;
                    lotsByLoc[locId] = (prod.lot_numbers_by_location[locId] || []).map(function (lot) {
                        var lCopy = Object.assign({}, lot);
                        var lk = dk + ':' + String(lCopy.purchase_line_id);
                        if (pendingLotDeductions[lk]) {
                            lCopy.qty_available = Math.max(0, (parseFloat(lCopy.qty_available) || 0) - pendingLotDeductions[lk]);
                        }
                        return lCopy;
                    });
                });
            }
            copy.lot_numbers_by_location = lotsByLoc;

            cache.productsByVariation[String(copy.variation_id)] = copy;
            return copy;
        });

        cache.customersById = {};
        cache.customersList = [];
        (data.customers || []).forEach(function (c) {
            var copy = Object.assign({ local_key: 'id_' + c.id }, c);
            cache.customersById[String(c.id)] = copy;
            cache.customersList.push(copy);
        });
        (offlineCustomers || []).forEach(function (oc) {
            if (oc.status === 'synced' && oc.server_id && cache.customersById[String(oc.server_id)]) {
                return;
            }
            var custObj = Object.assign({}, oc.local_customer || {});
            custObj.local_key = 'offline_' + oc.offline_contact_uuid;
            custObj.id = oc.server_id ? oc.server_id : ('offline:' + oc.offline_contact_uuid);
            custObj.offline_contact_uuid = oc.offline_contact_uuid;
            cache.customersById[String(custObj.id)] = custObj;
            cache.customersList.unshift(custObj);
        });
    }

    function loadFromIndexedDB() {
        if (!window.OfflineDB) return Promise.resolve(null);
        return Promise.all([
            window.OfflineDB.getMeta('bootstrap'),
            window.OfflineDB.getAll('offline_sales'),
            window.OfflineDB.getAll('offline_customers'),
            window.OfflineDB.getAll('products'),
            window.OfflineDB.getAll('customers')
        ]).then(function (res) {
            var data = res[0];
            var sales = res[1] || [];
            var custs = res[2] || [];
            var fallbackProducts = res[3] || [];
            var fallbackCustomers = res[4] || [];
            if (data) {
                indexBootstrapData(data, sales, custs);
            } else if (fallbackProducts.length > 0) {
                indexBootstrapData({
                    products: fallbackProducts,
                    customers: fallbackCustomers,
                    locations: [],
                    tax_rates: [],
                    types_of_service: [],
                    business: {}
                }, sales, custs);
            }
            return data;
        });
    }

    function refreshBootstrap(showToast) {
        if (!window.OfflineDB) return Promise.resolve(null);
        if (bootstrapPromise) return bootstrapPromise;

        bootstrapPromise = fetch(getBaseUrl() + '/pos/offline/bootstrap', {
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' }
        })
            .then(function (res) {
                if (!res.ok) throw new Error('Bootstrap HTTP ' + res.status);
                return res.json();
            })
            .then(function (data) {
                if (!data || !data.success) throw new Error('Invalid bootstrap payload');
                return Promise.all([
                    window.OfflineDB.setMeta('bootstrap', data),
                    window.OfflineDB.setMeta('snapshot_at', data.snapshot_at),
                    window.OfflineDB.clearAndBulkPut('products', data.products || []),
                    window.OfflineDB.getAll('offline_sales'),
                    window.OfflineDB.getAll('offline_customers')
                ]).then(function (res) {
                    var sales = res[3] || [];
                    var custs = res[4] || [];
                    indexBootstrapData(data, sales, custs);

                    var custRecords = cache.customersList.map(function (c) {
                        return Object.assign({}, c);
                    });
                    return window.OfflineDB.clearAndBulkPut('customers', custRecords).then(function () {
                        if (window.OfflineSync) {
                            window.OfflineSync.refreshCounts();
                        }
                        if (showToast && typeof toastr !== 'undefined') {
                            toastr.success('Offline POS catalog & settings refreshed (' + (data.products || []).length + ' products).');
                        }
                        return data;
                    });
                });
            })
            .catch(function () {
                if (showToast && typeof toastr !== 'undefined') {
                    toastr.warning('Could not refresh online cache: using saved offline catalog.');
                }
                return loadFromIndexedDB().then(function (d) {
                    ensureOfflineGridAndTables();
                    return d;
                });
            })
            .finally(function () {
                bootstrapPromise = null;
            });

        return bootstrapPromise;
    }

    function getProductStock(prod, locationId) {
        if (!prod) return 0;
        var stocks = prod.location_stocks || {};
        if (stocks[String(locationId)] !== undefined) {
            return parseFloat(stocks[String(locationId)]) || 0;
        }
        return 0;
    }

    function getUnitPriceWithContext(prod, priceGroupId, customerId) {
        if (!prod) return { default_sell_price: 0, sell_price_inc_tax: 0 };
        var defaultPrice = parseFloat(prod.default_sell_price) || 0;
        var sellPriceIncTax = parseFloat(prod.sell_price_inc_tax) || 0;

        if (prod.not_for_selling == 1) {
            return { default_sell_price: 0, sell_price_inc_tax: 0 };
        }

        // Apply price group if set
        if (priceGroupId && prod.group_prices && prod.group_prices[String(priceGroupId)] !== undefined) {
            var gpPrice = parseFloat(prod.group_prices[String(priceGroupId)]) || 0;
            if (gpPrice > 0) {
                sellPriceIncTax = gpPrice;
                var taxRate = prod.tax_id && cache.taxRatesById[String(prod.tax_id)]
                    ? parseFloat(cache.taxRatesById[String(prod.tax_id)].amount) || 0
                    : 0;
                if (prod.tax_type === 'exclusive' && taxRate > 0) {
                    defaultPrice = gpPrice / (1 + taxRate / 100);
                } else {
                    defaultPrice = gpPrice;
                }
            }
        }

        // Apply customer group percentage if any
        if (customerId && cache.customersById[String(customerId)]) {
            var cust = cache.customersById[String(customerId)];
            if (cust.price_calculation_type === 'percentage' && cust.customer_group_discount) {
                var pct = parseFloat(cust.customer_group_discount) || 0;
                defaultPrice = defaultPrice + (pct * defaultPrice / 100);
                sellPriceIncTax = sellPriceIncTax + (pct * sellPriceIncTax / 100);
            }
        }

        return {
            default_sell_price: defaultPrice,
            sell_price_inc_tax: sellPriceIncTax
        };
    }

    function searchProducts(opts) {
        var term = (opts.term || '').trim().toLowerCase();
        var locationId = String(opts.location_id || '');
        var priceGroupId = opts.price_group || '';
        var list = cache.productsList || [];
        var results = [];

        for (var i = 0; i < list.length; i++) {
            var p = list[i];
            if (locationId && p.location_ids && p.location_ids.indexOf(parseInt(locationId, 10)) === -1 && p.location_ids.indexOf(locationId) === -1) {
                continue;
            }
            if (opts.not_for_selling !== undefined && parseInt(p.not_for_selling, 10) !== parseInt(opts.not_for_selling, 10)) {
                continue;
            }

            var matchedLot = null;
            if (term) {
                var matchName = (p.name || '').toLowerCase().indexOf(term) !== -1;
                var matchSku = (p.sku || '').toLowerCase().indexOf(term) !== -1;
                var matchSubSku = (p.sub_sku || '').toLowerCase().indexOf(term) !== -1;
                var matchVar = (p.variation_name || '').toLowerCase().indexOf(term) !== -1;

                if (!matchName && !matchSku && !matchSubSku && !matchVar) {
                    var locLots = (p.lot_numbers_by_location && p.lot_numbers_by_location[locationId]) || [];
                    for (var li = 0; li < locLots.length; li++) {
                        if (locLots[li].lot_number && String(locLots[li].lot_number).toLowerCase().indexOf(term) !== -1) {
                            matchedLot = locLots[li];
                            break;
                        }
                    }
                    if (!matchedLot) {
                        continue;
                    }
                }
            }

            var stock = getProductStock(p, locationId);
            var prices = getUnitPriceWithContext(p, priceGroupId, $('#customer_id').val());
            results.push({
                variation_id: p.variation_id,
                product_id: p.product_id,
                name: p.name,
                type: p.product_type,
                variation: p.variation_name,
                sub_sku: p.sub_sku,
                selling_price: prices.sell_price_inc_tax,
                enable_stock: p.enable_stock,
                qty_available: matchedLot ? matchedLot.qty_available : stock,
                lot_number: matchedLot ? matchedLot.lot_number : null,
                exp_date: matchedLot ? matchedLot.exp_date : null,
                purchase_line_id: matchedLot ? matchedLot.purchase_line_id : null
            });
            if (results.length >= 30) break;
        }
        return results;
    }

    function renderProductSuggestions(opts) {
        var locationId = String(opts.location_id || $('#location_id').val() || '');
        var categoryId = opts.category_id;
        var brandId = opts.brand_id;
        var isEnabledStock = opts.is_enabled_stock;
        var page = parseInt(opts.page || '1', 10);
        var perPage = 50;

        var filtered = (cache.productsList || []).filter(function (p) {
            if (locationId && p.location_ids && p.location_ids.indexOf(parseInt(locationId, 10)) === -1 && p.location_ids.indexOf(locationId) === -1) {
                return false;
            }
            if (categoryId && categoryId !== 'all') {
                if (categoryId === 'rm') {
                    if (parseInt(p.not_for_selling, 10) !== 1) return false;
                } else {
                    if (parseInt(p.not_for_selling, 10) !== 0) return false;
                    if (String(p.category_id) !== String(categoryId) && String(p.sub_category_id) !== String(categoryId)) {
                        return false;
                    }
                }
            } else {
                if (parseInt(p.not_for_selling, 10) !== 0) return false;
            }
            if (brandId && brandId !== 'all' && String(p.brand_id) !== String(brandId)) {
                return false;
            }
            if (isEnabledStock === 'product' && parseInt(p.enable_stock, 10) !== 1) {
                return false;
            }
            if (isEnabledStock === 'service' && parseInt(p.enable_stock, 10) !== 0) {
                return false;
            }
            return true;
        });

        var start = (page - 1) * perPage;
        var slice = filtered.slice(start, start + perPage);

        if (slice.length === 0) {
            return '<input type="hidden" id="no_products_found"><div class="col-md-12"><h4 class="text-center">No products to display</h4></div>';
        }

        var showPrices = cache.bootstrap && cache.bootstrap.business && cache.bootstrap.business.pos_settings && cache.bootstrap.business.pos_settings.show_pricing_on_product_sugesstion;
        var html = '';
        slice.forEach(function (p) {
            var catSuffix = p.category_name ? ' - ' + escapeHtml(p.category_name) : '';
            var title = escapeHtml(p.name) + (p.product_type === 'variable' ? ' - ' + escapeHtml(p.variation_name) : '') + catSuffix + ' (' + escapeHtml(p.sub_sku) + ')';
            if (showPrices) {
                title += ' ' + escapeHtml(formatCurrency(p.sell_price_inc_tax));
            }
            var imgUrl = p.image_url || (getBaseUrl() + '/img/default.png');
            html += '<div class="col-md-4 col-xs-4 product_list no-print">' +
                '<div class="product_box" data-variation_id="' + p.variation_id + '" title="' + title + '">' +
                '<div class="image-container" style="background-image: url(\'' + escapeHtml(imgUrl) + '\'); background-repeat: no-repeat; background-position: center; background-size: contain;"></div>' +
                '<div class="text_div">' +
                '<small class="text text-muted">' + escapeHtml(p.name) + (p.product_type === 'variable' ? ' - ' + escapeHtml(p.variation_name) : '') + catSuffix + '</small>' +
                ' <small class="text-muted">(' + escapeHtml(p.sub_sku) + ')</small>' +
                '</div></div></div>';
        });
        return html;
    }

    function buildModifierModalHtml(product, rowCount) {
        if (!product.modifier_sets || !product.modifier_sets.length) {
            return '';
        }
        var modalId = 'modifier_' + rowCount + '_' + Date.now();
        var panelsHtml = '<div class="panel-group" id="accordion' + modalId + '" role="tablist" aria-multiselectable="true">';
        product.modifier_sets.forEach(function (ms, idx) {
            var collapseId = 'collapse' + ms.id + modalId;
            var varsHtml = '';
            (ms.variations || []).forEach(function (mv) {
                varsHtml += '<label class="btn btn-primary">' +
                    '<input type="checkbox" autocomplete="off" value="' + mv.id + '"> ' + escapeHtml(mv.name) +
                    '</label>';
            });
            panelsHtml += '<div class="panel panel-default">' +
                '<div class="panel-heading" role="tab">' +
                '<h4 class="panel-title"><a role="button" data-toggle="collapse" data-parent="#accordion' + modalId + '" href="#' + collapseId + '" aria-expanded="true">' + escapeHtml(ms.name) + '</a></h4>' +
                '</div>' +
                '<input type="hidden" class="modifiers_exist" value="true">' +
                '<input type="hidden" class="index" value="' + rowCount + '">' +
                '<div id="' + collapseId + '" class="panel-collapse collapse ' + (idx === 0 ? 'in' : '') + '" role="tabpanel">' +
                '<div class="panel-body"><div class="btn-group" data-toggle="buttons">' + varsHtml + '</div></div>' +
                '</div></div>';
        });
        panelsHtml += '</div>';

        return '<div><span class="selected_modifiers"></span>&nbsp;' +
            '<i class="fa fa-external-link-alt cursor-pointer text-primary select-modifiers-btn" title="Modifiers for product" data-toggle="modal" data-target="#' + modalId + '"></i></div>' +
            '<div class="modal fade modifier_modal" id="' + modalId + '" tabindex="-1" role="dialog">' +
            '<div class="modal-dialog" role="document"><div class="modal-content">' +
            '<div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>' +
            '<h4 class="modal-title">Modifiers for product: <span class="text-success">' + escapeHtml(product.product_name) + '</span></h4></div>' +
            '<div class="modal-body">' + panelsHtml + '</div>' +
            '<div class="modal-footer">' +
            '<button data-url="' + getBaseUrl() + '/modules/add-selected-modifiers" type="button" class="btn btn-primary add_modifier" data-dismiss="modal">Add</button>' +
            '<button type="button" class="btn btn-default" data-dismiss="modal">Close</button>' +
            '</div></div></div></div>' +
            '<script type="text/javascript">if(typeof $ !== "undefined"){$(document).ready(function(){$("div#' + modalId + '").modal("show");});}</script>';
    }

    function renderSelectedModifiersHtml(selectedIds, index, quantity) {
        if (!selectedIds || !selectedIds.length) return '';
        var qty = parseFloat(quantity) || 1;
        var map = {};
        (cache.productsList || []).forEach(function (p) {
            (p.modifier_sets || []).forEach(function (ms) {
                (ms.variations || []).forEach(function (mv) {
                    map[String(mv.id)] = mv;
                });
            });
        });

        var html = '<small>';
        selectedIds.forEach(function (id) {
            var mv = map[String(id)];
            if (!mv) return;
            var priceStr = numFormat(mv.sell_price_inc_tax);
            var qtyStr = qtyFormat(qty);
            html += '<div class="product_modifier">' +
                escapeHtml(mv.name) + '(<span class="modifier_price_text">' + priceStr + '</span> X <span class="modifier_qty_text">' + qtyStr + '</span>)' +
                '<input type="hidden" name="products[' + index + '][modifier][]" value="' + mv.id + '">' +
                '<input type="hidden" class="modifiers_price" name="products[' + index + '][modifier_price][]" value="' + priceStr + '">' +
                '<input type="hidden" class="modifiers_quantity" name="products[' + index + '][modifier_quantity][]" value="' + qty + '">' +
                '<input type="hidden" name="products[' + index + '][modifier_set_id][]" value="' + mv.product_id + '">' +
                '</div>';
        });
        html += '</small>';
        return html;
    }

    function buildProductRow(variationId, locationId, options) {
        options = options || {};
        var prod = cache.productsByVariation[String(variationId)];
        if (!prod) {
            return { success: false, msg: 'Product not found in offline cache.' };
        }

        var b = cache.bootstrap ? cache.bootstrap.business : {};
        var perms = cache.bootstrap ? cache.bootstrap.permissions : {};
        var posSettings = b.pos_settings || {};
        var rowCount = parseInt(options.product_row || '0', 10) + 1;
        var qty = parseFloat(options.quantity || '1') || 1;
        var stock = getProductStock(prod, locationId);
        var allowOverselling = !!posSettings.allow_overselling;
        var isDraft = !!options.is_draft;
        var isSalesOrder = !!options.is_sales_order;

        if (!allowOverselling && !isDraft && !isSalesOrder && prod.enable_stock == 1 && stock <= 0) {
            return { success: false, msg: 'Out of stock in local cache (' + escapeHtml(prod.name) + ').' };
        }

        var prices = getUnitPriceWithContext(prod, options.price_group, options.customer_id);
        var hideTax = (b.enable_inline_tax == 1) ? '' : 'hide';
        var taxId = hideTax === 'hide' ? null : prod.tax_id;
        var unitPriceIncTax = hideTax === 'hide' ? prices.default_sell_price : prices.sell_price_inc_tax;
        var itemTax = hideTax === 'hide' ? 0 : Math.max(0, prices.sell_price_inc_tax - prices.default_sell_price);

        var editPrice = !!perms.edit_price;
        var editPriceSaleScreen = !!perms.edit_price_sale_screen;
        var editDiscount = !!perms.edit_discount;
        var displayName = escapeHtml(prod.product_name) + '<br/>' + escapeHtml(prod.sub_sku) +
            (prod.brand ? ' ' + escapeHtml(prod.brand) : '') +
            (prod.category_name ? ' - ' + escapeHtml(prod.category_name) : '');

        var nameHtml = (editPrice || editDiscount)
            ? '<div title="Click to edit price/discount"><span class="text-link text-info cursor-pointer" data-toggle="modal" data-target="#row_edit_product_price_modal_' + rowCount + '">' + displayName + ' &nbsp;<i class="fa fa-info-circle"></i></span></div>'
            : displayName;

        var stockHtml = prod.enable_stock
            ? '<br><small class="text-muted" style="white-space: nowrap;">Current stock: ' + qtyFormat(stock) + ' ' + escapeHtml(prod.unit || '') + '</small>'
            : '';

        // Tax options
        var taxOptions = '<option value="">Select</option>';
        (cache.bootstrap.tax_rates || []).forEach(function (tr) {
            var sel = (String(taxId) === String(tr.id)) ? ' selected' : '';
            taxOptions += '<option value="' + tr.id + '" data-rate="' + tr.amount + '"' + sel + '>' + escapeHtml(tr.name) + '</option>';
        });

        // Edit product price modal (pharmacy renders line_discount_* inline in table columns)
        var modalHtml = '<div class="modal fade row_edit_product_price_model" id="row_edit_product_price_modal_' + rowCount + '" tabindex="-1" role="dialog">' +
            '<div class="modal-dialog" role="document"><div class="modal-content">' +
            '<div class="modal-header"><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>' +
            '<h4 class="modal-title">' + escapeHtml(prod.product_name) + ' - ' + escapeHtml(prod.sub_sku) + '</h4></div>' +
            '<div class="modal-body"><div class="row">' +
            '<div class="form-group col-xs-12 ' + (editPriceSaleScreen ? '' : 'hide') + '"><label>Unit Price</label>' +
            '<input type="text" name="products[' + rowCount + '][unit_price]" class="form-control pos_unit_price input_number mousetrap" value="' + numFormat(prices.default_sell_price) + '"></div>' +
            (!editPriceSaleScreen ? '<div class="form-group col-xs-12"><strong>Unit Price:</strong> ' + numFormat(prices.default_sell_price) + '</div>' : '') +
            '<div class="form-group col-xs-12 ' + hideTax + '"><label>Tax</label>' +
            '<input type="hidden" name="products[' + rowCount + '][item_tax]" class="item_tax" value="' + numFormat(itemTax) + '">' +
            '<select name="products[' + rowCount + '][tax_id]" class="form-control tax_id">' + taxOptions + '</select></div>' +
            '<div class="form-group col-xs-12"><label>Description</label>' +
            '<textarea class="form-control" name="products[' + rowCount + '][sell_line_note]" rows="3"></textarea></div>' +
            '</div></div>' +
            '<div class="modal-footer"><button type="button" class="btn btn-default" data-dismiss="modal">Close</button></div>' +
            '</div></div></div>';

        // Lot number / Expiry dropdown for pharmacy
        var lotHtml = '';
        var maxQtyRule = stock;
        var maxQtyMsg = 'Only ' + qtyFormat(stock) + ' ' + escapeHtml(prod.unit || '') + ' available';
        var lotEnabled = (b.enable_lot_number == 1);
        var expEnabled = (b.enable_product_expiry == 1);
        if ((lotEnabled || expEnabled) && !isSalesOrder) {
            var lots = (prod.lot_numbers_by_location && prod.lot_numbers_by_location[String(locationId)]) || [];
            if (lots.length > 0) {
                var todayStr = new Date().toISOString().slice(0, 10);
                lotHtml = '<select class="form-control lot_number input-sm" name="products[' + rowCount + '][lot_no_line_id]">' +
                    '<option value="">Lot &amp; Expiry</option>';
                lots.forEach(function (lot) {
                    var isSel = options.purchase_line_id && String(options.purchase_line_id) === String(lot.purchase_line_id);
                    if (isSel) {
                        maxQtyRule = parseFloat(lot.qty_available) || 0;
                        maxQtyMsg = 'Only ' + qtyFormat(maxQtyRule) + ' ' + escapeHtml(prod.unit || '') + ' available in selected lot';
                    }
                    var labelParts = [];
                    if (lotEnabled && lot.lot_number) {
                        labelParts.push(escapeHtml(lot.lot_number));
                    }
                    if (expEnabled && lot.exp_date) {
                        var expLabel = 'Exp. date: ' + escapeHtml(lot.exp_date_formatted || lot.exp_date);
                        if (String(lot.exp_date) < todayStr) {
                            expLabel += ' (Expired)';
                        }
                        labelParts.push(expLabel);
                    }
                    if (labelParts.length === 0) {
                        labelParts.push('Qty: ' + qtyFormat(lot.qty_available));
                    }
                    var lotMsgMax = 'Only ' + qtyFormat(lot.qty_available) + ' ' + escapeHtml(prod.unit || '') + ' available in selected lot';
                    lotHtml += '<option value="' + escapeHtml(lot.purchase_line_id) + '" data-qty_available="' + (parseFloat(lot.qty_available) || 0) + '" data-msg-max="' + escapeHtml(lotMsgMax) + '"' + (isSel ? ' selected' : '') + '>' +
                        labelParts.join(' - ') +
                        '</option>';
                });
                lotHtml += '</select>';
            }
        }

        var purchasePriceHtml = '';
        if (perms.view_purchase_price && prod.last_purchased_price !== undefined) {
            purchasePriceHtml = '<span class="text-danger">PP: <strong><span class="display_currency" data-currency_symbol="true">' + numFormat(prod.last_purchased_price) + '</span></strong></span>';
        }

        // Sub units
        var subUnitsHtml = escapeHtml(prod.unit || '');
        var subUnitsObj = prod.sub_units || {};
        var subUnitKeys = Object.keys(subUnitsObj);
        if (subUnitKeys.length > 0) {
            subUnitsHtml = '<br><select name="products[' + rowCount + '][sub_unit_id]" class="form-control input-sm sub_unit">';
            subUnitKeys.forEach(function (k) {
                var su = subUnitsObj[k];
                subUnitsHtml += '<option value="' + escapeHtml(k) + '" data-multiplier="' + su.multiplier + '" data-unit_name="' + escapeHtml(su.name) + '" data-allow_decimal="' + (su.allow_decimal ? 1 : 0) + '">' + escapeHtml(su.name) + '</option>';
            });
            subUnitsHtml += '</select>';
        }

        // Combo inputs
        var comboHtml = '';
        if (prod.product_type === 'combo' && prod.combo_products && prod.combo_products.length) {
            prod.combo_products.forEach(function (cp, k) {
                comboHtml += '<input type="hidden" name="products[' + rowCount + '][combo][' + k + '][product_id]" value="' + cp.product_id + '">' +
                    '<input type="hidden" name="products[' + rowCount + '][combo][' + k + '][variation_id]" value="' + cp.variation_id + '">' +
                    '<input type="hidden" class="combo_product_qty" name="products[' + rowCount + '][combo][' + k + '][quantity]" data-unit_quantity="' + cp.qty_required + '" value="' + (cp.qty_required * qty) + '">';
            });
        }

        // Inline service staff
        var inlineStaffTd = '';
        if (posSettings.inline_service_staff) {
            var staffList = (cache.bootstrap.staff_by_location && cache.bootstrap.staff_by_location[locationId]) || [];
            var staffOpts = '<option value="">Select service staff</option>';
            staffList.forEach(function (st) {
                staffOpts += '<option value="' + st.id + '">' + escapeHtml(st.name) + '</option>';
            });
            inlineStaffTd = '<td><div class="form-group"><div class="input-group">' +
                '<select name="products[' + rowCount + '][res_service_staff_id]" class="form-control select2 order_line_service_staff">' + staffOpts + '</select>' +
                '</div></div></td>';
        }

        // Inline discount columns (matches pharmacy product_row.blade.php)
        var inlineDiscountTds = '';
        if (editDiscount) {
            inlineDiscountTds = '<td>' +
                '<select name="products[' + rowCount + '][line_discount_type]" class="form-control row_discount_type">' +
                '<option value="fixed" selected>Fixed</option><option value="percentage">Percentage</option></select>' +
                '</td>' +
                '<td>' +
                '<input type="text" name="products[' + rowCount + '][line_discount_amount]" class="form-control input_number row_discount_amount" value="' + numFormat(0) + '">' +
                '</td>';
        }

        var decimalAttr = prod.unit_allow_decimal == 1 ? 'data-decimal="1"' : 'data-decimal="0" data-rule-abs_digit="true" data-msg-abs_digit="Decimal not allowed"';
        var maxQtyAttr = (prod.enable_stock && !allowOverselling && !isSalesOrder && !isDraft)
            ? 'data-rule-max-value="' + maxQtyRule + '" data-qty_available="' + stock + '" data-msg-max-value="' + escapeHtml(maxQtyMsg) + '"'
            : '';

        var subtotalType = posSettings.is_pos_subtotal_editable ? 'text' : 'hidden';
        var lineTotal = qty * unitPriceIncTax;
        var rowHtml = '<tr class="product_row" data-row_index="' + rowCount + '">' +
            '<td>' + nameHtml + stockHtml +
            '<input type="hidden" class="enable_sr_no" value="' + (prod.enable_sr_no || 0) + '">' +
            '<input type="hidden" class="product_type" name="products[' + rowCount + '][product_type]" value="' + escapeHtml(prod.product_type) + '">' +
            modalHtml +
            '<div class="modifiers_html"></div>' +
            lotHtml +
            purchasePriceHtml +
            '</td>' +
            '<td>' +
            '<input type="hidden" name="products[' + rowCount + '][product_id]" class="form-control product_id" value="' + prod.product_id + '">' +
            '<input type="hidden" value="' + prod.variation_id + '" name="products[' + rowCount + '][variation_id]" class="row_variation_id">' +
            '<input type="hidden" value="' + (prod.enable_stock || 0) + '" name="products[' + rowCount + '][enable_stock]">' +
            '<div class="input-group input-number">' +
            '<span class="input-group-btn"><button type="button" class="btn btn-default quantity-down"><i class="fa fa-minus text-danger"></i></button></span>' +
            '<input type="text" data-min="1" class="form-control pos_quantity input_number mousetrap input_quantity" value="' + qtyFormat(qty) + '" name="products[' + rowCount + '][quantity]" data-allow-overselling="' + (allowOverselling ? 'true' : 'false') + '" ' + decimalAttr + ' data-rule-required="true" data-msg-required="Required" ' + maxQtyAttr + '>' +
            '<span class="input-group-btn"><button type="button" class="btn btn-default quantity-up"><i class="fa fa-plus text-success"></i></button></span>' +
            '</div>' +
            '<input type="hidden" name="products[' + rowCount + '][product_unit_id]" value="' + (prod.unit_id || '') + '">' +
            subUnitsHtml +
            '<input type="hidden" class="base_unit_multiplier" name="products[' + rowCount + '][base_unit_multiplier]" value="1">' +
            '<input type="hidden" class="hidden_base_unit_sell_price" value="' + prices.default_sell_price + '">' +
            comboHtml +
            '</td>' +
            inlineStaffTd +
            '<td class="' + hideTax + '">' +
            '<input type="text" name="products[' + rowCount + '][unit_price_inc_tax]" class="form-control pos_unit_price_inc_tax input_number" value="' + numFormat(unitPriceIncTax) + '"' + (!editPrice ? ' readonly' : '') + '>' +
            '</td>' +
            inlineDiscountTds +
            '<td class="text-center">' +
            '<input type="' + subtotalType + '" class="form-control pos_line_total ' + (posSettings.is_pos_subtotal_editable ? 'input_number' : '') + '" value="' + numFormat(lineTotal) + '">' +
            '<span class="display_currency pos_line_total_text ' + (posSettings.is_pos_subtotal_editable ? 'hide' : '') + '" data-currency_symbol="true">' + lineTotal + '</span>' +
            '</td>' +
            '<td class="text-center v-center"><i class="fa fa-times text-danger pos_remove_row cursor-pointer" aria-hidden="true"></i></td>' +
            '</tr>';

        var htmlModifier = buildModifierModalHtml(prod, rowCount);

        return {
            success: true,
            enable_sr_no: String(prod.enable_sr_no || 0),
            html_content: rowHtml,
            html_modifier: htmlModifier || null
        };
    }

    function renderLocationTablesAndStaff(locationId) {
        if (!cache.bootstrap) return '';
        var b = cache.bootstrap.business || {};
        var modules = b.enabled_modules || [];
        var posSettings = b.pos_settings || {};
        var locId = String(locationId || '');
        var tablesEnabled = modules.indexOf('tables') !== -1;
        var staffEnabled = modules.indexOf('service_staff') !== -1;
        var isStaffReq = posSettings.is_service_staff_required == 1;
        var html = '';

        if (tablesEnabled) {
            var tables = (cache.bootstrap.tables_by_location && cache.bootstrap.tables_by_location[locId]) || [];
            html += '<div class="col-sm-4"><div class="form-group"><div class="input-group">' +
                '<span class="input-group-addon"><i class="fa fa-table"></i></span>' +
                '<select name="res_table_id" class="form-control"><option value="">Select Table</option>';
            tables.forEach(function (t) {
                html += '<option value="' + t.id + '">' + escapeHtml(t.name) + '</option>';
            });
            html += '</select></div></div></div>';
        }

        if (staffEnabled) {
            var staff = (cache.bootstrap.staff_by_location && cache.bootstrap.staff_by_location[locId]) || [];
            html += '<div class="col-sm-4"><div class="form-group"><div class="input-group">' +
                '<span class="input-group-addon"><i class="fa fa-user-secret"></i></span>' +
                '<select name="res_waiter_id" id="res_waiter_id" class="form-control"' + (isStaffReq ? ' required' : '') + '><option value="">Select Service Staff</option>';
            staff.forEach(function (st) {
                html += '<option value="' + st.id + '">' + escapeHtml(st.name) + '</option>';
            });
            html += '</select>';
            if (posSettings.inline_service_staff) {
                html += '<div class="input-group-btn"><button type="button" class="btn btn-default bg-white btn-flat" id="select_all_service_staff" title="Select same for all rows"><i class="fa fa-check"></i></button></div>';
            }
            html += '</div></div></div>';
        }
        return html;
    }

    function searchCustomers(term) {
        var q = (term || '').trim().toLowerCase();
        var list = cache.customersList || [];
        var matches = [];
        for (var i = 0; i < list.length; i++) {
            var c = list[i];
            if (!q) {
                matches.push(c);
            } else {
                var nameHit = (c.name || '').toLowerCase().indexOf(q) !== -1;
                var mobileHit = (c.mobile || '').toLowerCase().indexOf(q) !== -1;
                var bizHit = (c.supplier_business_name || '').toLowerCase().indexOf(q) !== -1;
                var cidHit = (c.contact_id || '').toLowerCase().indexOf(q) !== -1;
                if (nameHit || mobileHit || bizHit || cidHit) {
                    matches.push(c);
                }
            }
            if (matches.length >= 30) break;
        }
        return matches;
    }

    function saveOfflineCustomer(form) {
        if (!window.OfflineDB) return Promise.reject(new Error('OfflineDB unavailable'));
        var $form = $(form);
        var arr = $form.serializeArray();
        var payload = {};
        arr.forEach(function (pair) {
            payload[pair.name] = pair.value;
        });

        var uuid = window.OfflineDB.generateUUID();
        payload.offline_contact_uuid = uuid;

        var fullName = [payload.prefix, payload.first_name, payload.middle_name, payload.last_name]
            .filter(Boolean).join(' ').trim();
        if (!fullName) fullName = payload.name || 'Offline Customer';
        payload.name = fullName;
        if (!payload.first_name) payload.first_name = fullName;
        if (!payload.type) payload.type = 'customer';

        var localCust = {
            local_key: 'offline_' + uuid,
            id: 'offline:' + uuid,
            text: fullName,
            name: fullName,
            supplier_business_name: payload.supplier_business_name || '',
            mobile: payload.mobile || '',
            contact_id: payload.contact_id || '',
            offline_contact_uuid: uuid,
            balance: 0,
            credit_limit: payload.credit_limit ? parseFloat(payload.credit_limit) : null,
            pay_term_number: payload.pay_term_number || '',
            pay_term_type: payload.pay_term_type || '',
            customer_group_id: payload.customer_group_id || null,
            price_calculation_type: null,
            selling_price_group_id: null,
            customer_group_discount: 0,
            shipping_address: payload.shipping_address || '',
            is_default: 0
        };

        var queueRecord = {
            offline_contact_uuid: uuid,
            payload: payload,
            local_customer: localCust,
            status: 'pending',
            server_id: null,
            created_at: new Date().toISOString(),
            error: null
        };

        return Promise.all([
            window.OfflineDB.putItem('offline_customers', queueRecord),
            window.OfflineDB.putItem('customers', localCust)
        ]).then(function () {
            cache.customersById[localCust.id] = localCust;
            cache.customersList.unshift(localCust);

            var displayLabel = fullName + (localCust.supplier_business_name ? ' ' + localCust.supplier_business_name : '');
            $('select#customer_id').append($('<option>', { value: localCust.id, text: displayLabel }));
            $('select#customer_id').val(localCust.id).trigger('change');
            $('div.contact_modal').modal('hide');
            $form.find('button[type="submit"]').removeAttr('disabled');

            if (typeof toastr !== 'undefined') {
                toastr.success('Customer saved offline! Will sync automatically when online.');
            }
            if (window.OfflineSync) {
                window.OfflineSync.refreshCounts();
            }
            return localCust;
        });
    }

    function buildPaymentRowHtml(rowIndex) {
        var paymentTypes = (cache.bootstrap && cache.bootstrap.payment_types) || { cash: 'Cash', card: 'Card' };
        var accounts = (cache.bootstrap && cache.bootstrap.accounts) || {};
        var accountKeys = Object.keys(accounts);
        var hasAccounts = accountKeys.length > 0;
        var colClass = hasAccounts ? 'col-md-4' : 'col-md-6';

        var opts = '';
        Object.keys(paymentTypes).forEach(function (k) {
            opts += '<option value="' + escapeHtml(k) + '"' + (k === 'cash' ? ' selected' : '') + '>' + escapeHtml(paymentTypes[k]) + '</option>';
        });

        var accountColHtml = '';
        if (hasAccounts) {
            var accOpts = '';
            accountKeys.forEach(function (ak) {
                accOpts += '<option value="' + escapeHtml(ak) + '">' + escapeHtml(accounts[ak]) + '</option>';
            });
            accountColHtml = '<div class="' + colClass + '"><div class="form-group"><label>Payment Account:</label><div class="input-group">' +
                '<span class="input-group-addon"><i class="fas fa-money-bill-alt"></i></span>' +
                '<select name="payment[' + rowIndex + '][account_id]" class="form-control select2 account-dropdown" id="account_' + rowIndex + '" style="width:100%;">' + accOpts + '</select>' +
                '</div></div></div>';
        }

        return '<div class="col-md-12"><div class="box box-solid payment_row bg-lightgray">' +
            '<div class="box-header"><div class="box-tools pull-right">' +
            '<button type="button" class="btn btn-box-tool remove_payment_row"><i class="fa fa-times fa-2x"></i></button>' +
            '</div></div><div class="box-body"><div class="row">' +
            '<div class="' + colClass + '"><div class="form-group"><label>Amount:*</label><div class="input-group">' +
            '<span class="input-group-addon"><i class="fas fa-money-bill-alt"></i></span>' +
            '<input type="text" name="payment[' + rowIndex + '][amount]" class="form-control payment-amount input_number" required id="amount_' + rowIndex + '" value="0.00">' +
            '</div></div></div>' +
            '<div class="' + colClass + '"><div class="form-group"><label>Payment Method:*</label><div class="input-group">' +
            '<span class="input-group-addon"><i class="fas fa-money-bill-alt"></i></span>' +
            '<select name="payment[' + rowIndex + '][method]" class="form-control col-md-12 payment_types_dropdown" required id="method_' + rowIndex + '" style="width:100%;">' + opts + '</select>' +
            '</div></div></div>' +
            accountColHtml +
            '<div class="col-md-12"><div class="form-group"><label>Payment note:</label>' +
            '<textarea name="payment[' + rowIndex + '][note]" class="form-control" rows="3" id="note_' + rowIndex + '"></textarea></div></div>' +
            '</div></div></div></div>';
    }

    function parseFormToObject(form) {
        var arr = $(form).serializeArray();
        var root = {};

        arr.forEach(function (pair) {
            var name = pair.name;
            var val = pair.value;
            if (!name || name === '_token') return;

            var parts = [];
            var m;
            var bracketRe = /([^\[\]]+)|\[([^\[\]]*)\]/g;
            while ((m = bracketRe.exec(name)) !== null) {
                parts.push(m[1] !== undefined ? m[1] : m[2]);
            }

            var curr = root;
            for (var i = 0; i < parts.length; i++) {
                var part = parts[i];
                var isLast = (i === parts.length - 1);

                if (isLast) {
                    if (part === '') {
                        if (!Array.isArray(curr)) curr = [];
                        curr.push(val);
                    } else {
                        curr[part] = val;
                    }
                } else {
                    var nextPart = parts[i + 1];
                    if (part === '') {
                        continue;
                    }
                    if (nextPart === '') {
                        if (!Array.isArray(curr[part])) curr[part] = [];
                    } else if (!curr[part] || typeof curr[part] !== 'object' || Array.isArray(curr[part])) {
                        curr[part] = {};
                    }
                    curr = curr[part];
                }
            }
        });

        return root;
    }

    function collectCartDisplayLines() {
        var lines = [];
        $('table#pos_table tbody tr.product_row').each(function () {
            var $tr = $(this);
            var variationId = $tr.find('.row_variation_id').val();
            var prod = cache.productsByVariation[String(variationId)] || {};
            var qty = parseFormNumber($tr.find('input.pos_quantity'));
            var unitPriceInc = parseFormNumber($tr.find('input.pos_unit_price_inc_tax'));
            var lineTotal = parseFormNumber($tr.find('input.pos_line_total'));

            var modifiers = [];
            $tr.find('.product_modifier').each(function () {
                modifiers.push($(this).text().trim());
            });

            lines.push({
                variation_id: variationId,
                name: prod.product_name || $tr.find('td:first').text().trim().split('\n')[0],
                sub_sku: prod.sub_sku || '',
                unit: prod.unit || '',
                quantity: qty,
                unit_price: unitPriceInc,
                line_total: lineTotal,
                modifiers: modifiers
            });
        });
        return lines;
    }

    function buildOfflineReceipt(saleRecord, lines, isSuspendedSlip) {
        var b = (cache.bootstrap && cache.bootstrap.business) || {};
        var loc = cache.locationsById[String(saleRecord.location_id)] || {};
        var layoutId = saleRecord.payload.invoice_layout_id || loc.invoice_layout_id;
        var layout = (cache.bootstrap && cache.bootstrap.invoice_layouts && cache.bootstrap.invoice_layouts[String(layoutId)]) || {};

        var dateStr = new Date(saleRecord.offline_created_at).toLocaleString();
        var tableName = '';
        if (saleRecord.payload.res_table_id && cache.bootstrap && cache.bootstrap.tables_by_location) {
            var tList = cache.bootstrap.tables_by_location[String(saleRecord.location_id)] || [];
            tList.forEach(function (t) {
                if (String(t.id) === String(saleRecord.payload.res_table_id)) tableName = t.name;
            });
        }
        var waiterName = '';
        if (saleRecord.payload.res_waiter_id && cache.bootstrap && cache.bootstrap.staff_by_location) {
            var sList = cache.bootstrap.staff_by_location[String(saleRecord.location_id)] || [];
            sList.forEach(function (st) {
                if (String(st.id) === String(saleRecord.payload.res_waiter_id)) waiterName = st.name;
            });
        }

        var addressParts = [loc.landmark, loc.city, loc.state, loc.zip_code, loc.country].filter(Boolean);

        var rowsHtml = '';
        lines.forEach(function (line) {
            var modHtml = (line.modifiers && line.modifiers.length)
                ? '<br><small>' + line.modifiers.map(escapeHtml).join(', ') + '</small>'
                : '';
            rowsHtml += '<tr>' +
                '<td>' + escapeHtml(line.name) + (line.sub_sku ? ' (' + escapeHtml(line.sub_sku) + ')' : '') + modHtml + '</td>' +
                '<td class="text-right">' + qtyFormat(line.quantity) + ' ' + escapeHtml(line.unit || '') + '</td>' +
                (isSuspendedSlip ? '' : '<td class="text-right">' + formatCurrency(line.unit_price) + '</td><td class="text-right">' + formatCurrency(line.line_total) + '</td>') +
                '</tr>';
        });

        var heading = isSuspendedSlip ? 'Suspended Sale (Offline)' : (layout.invoice_heading || 'Invoice');
        var totalPaid = 0;
        var paymentsObj = saleRecord.payload.payment || {};
        Object.keys(paymentsObj).forEach(function (k) {
            if (paymentsObj[k] && paymentsObj[k].amount) {
                totalPaid += parseFormNumber(paymentsObj[k].amount);
            }
        });
        if (saleRecord.payload.is_credit_sale == 1) totalPaid = 0;
        var changeReturn = parseFormNumber(saleRecord.payload.change_return);
        var netPaid = Math.max(0, totalPaid - changeReturn);
        var totalDue = Math.max(0, parseFloat(saleRecord.final_total) - netPaid);

        var html = '<div style="color:#000 !important; padding:8px; font-family: Arial, sans-serif;">' +
            (layout.logo ? '<div class="text-center"><img src="' + escapeHtml(layout.logo) + '" style="max-height:90px; width:auto;" class="center-block"></div>' : '') +
            '<div class="text-center">' +
            '<h2 style="margin:4px 0;">' + escapeHtml(b.name || '') + (loc.name ? ' - ' + escapeHtml(loc.name) : '') + '</h2>' +
            (addressParts.length ? '<p style="margin:2px 0;"><small>' + escapeHtml(addressParts.join(', ')) + '</small></p>' : '') +
            (loc.mobile ? '<p style="margin:2px 0;"><small>Tel: ' + escapeHtml(loc.mobile) + '</small></p>' : '') +
            '<h3 style="margin:6px 0;">' + escapeHtml(heading) + '</h3>' +
            '</div>' +
            '<div style="border-top:1px dashed #333; border-bottom:1px dashed #333; padding:6px 0; margin:6px 0; font-size:13px;">' +
            '<div><strong>' + escapeHtml(layout.invoice_no_prefix || 'Invoice No:') + '</strong> ' + escapeHtml(saleRecord.offline_invoice_no) + ' <small>(Offline)</small></div>' +
            '<div><strong>' + escapeHtml(layout.date_label || 'Date:') + '</strong> ' + escapeHtml(dateStr) + '</div>' +
            '<div><strong>' + escapeHtml(layout.customer_label || 'Customer:') + '</strong> ' + escapeHtml(saleRecord.customer_name || 'Walk-In Customer') + '</div>' +
            (tableName ? '<div><strong>' + escapeHtml(layout.table_label || 'Table:') + '</strong> ' + escapeHtml(tableName) + '</div>' : '') +
            (waiterName ? '<div><strong>' + escapeHtml(layout.service_staff_label || 'Service Staff:') + '</strong> ' + escapeHtml(waiterName) + '</div>' : '') +
            (saleRecord.payload.additional_notes ? '<div><strong>Note:</strong> ' + escapeHtml(saleRecord.payload.additional_notes) + '</div>' : '') +
            '</div>' +
            '<table class="table table-condensed" style="width:100%; font-size:13px; margin-bottom:6px;">' +
            '<thead><tr><th>Product</th><th class="text-right">Qty</th>' + (isSuspendedSlip ? '' : '<th class="text-right">Unit Price</th><th class="text-right">Subtotal</th>') + '</tr></thead>' +
            '<tbody>' + rowsHtml + '</tbody>' +
            '</table>';

        if (!isSuspendedSlip) {
            html += '<table class="table table-condensed" style="width:100%; font-size:13px; border-top:1px solid #333;">' +
                '<tr><th class="text-right">' + escapeHtml(layout.total_label || 'Total') + ':</th><td class="text-right"><strong>' + formatCurrency(saleRecord.final_total) + '</strong></td></tr>' +
                '<tr><th class="text-right">' + escapeHtml(layout.total_paid_label || 'Total Paid') + ':</th><td class="text-right">' + formatCurrency(netPaid) + '</td></tr>' +
                (changeReturn > 0 ? '<tr><th class="text-right">' + escapeHtml(layout.change_return_label || 'Change Return') + ':</th><td class="text-right">' + formatCurrency(changeReturn) + '</td></tr>' : '') +
                (totalDue > 0 ? '<tr><th class="text-right">' + escapeHtml(layout.total_due_label || 'Total Due') + ':</th><td class="text-right">' + formatCurrency(totalDue) + '</td></tr>' : '') +
                '</table>';
        }

        if (layout.footer_text) {
            html += '<div class="text-center" style="margin-top:8px;">' + layout.footer_text + '</div>';
        }
        html += '</div>';

        return {
            is_enabled: true,
            print_type: 'browser',
            print_title: saleRecord.offline_invoice_no,
            html_content: html
        };
    }

    function printOfflineReceipt(receipt) {
        if (!receipt || !receipt.html_content) return;
        var title = document.title;
        if (receipt.print_title) {
            document.title = receipt.print_title;
        }
        $('#receipt_section').html(receipt.html_content);
        if (typeof $('#receipt_section').printThis === 'function') {
            $('#receipt_section').printThis();
        } else if (typeof __print_receipt === 'function') {
            __print_receipt('receipt_section');
        } else {
            window.print();
        }
        setTimeout(function () {
            document.title = title;
        }, 1200);
    }

    function deductLocalStockForSale(payload) {
        if (!window.OfflineDB || payload.status !== 'final' || payload.is_suspend == 1) {
            return Promise.resolve();
        }
        var locId = String(payload.location_id || '');
        var prods = payload.products || {};
        var updates = [];

        Object.keys(prods).forEach(function (k) {
            var item = prods[k];
            if (!item || !item.variation_id) return;
            var cached = cache.productsByVariation[String(item.variation_id)];
            if (!cached) return;
            if (cached.enable_stock == 1) {
                var dec = parseFormNumber(item.quantity) * (parseFormNumber(item.base_unit_multiplier) || 1);
                if (!cached.location_stocks) cached.location_stocks = {};
                cached.location_stocks[locId] = (parseFloat(cached.location_stocks[locId]) || 0) - dec;

                if (item.lot_no_line_id && cached.lot_numbers_by_location && cached.lot_numbers_by_location[locId]) {
                    cached.lot_numbers_by_location[locId].forEach(function (lot) {
                        if (String(lot.purchase_line_id) === String(item.lot_no_line_id)) {
                            lot.qty_available = Math.max(0, (parseFloat(lot.qty_available) || 0) - dec);
                        }
                    });
                }

                updates.push(window.OfflineDB.putItem('products', cached));
            }
        });

        return Promise.all(updates);
    }

    function saveOfflineSale(form, overrideStatus) {
        if (!window.OfflineDB) {
            return Promise.reject(new Error('Offline database is unavailable'));
        }

        var payload = parseFormToObject(form);
        if (overrideStatus) {
            payload.status = overrideStatus;
        }
        if (!payload.status) {
            payload.status = 'final';
        }
        var isKot = (payload.is_suspend == 1);
        var locId = String(payload.location_id || $('#location_id').val() || '');
        payload.location_id = locId;

        var contactVal = String(payload.contact_id || $('#customer_id').val() || '');
        var offlineContactUuid = null;
        var customerName = 'Walk-In Customer';
        if (contactVal.indexOf('offline:') === 0) {
            offlineContactUuid = contactVal.replace('offline:', '');
        }
        if (cache.customersById[contactVal]) {
            customerName = cache.customersById[contactVal].name;
        } else {
            var selectedText = $('#customer_id option:selected').text();
            if (selectedText) customerName = selectedText;
        }

        var offlineKotUuid = $('#offline_kot_uuid').val() || null;
        if (offlineKotUuid && !isKot && payload.status === 'final') {
            payload.offline_kot_uuid = offlineKotUuid;
        }

        var uuid = window.OfflineDB.generateUUID();
        var offlineInvoiceNo = window.OfflineDB.nextOfflineInvoiceNo();
        var nowIso = new Date().toISOString();
        var deviceId = window.OfflineDB.getOrCreateDeviceId();
        var lines = collectCartDisplayLines();
        var finalTotal = parseFormNumber(payload.final_total || $('#final_total_input').val());

        var saleRecord = {
            offline_sale_uuid: uuid,
            offline_invoice_no: offlineInvoiceNo,
            offline_created_at: nowIso,
            device_id: deviceId,
            business_id: cache.bootstrap && cache.bootstrap.business ? cache.bootstrap.business.id : null,
            location_id: locId,
            status: 'pending',
            is_suspend: isKot ? 1 : 0,
            tx_status: payload.status,
            customer_name: customerName,
            final_total: finalTotal,
            items_count: lines.length,
            offline_contact_uuid: offlineContactUuid,
            offline_kot_uuid: offlineKotUuid,
            payload: payload,
            cart_lines: lines,
            receipt_snapshot: null,
            retry_count: 0,
            error: null
        };

        var receipt = buildOfflineReceipt(saleRecord, lines, isKot);
        saleRecord.receipt_snapshot = receipt;

        var tasks = [window.OfflineDB.putItem('offline_sales', saleRecord)];

        if (isKot) {
            tasks.push(window.OfflineDB.putItem('offline_kots', Object.assign({}, saleRecord)));
        }

        // If finalizing an unsynced offline suspended sale, supersede/remove it locally
        if (!isKot && offlineKotUuid) {
            tasks.push(
                window.OfflineDB.getByKey('offline_sales', offlineKotUuid).then(function (prevKot) {
                    if (prevKot && prevKot.status !== 'synced') {
                        return window.OfflineDB.deleteItem('offline_sales', offlineKotUuid);
                    }
                })
            );
            tasks.push(window.OfflineDB.deleteItem('offline_kots', offlineKotUuid));
        }

        tasks.push(deductLocalStockForSale(payload));

        return Promise.all(tasks).then(function () {
            $('#offline_kot_uuid').val('');

            if (window.OfflineSync) {
                if (!window.OfflineSync.getState().firstOfflineAt) {
                    window.OfflineDB.setMeta('first_offline_at', nowIso);
                }
                window.OfflineSync.refreshCounts();
                window.OfflineSync.checkSevenDayWarning(true);
            }

            return {
                success: 1,
                offline: true,
                msg: (isKot ? 'Suspended sale saved offline' : 'Sale saved offline') + ' (' + offlineInvoiceNo + '). Will sync automatically when online.',
                receipt: receipt
            };
        });
    }

    function openOfflineKotsModal() {
        if (!window.OfflineDB) return;
        Promise.all([
            window.OfflineDB.getMeta('bootstrap'),
            window.OfflineDB.getAll('offline_kots')
        ]).then(function (res) {
            var bootstrap = res[0] || cache.bootstrap || {};
            var serverKots = (bootstrap.suspended_sales || []).filter(function (s) {
                return !s.offline_sale_uuid;
            });
            var localKots = res[1] || [];

            var cardsHtml = '';
            // Render local offline suspended sales first
            localKots.forEach(function (kot) {
                var badge = kot.status === 'synced'
                    ? '<span class="label label-success">Synced: ' + escapeHtml(kot.server_invoice_no || '') + '</span>'
                    : '<span class="label label-warning">Offline Suspended</span>';
                cardsHtml += '<div class="col-xs-6 col-sm-3 no-print"><div class="small-box bg-yellow">' +
                    '<div class="inner text-center">' +
                    (kot.payload && kot.payload.additional_notes ? '<p><i class="fa fa-edit"></i> ' + escapeHtml(kot.payload.additional_notes) + '</p>' : '') +
                    '<p>' + escapeHtml(kot.offline_invoice_no) + ' ' + badge + '<br>' +
                    escapeHtml(new Date(kot.offline_created_at).toLocaleString()) + '<br>' +
                    '<strong><i class="fa fa-user"></i> ' + escapeHtml(kot.customer_name) + '</strong></p>' +
                    '<p><i class="fa fa-cubes"></i> Items: ' + (kot.items_count || 0) + '<br>' +
                    '<i class="fas fa-money-bill-alt"></i> Total: ' + escapeHtml(formatCurrency(kot.final_total)) + '</p>' +
                    '</div>' +
                    '<a href="#" class="small-box-footer bg-blue p-10 offline-kot-load" data-uuid="' + escapeHtml(kot.offline_sale_uuid) + '">Load / Finalize <i class="fa fa-arrow-circle-right"></i></a>' +
                    '<a href="#" class="small-box-footer bg-red offline-kot-delete" data-uuid="' + escapeHtml(kot.offline_sale_uuid) + '">Delete <i class="fas fa-trash"></i></a>' +
                    '<a href="#" class="small-box-footer bg-green offline-kot-print" data-uuid="' + escapeHtml(kot.offline_sale_uuid) + '">Print <i class="fas fa-file-alt"></i></a>' +
                    '</div></div>';
            });

            // Also show cached server suspended sales
            serverKots.forEach(function (sale) {
                cardsHtml += '<div class="col-xs-6 col-sm-3 no-print"><div class="small-box bg-yellow">' +
                    '<div class="inner text-center">' +
                    (sale.additional_notes ? '<p><i class="fa fa-edit"></i> ' + escapeHtml(sale.additional_notes) + '</p>' : '') +
                    '<p>' + escapeHtml(sale.invoice_no) + ' <span class="label label-default">Cached</span><br>' +
                    escapeHtml(sale.transaction_date || '') + '<br>' +
                    '<strong><i class="fa fa-user"></i> ' + escapeHtml(sale.customer_name || 'Walk-In') + '</strong></p>' +
                    '<p><i class="fa fa-cubes"></i> Items: ' + (sale.total_items || 0) + '<br>' +
                    '<i class="fas fa-money-bill-alt"></i> Total: ' + escapeHtml(formatCurrency(sale.final_total)) + '</p>' +
                    (sale.table_name ? 'Table: ' + escapeHtml(sale.table_name) : '') +
                    '</div></div></div>';
            });

            if (!cardsHtml) {
                cardsHtml = '<p class="text-center">No suspended sales found.</p>';
            }

            var modalHtml = '<div class="modal-dialog modal-lg" role="document"><div class="modal-content">' +
                '<div class="modal-header"><button type="button" class="close no-print" data-dismiss="modal"><span>&times;</span></button>' +
                '<h4 class="modal-title">Suspended Sales (Offline Mode)</h4></div>' +
                '<div class="modal-body"><div class="row">' + cardsHtml + '</div></div>' +
                '<div class="modal-footer"><button type="button" class="btn btn-default no-print" data-dismiss="modal">Close</button></div>' +
                '</div></div>';

            $('.view_modal').html(modalHtml).modal('show');
        });
    }

    function loadOfflineKotIntoCart(uuid) {
        if (!window.OfflineDB) return;
        window.OfflineDB.getByKey('offline_kots', uuid).then(function (kot) {
            if (!kot || !kot.payload) return;
            if (typeof reset_pos_form === 'function') {
                reset_pos_form();
            }

            var p = kot.payload;
            $('#offline_kot_uuid').val(kot.offline_sale_uuid);
            if (p.res_table_id) $('select[name="res_table_id"]').val(p.res_table_id);
            if (p.res_waiter_id) $('select[name="res_waiter_id"]').val(p.res_waiter_id);
            if (p.additional_notes) $('textarea[name="additional_notes"]').val(p.additional_notes);

            if (p.contact_id && cache.customersById[String(p.contact_id)]) {
                var c = cache.customersById[String(p.contact_id)];
                if ($('#customer_id option[value="' + c.id + '"]').length === 0) {
                    $('#customer_id').append($('<option>', { value: c.id, text: c.name }));
                }
                $('#customer_id').val(c.id).trigger('change');
            }

            var prods = p.products || {};
            Object.keys(prods).forEach(function (k) {
                var item = prods[k];
                if (!item || !item.variation_id) return;
                var rowRes = buildProductRow(item.variation_id, kot.location_id, {
                    product_row: $('input#product_row_count').val(),
                    quantity: parseFormNumber(item.quantity) || 1,
                    purchase_line_id: item.lot_no_line_id || null
                });
                if (rowRes && rowRes.success) {
                    var rowCount = parseInt($('input#product_row_count').val(), 10) + 1;
                    $('table#pos_table tbody').append(rowRes.html_content);
                    $('input#product_row_count').val(rowCount);
                    var $row = $('table#pos_table tbody tr:last');
                    if (rowRes.html_modifier) {
                        var cleanMod = rowRes.html_modifier.replace(/<script[\s\S]*?<\/script>/gi, '');
                        $row.find('td:first').append(cleanMod);
                        if (item.modifier && item.modifier.length) {
                            var selModHtml = renderSelectedModifiersHtml(item.modifier, rowCount, parseFormNumber(item.quantity) || 1);
                            $row.find('td:first .selected_modifiers').html(selModHtml);
                        }
                    }
                    if (typeof pos_each_row === 'function') pos_each_row($row);
                }
            });

            if (typeof pos_total_row === 'function') pos_total_row();
            $('.view_modal').modal('hide');
            if (typeof toastr !== 'undefined') {
                toastr.info('Loaded offline suspended sale ' + kot.offline_invoice_no + ' into POS cart.');
            }
        });
    }

    function renderOfflineRecentTransactions(status, $el) {
        if (!window.OfflineDB || !$el || !$el.length) return;
        Promise.all([
            window.OfflineDB.getAll('offline_sales'),
            window.OfflineDB.getMeta('bootstrap')
        ]).then(function (res) {
            var localSales = (res[0] || []).filter(function (s) {
                if (status === 'quotation') return s.tx_status === 'quotation';
                if (status === 'draft') return s.tx_status === 'draft' && !s.is_suspend;
                return s.tx_status === 'final' && !s.is_suspend;
            }).sort(function (a, b) {
                return new Date(b.offline_created_at || 0) - new Date(a.offline_created_at || 0);
            });

            var rows = '';
            localSales.forEach(function (s, idx) {
                var badge = s.status === 'synced'
                    ? '<span class="label label-success">' + escapeHtml(s.server_invoice_no || 'Synced') + '</span>'
                    : '<span class="label label-warning">Offline</span>';
                rows += '<tr>' +
                    '<td>' + (idx + 1) + '.</td>' +
                    '<td>' + escapeHtml(s.offline_invoice_no) + ' (' + escapeHtml(s.customer_name || 'Walk-In') + ') ' + badge + '</td>' +
                    '<td>' + escapeHtml(formatCurrency(s.final_total)) + '</td>' +
                    '<td><a href="#" class="offline-reprint-btn" data-uuid="' + escapeHtml(s.offline_sale_uuid) + '" title="Print"><i class="fa fa-print text-muted"></i></a></td>' +
                    '</tr>';
            });

            var bootstrap = res[1] || cache.bootstrap || {};
            var serverRecs = (bootstrap.recent_transactions || []).filter(function (t) {
                if (status === 'quotation') return t.status === 'draft' && t.sub_status === 'quotation';
                if (status === 'draft') return t.status === 'draft' && !t.sub_status;
                return t.status === status && !t.is_suspend;
            });

            serverRecs.forEach(function (t, idx) {
                rows += '<tr>' +
                    '<td>' + (localSales.length + idx + 1) + '.</td>' +
                    '<td>' + escapeHtml(t.invoice_no) + ' (' + escapeHtml(t.customer_name || 'Walk-In') + ')</td>' +
                    '<td>' + escapeHtml(formatCurrency(t.final_total)) + '</td>' +
                    '<td><span class="text-muted"><i class="fa fa-cloud"></i></span></td>' +
                    '</tr>';
            });

            if (rows) {
                $el.html('<table class="table table-slim no-border">' + rows + '</table>');
            } else {
                $el.html('<p>No recent transactions.</p>');
            }
        });
    }

    function getTypesOfServiceDetails(tosId, locationId) {
        var tos = cache.typesOfServiceById[String(tosId)];
        if (!tos) return null;
        var pgId = (tos.location_price_group && tos.location_price_group[String(locationId)]) || '';
        var pgName = '';
        if (pgId && cache.bootstrap && cache.bootstrap.price_groups) {
            cache.bootstrap.price_groups.forEach(function (pg) {
                if (String(pg.id) === String(pgId)) pgName = pg.name;
            });
        }
        return {
            price_group_id: pgId,
            price_group_name: pgName,
            packing_charge: tos.packing_charge,
            packing_charge_type: tos.packing_charge_type,
            modal_html: tos.modal_html
        };
    }

    function ensureOfflineGridAndTables() {
        return whenReady().then(function () {
            if ($('#product_list_body').length && ($('#product_list_body').children().length === 0 || $('#product_list_body').find('#no_products_found').length > 0)) {
                $('input#suggestion_page').val(1);
                var html = renderProductSuggestions({
                    category_id: $('div#product_list_body').attr('data-category_id'),
                    brand_id: $('select#product_brand').val(),
                    location_id: $('input#location_id').val(),
                    page: 1,
                    is_enabled_stock: $('#is_enabled_stock').length ? $('#is_enabled_stock').val() : null
                });
                $('#product_list_body').html(html);
                $('#suggestion_page_loader').hide();
            }
            if ($('#restaurant_module_span').length && $('#restaurant_module_span').find('select').length === 0) {
                var tblHtml = renderLocationTablesAndStaff($('input#location_id').val());
                if (tblHtml) {
                    $('#restaurant_module_span').html(tblHtml);
                }
            }
        });
    }

    $(document).ready(function () {
        if (!$('#add_pos_sell_form').length) return;

        // Add hidden input for offline suspended/KOT tracking
        if (!$('#offline_kot_uuid').length) {
            $('#add_pos_sell_form').append('<input type="hidden" id="offline_kot_uuid" value="">');
        }

        whenReady().then(function () {
            if (window.OfflineSync && window.OfflineSync.isOffline()) {
                ensureOfflineGridAndTables();
            } else {
                refreshBootstrap(false);
            }
        });

        $(document).on('offline:connection-lost', function () {
            ensureOfflineGridAndTables();
        });

        $(document).on('offline:sync-completed', function () {
            refreshBootstrap(false);
        });

        // Intercept suspended sales modal click when offline
        $(document).on('click', '#view_suspended_sales', function (e) {
            if (window.OfflineSync && window.OfflineSync.isOffline()) {
                e.preventDefault();
                e.stopImmediatePropagation();
                openOfflineKotsModal();
                return false;
            }
        });

        $(document).on('click', '.offline-kot-load', function (e) {
            e.preventDefault();
            loadOfflineKotIntoCart($(this).data('uuid'));
        });

        $(document).on('click', '.offline-kot-print', function (e) {
            e.preventDefault();
            var uuid = $(this).data('uuid');
            window.OfflineDB.getByKey('offline_kots', uuid).then(function (kot) {
                if (kot && kot.receipt_snapshot) {
                    printOfflineReceipt(kot.receipt_snapshot);
                }
            });
        });

        $(document).on('click', '.offline-kot-delete', function (e) {
            e.preventDefault();
            var uuid = $(this).data('uuid');
            Promise.all([
                window.OfflineDB.deleteItem('offline_kots', uuid),
                window.OfflineDB.deleteItem('offline_sales', uuid)
            ]).then(function () {
                if (window.OfflineSync) window.OfflineSync.refreshCounts();
                openOfflineKotsModal();
            });
        });

        // Featured products button offline support
        $(document).on('click', '#show_featured_products', function () {
            if (window.OfflineSync && window.OfflineSync.isOffline()) {
                var loc = cache.locationsById[String($('#location_id').val())];
                var featIds = (loc && loc.featured_products) || [];
                var html = '';
                featIds.forEach(function (vid) {
                    var p = cache.productsByVariation[String(vid)];
                    if (!p) return;
                    html += '<div class="col-md-4 col-xs-4 product_list no-print">' +
                        '<div class="product_box" data-variation_id="' + p.variation_id + '" title="' + escapeHtml(p.name) + '">' +
                        '<div class="image-container" style="background-image: url(\'' + escapeHtml(p.image_url || '') + '\'); background-repeat: no-repeat; background-position: center; background-size: contain;"></div>' +
                        '<div class="text_div"><small class="text text-muted">' + escapeHtml(p.name) + '</small></div>' +
                        '</div></div>';
                });
                if (html) {
                    $('#featured_products_box').html(html).toggle();
                }
            }
        });
    });

    window.OfflinePOS = {
        cache: cache,
        whenReady: whenReady,
        refreshBootstrap: refreshBootstrap,
        searchProducts: searchProducts,
        renderProductSuggestions: renderProductSuggestions,
        buildProductRow: buildProductRow,
        renderSelectedModifiersHtml: renderSelectedModifiersHtml,
        renderLocationTablesAndStaff: renderLocationTablesAndStaff,
        searchCustomers: searchCustomers,
        saveOfflineCustomer: saveOfflineCustomer,
        buildPaymentRowHtml: buildPaymentRowHtml,
        saveOfflineSale: saveOfflineSale,
        printOfflineReceipt: printOfflineReceipt,
        renderOfflineRecentTransactions: renderOfflineRecentTransactions,
        getTypesOfServiceDetails: getTypesOfServiceDetails,
        openOfflineKotsModal: openOfflineKotsModal
    };
})(window, jQuery);
