<?php

namespace App\Lib;

use App\Models\HR\Employee;
use App\Models\Product\Product;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * select2 sources for the document screens.
 *
 * Results are paged so no screen has to load every customer or product up front.
 * With `?page=` the response is {results, pagination}; without it, the bare
 * array other screens (damage, stock, support) already expect.
 */
class DocumentSearch
{
    private const PER_PAGE = 20;

    /** @param  bool  $withDue  add each customer's balance; admin screens only */
    public static function customers(Request $request, bool $withDue = false): JsonResponse
    {
        $query = User::query()
            ->whereIn('type', ['customer', 'buyer'])
            ->where('status', 1)
            ->orderByRaw("COALESCE(NULLIF(company_name, ''), name)")
            ->orderBy('id')
            ->select(['id', 'name', 'company_name', 'mobile', 'email', 'address']);

        self::match($query, $request, ['name', 'company_name', 'email', 'mobile', 'code']);

        // One batch of queries for the whole page, not eight per customer.
        $dues = [];
        $load = $withDue ? function ($rows) use (&$dues) {
            $dues = User::receivableMapFor($rows->pluck('id')->all())['receivable'];
        } : null;

        return self::respond($request, $query, function ($user) use (&$dues, $withDue) {
            return self::customer($user) + ($withDue ? ['due' => round((float) ($dues[$user->id] ?? 0), 2)] : []);
        }, $load);
    }

    public static function suppliers(Request $request): JsonResponse
    {
        $query = User::query()
            ->where('type', 'supplier')
            ->where('status', 1)
            ->orderByRaw("COALESCE(NULLIF(company_name, ''), name)")
            ->orderBy('id')
            ->select(['id', 'name', 'company_name', 'mobile', 'email', 'address']);

        self::match($query, $request, ['name', 'company_name', 'email', 'mobile']);

        return self::respond($request, $query, fn ($user) => self::customer($user));
    }

    /** A customer or supplier row for the picker. */
    public static function customer(User $user): array
    {
        return [
            'id'      => $user->id,
            'text'    => $user->company_name ?: $user->name ?: ('#' . $user->id),
            'contact' => $user->name,
            'mobile'  => $user->mobile,
            'email'   => $user->email,
            'address' => $user->address,
        ];
    }

    public static function products(Request $request): JsonResponse
    {
        $query = Product::query()
            ->where('status', 'Active')
            ->orderBy('name')
            ->orderBy('id')
            ->select(['id', 'name', 'code', 'purchase_price', 'sale_price']);

        self::match($query, $request, ['name', 'code']);

        return self::respond($request, $query, fn ($product) => [
            'id'             => $product->id,
            'text'           => $product->code ? "{$product->name} ({$product->code})" : $product->name,
            'name'           => $product->name,
            'code'           => $product->code,
            'sale_price'     => (float) $product->sale_price,
            'purchase_price' => (float) $product->purchase_price,
        ]);
    }

    public static function employees(Request $request): JsonResponse
    {
        $query = Employee::query()
            ->orderBy('name')
            ->orderBy('id')
            ->select(['id', 'name', 'emp_id', 'designation', 'mobile', 'email']);

        self::match($query, $request, ['name', 'email', 'mobile', 'emp_id']);

        return self::respond($request, $query, fn ($employee) => self::employee($employee));
    }

    public static function employee(Employee $employee): array
    {
        return [
            'id'      => $employee->id,
            'text'    => $employee->name,
            'contact' => $employee->designation,
            'mobile'  => $employee->mobile,
            'email'   => $employee->email,
            'address' => null,
        ];
    }

    private static function match($query, Request $request, array $columns): void
    {
        $term = $request->input('search');
        $term = is_string($term) ? trim($term) : '';

        if ($term === '') {
            return;
        }

        $like = '%' . addcslashes($term, '%_\\') . '%';

        $query->where(function ($inner) use ($columns, $like) {
            foreach ($columns as $column) {
                $inner->orWhere($column, 'like', $like);
            }
        });
    }

    private static function respond(Request $request, $query, callable $map, ?callable $load = null): JsonResponse
    {
        $page = max(1, (int) $request->input('page', 1));
        // One extra row answers "is there another page?" without a COUNT query.
        $rows    = $query->skip(($page - 1) * self::PER_PAGE)->take(self::PER_PAGE + 1)->get();
        $shown = $rows->take(self::PER_PAGE);

        if ($load) {
            $load($shown);
        }

        $results = $shown->map($map)->values();

        if (!$request->has('page')) {
            return response()->json($results);
        }

        return response()->json([
            'results'    => $results,
            'pagination' => ['more' => $rows->count() > self::PER_PAGE],
        ]);
    }
}
