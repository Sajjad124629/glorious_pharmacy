<style>
    .offline-cloud-indicator {
        position: relative;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        cursor: pointer;
        transition: all 0.25s ease;
        text-decoration: none !important;
        background: transparent !important;
        border: none !important;
        padding: 0 !important;
    }

    .navbar-nav > li > a.offline-cloud-indicator {
        margin-top: 7px;
        margin-right: 4px;
        padding: 0 !important;
    }

    .pos-header .offline-cloud-indicator {
        width: 26px;
        height: 26px;
        margin: 3px 6px 3px 2px;
        float: right;
    }

    .pos-header .offline-cloud-indicator .cloud-status-icon {
        font-size: 14px;
    }

    .offline-cloud-indicator .cloud-status-icon {
        font-size: 19px;
        transition: color 0.25s ease, filter 0.25s ease;
    }

    .offline-cloud-indicator.is-online {
        background: rgba(16, 185, 129, 0.16) !important;
        box-shadow: 0 0 12px rgba(16, 185, 129, 0.55);
    }

    .offline-cloud-indicator.is-online .cloud-status-icon {
        color: #10b981;
        filter: drop-shadow(0 0 4px rgba(16, 185, 129, 0.65));
    }

    .offline-cloud-indicator.is-offline {
        background: rgba(156, 163, 175, 0.22) !important;
        box-shadow: none;
    }

    .offline-cloud-indicator.is-offline .cloud-status-icon {
        color: #6b7280;
    }

    .offline-cloud-indicator.is-syncing {
        background: rgba(59, 130, 246, 0.18) !important;
        box-shadow: 0 0 10px rgba(59, 130, 246, 0.45);
        animation: offlineCloudPulse 1.3s infinite ease-in-out;
    }

    .offline-cloud-indicator.is-syncing .cloud-status-icon {
        color: #2563eb;
    }

    .offline-cloud-indicator.is-warning {
        background: rgba(245, 158, 11, 0.2) !important;
    }

    .offline-cloud-indicator.is-warning .cloud-status-icon {
        color: #d97706;
    }

    .offline-cloud-indicator.is-error {
        background: rgba(239, 68, 68, 0.18) !important;
    }

    .offline-cloud-indicator.is-error .cloud-status-icon {
        color: #dc2626;
    }

    .offline-cloud-indicator .offline-pending-badge {
        position: absolute;
        top: -2px;
        right: -3px;
        background-color: #dc2626;
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        min-width: 16px;
        height: 16px;
        line-height: 16px;
        text-align: center;
        border-radius: 10px;
        padding: 0 4px;
    }

    @keyframes offlineCloudPulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.08); }
        100% { transform: scale(1); }
    }
</style>

<div class="modal fade no-print" id="offlineSyncModal" tabindex="-1" role="dialog" aria-labelledby="offlineSyncModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="offlineSyncModalLabel">
                    <i class="fas fa-cloud"></i> Offline POS &amp; Sync Status
                </h4>
            </div>
            <div class="modal-body">
                <div class="row" style="margin-bottom: 12px;">
                    <div class="col-sm-3">
                        <strong>Status:</strong> <span id="offline-modal-status-badge"></span>
                    </div>
                    <div class="col-sm-3">
                        <strong>Offline Shell:</strong> <span id="offline-modal-sw-status">-</span>
                    </div>
                    <div class="col-sm-3">
                        <strong>Last Cache:</strong> <span id="offline-modal-snapshot-time">-</span>
                    </div>
                    <div class="col-sm-3">
                        <strong>Offline Duration:</strong> <span id="offline-modal-days">0 day(s)</span>
                    </div>
                </div>

                <div id="offline-auth-alert" class="alert alert-warning hide">
                    <strong>Session Expired:</strong> Please sign in again so pending offline sales can sync safely (your offline data is preserved in this browser).
                    <a href="<?php echo e(route('login'), false); ?>" target="_blank" class="btn btn-xs btn-primary" style="margin-left: 8px;">Sign In (New Tab)</a>
                </div>

                <div style="margin-bottom: 12px;">
                    <button type="button" class="btn btn-success btn-sm" id="offline-sync-now-btn">
                        <i class="fas fa-sync-alt"></i> Sync Now
                    </button>
                    <button type="button" class="btn btn-info btn-sm" id="offline-refresh-cache-btn">
                        <i class="fas fa-download"></i> Refresh Offline Cache
                    </button>
                </div>

                <div class="nav-tabs-custom">
                    <ul class="nav nav-tabs">
                        <li class="active"><a href="#offline_tab_pending" data-toggle="tab">Pending Queue</a></li>
                        <li><a href="#offline_tab_synced" data-toggle="tab">Synced (This Device)</a></li>
                        <li><a href="#offline_tab_server_logs" data-toggle="tab">Server Sync &amp; Negative Stock Logs</a></li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane active" id="offline_tab_pending">
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed table-striped">
                                    <thead>
                                        <tr>
                                            <th>Offline Invoice</th>
                                            <th>Customer</th>
                                            <th>Total</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="offline-pending-tbody">
                                        <tr><td colspan="6" class="text-center text-muted">Loading...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane" id="offline_tab_synced">
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed table-striped">
                                    <thead>
                                        <tr>
                                            <th>Offline Invoice</th>
                                            <th>Server Invoice</th>
                                            <th>Customer</th>
                                            <th>Total</th>
                                            <th>Synced At</th>
                                        </tr>
                                    </thead>
                                    <tbody id="offline-synced-tbody">
                                        <tr><td colspan="5" class="text-center text-muted">Loading...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="tab-pane" id="offline_tab_server_logs">
                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed table-striped">
                                    <thead>
                                        <tr>
                                            <th>Offline Invoice</th>
                                            <th>Server Invoice</th>
                                            <th>Device</th>
                                            <th>Status</th>
                                            <th>Negative Stock Items</th>
                                            <th>Synced At</th>
                                        </tr>
                                    </thead>
                                    <tbody id="offline-server-logs-tbody">
                                        <tr><td colspan="6" class="text-center text-muted">Connect online to view server sync logs.</td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo app('translator')->get('messages.close'); ?></button>
            </div>
        </div>
    </div>
</div>
<?php /**PATH /mnt/codeMaterial/gloriousIt/project/pharmacy/resources/views/layouts/partials/offline_sync_modal.blade.php ENDPATH**/ ?>