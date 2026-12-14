<html>
<body>
    <table>
        <tr><td><strong>{{ gs('site_name') }}</strong></td></tr>
        <tr><td><strong>{{ $title }}</strong></td></tr>
        @if (isset($employee))
            <tr><td>{{ $employee->name }} ({{ $employee->emp_id }})</td></tr>
        @endif
        <tr><td>Period: {{ $from ?: 'Beginning' }} to {{ $to ?: date('Y-m-d') }}</td></tr>
    </table>

    @include($table)
</body>
</html>
