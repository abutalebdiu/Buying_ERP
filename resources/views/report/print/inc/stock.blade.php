<tbody>
    @php
        $total_stock_value = 0;
        $total_purchase_value = 0;
        $total_purchase_item_value = 0;
    @endphp
    @foreach ($data['products'] as $item)
    <tr>
        <td>{{ $item->name }}</td>
        <td>{{ $item->category?->name ?? '-' }}</td>
        <td>{{ $item->brand?->name ?? '-' }}</td>
        <td>{{ $item->getstock($item->id) }}</td>
        <td>{{ number_format($item->purchase_price, 3) }}</td>
        <td>{{ number_format($item->purchase_price * $item->getstock($item->id), 3) }}</td>
    </tr>

    @php
        $total_stock_value += $item->getstock($item->id);
        $total_purchase_value += $item->purchase_price;
        $total_purchase_item_value += $item->purchase_price * $item->getstock($item->id);
    @endphp
    @endforeach

    <tr>
        <td colspan="3"></td>
        <td>{{ $total_stock_value }}</td>
        <td>{{ number_format($total_purchase_value, 3) }}</td>
        <td>{{ number_format($total_purchase_item_value, 3) }}</td>
    </tr>
</tbody>
