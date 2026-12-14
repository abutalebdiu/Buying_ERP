<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// B1: foreign key columns stored as int become bigint unsigned (same type as every id),
// and quantity columns become decimal(18,3). Tables are empty on the fresh server.
return new class extends Migration
{
    // table => [column => [new definition, old definition]]
    private function map(): array
    {
        return [
            'orders' => ['customer_id' => ['ubig', 'int']],
            'quotations' => ['customer_id' => ['ubig', 'uint'], 'employee_id' => ['ubig', 'uint']],
            'purchses' => ['supplier_id' => ['ubig', 'int']],
            'products' => ['product_category_id' => ['ubig!', 'uint!'], 'country_id' => ['ubig', 'uint'], 'product_brand_id' => ['ubig', 'big'], 'qty' => ['qty!', 'int!']],
            'product_stocks' => ['product_id' => ['ubig!', 'uint!'], 'stock_id' => ['ubig', 'int'], 'qty' => ['qty', 'int']],
            'order_payments' => ['customer_id' => ['ubig!', 'uint!'], 'payment_method_id' => ['ubig', 'uint']],
            'order_supplier_payments' => ['supplier_id' => ['ubig!', 'uint!']],
            'expenses' => ['category_id' => ['ubig', 'int'], 'order_id' => ['ubig', 'int']],
            'customer_advances' => ['customer_id' => ['ubig!', 'uint!'], 'account_id' => ['ubig!', 'uint!']],
            'supplier_advances' => ['supplier_id' => ['ubig!', 'uint!'], 'account_id' => ['ubig!', 'uint!']],
            'service_invoices' => ['customer_id' => ['ubig!', 'uint!']],
            'accounts' => ['payment_method_id' => ['ubig', 'int']],
            'employees' => ['department_id' => ['ubig', 'big']],
            'requisitions' => ['employee_id' => ['ubig', 'uint']],
            'order_details' => ['qty' => ['qty', 'double'], 'delivery_qty' => ['qty', 'big'], 'pending_qty' => ['qty', 'big']],
            'quotation_details' => ['qty' => ['qty', 'str50']],
            'purchase_details' => ['qty' => ['qty', 'double']],
        ];
    }

    private function apply(Blueprint $t, string $col, string $def): void
    {
        $required = str_ends_with($def, '!');
        $def = rtrim($def, '!');
        $c = match ($def) {
            'ubig' => $t->unsignedBigInteger($col),
            'uint' => $t->unsignedInteger($col),
            'int' => $t->integer($col),
            'big' => $t->bigInteger($col),
            'qty' => $t->decimal($col, 18, 3),
            'double' => $t->double($col),
            'str50' => $t->string($col, 50),
        };
        if ($required) {
            if ($def === 'qty') {
                $c->default(0);
            }
        } else {
            $c->nullable();
        }
        if ($col === 'employee_id' && $t->getTable() === 'quotations') {
            $c->comment('submitting employee, null when an admin created it');
        }
        $c->change();
    }

    public function up(): void
    {
        foreach ($this->map() as $table => $cols) {
            Schema::table($table, function (Blueprint $t) use ($cols) {
                foreach ($cols as $col => [$new, $old]) {
                    $this->apply($t, $col, $new);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->map() as $table => $cols) {
            Schema::table($table, function (Blueprint $t) use ($cols) {
                foreach ($cols as $col => [$new, $old]) {
                    $this->apply($t, $col, $old);
                }
            });
        }
    }
};
