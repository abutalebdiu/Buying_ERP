<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// B0: remove migration records that no longer match a file.
// - 10 old records whose files were renamed or removed long ago.
// - 14 legacy buying-house tables that are not on the server; their files now live in
//   database/migrations/legacy and are replaced by new tables (Database Design v1.0, section 6).
return new class extends Migration
{
    private array $records = [
        '2019_12_14_000001_create_personal_access_tokens_table',
        '2024_03_03_035611_create_product_categories_table',
        '2024_03_03_035616_create_products_table',
        '2024_03_03_035625_create_product_images_table',
        '2024_03_03_035952_create_product_sizes_table',
        '2024_03_03_040005_create_order_product_sizes_table',
        '2024_03_04_115312_create_product_labels_table',
        '2024_03_04_115354_create_product_colors_table',
        '2024_03_26_151556_create_order_attributes_table',
        '2024_04_04_124954_create_quotation_attributes_table',
        '2024_03_30_144233_create_buyer_accounts_table',
        '2024_05_16_231331_create_buyer_account_transfers_table',
        '2024_03_27_042150_create_buyer_expense_categories_table',
        '2024_03_27_043118_create_buyer_expense_transactions_table',
        '2024_03_03_032155_create_buyer_hotels_table',
        '2024_04_03_142943_create_buyer_invitations_table',
        '2024_03_03_031544_create_hotels_table',
        '2024_03_03_032622_create_hotel_payment_histories_table',
        '2024_03_03_040020_create_order_checking_types_table',
        '2024_03_03_040032_create_order_checking_reports_table',
        '2024_03_03_035739_create_transports_table',
        '2024_03_03_035749_create_transport_payment_histories_table',
        '2024_03_03_040103_create_warehouse_orders_table',
        '2024_03_03_040148_create_warehouse_order_packagings_table',
    ];

    public function up(): void
    {
        DB::table('migrations')->whereIn('migration', $this->records)->delete();
    }

    public function down(): void
    {
        // Records only; nothing to restore.
    }
};
