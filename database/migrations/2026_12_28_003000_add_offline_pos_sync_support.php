<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'offline_sale_uuid')) {
                $table->string('offline_sale_uuid', 64)->nullable()->unique()->after('invoice_token');
            }
            if (! Schema::hasColumn('transactions', 'offline_invoice_no')) {
                $table->string('offline_invoice_no', 64)->nullable()->index()->after('offline_sale_uuid');
            }
            if (! Schema::hasColumn('transactions', 'is_offline_synced')) {
                $table->boolean('is_offline_synced')->default(false)->after('offline_invoice_no');
            }
            if (! Schema::hasColumn('transactions', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('is_offline_synced');
            }
        });

        Schema::table('contacts', function (Blueprint $table) {
            if (! Schema::hasColumn('contacts', 'offline_contact_uuid')) {
                $table->string('offline_contact_uuid', 64)->nullable()->unique()->after('contact_id');
            }
        });

        if (! Schema::hasTable('offline_sync_logs')) {
            Schema::create('offline_sync_logs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->unsignedInteger('business_id')->index();
                $table->unsignedInteger('location_id')->nullable()->index();
                $table->unsignedInteger('user_id')->nullable()->index();
                $table->unsignedInteger('transaction_id')->nullable()->index();
                $table->string('offline_sale_uuid', 64)->index();
                $table->string('offline_invoice_no', 64)->nullable();
                $table->string('server_invoice_no', 64)->nullable();
                $table->string('device_id', 64)->nullable();
                $table->string('status', 32)->default('synced');
                $table->boolean('has_negative_stock')->default(false)->index();
                $table->longText('negative_stock_details')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamp('offline_created_at')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('offline_sync_logs')) {
            Schema::dropIfExists('offline_sync_logs');
        }

        Schema::table('contacts', function (Blueprint $table) {
            if (Schema::hasColumn('contacts', 'offline_contact_uuid')) {
                $table->dropUnique(['offline_contact_uuid']);
                $table->dropColumn('offline_contact_uuid');
            }
        });

        Schema::table('transactions', function (Blueprint $table) {
            if (Schema::hasColumn('transactions', 'offline_sale_uuid')) {
                $table->dropUnique(['offline_sale_uuid']);
                $table->dropColumn('offline_sale_uuid');
            }
            if (Schema::hasColumn('transactions', 'offline_invoice_no')) {
                $table->dropIndex(['offline_invoice_no']);
                $table->dropColumn('offline_invoice_no');
            }
            if (Schema::hasColumn('transactions', 'is_offline_synced')) {
                $table->dropColumn('is_offline_synced');
            }
            if (Schema::hasColumn('transactions', 'synced_at')) {
                $table->dropColumn('synced_at');
            }
        });
    }
};
