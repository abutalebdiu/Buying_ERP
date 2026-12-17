<?php

namespace App\Console\Commands;

use Ibex\CrudGenerator\Commands\GeneratorCommand;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Generates an admin CRUD screen set for one table, in this project's style.
 *
 * Built on ibex/crud-generator (table reading, stub loading, file writing), with
 * its own stubs in resources/stubs/crud so the result matches the existing admin
 * screens: admin layout, x-form-card / x-form-field forms, the ajax table with
 * PDF and Excel export, entry/edit/deleted ids and soft delete.
 *
 * For each table it writes:
 *   app/Http/Controllers/Admin/{Module}/{Model}Controller.php
 *   app/Http/Requests/Admin/{Module}/{Model}Request.php
 *   app/Models/{Module}/{Model}.php
 *   resources/views/admin/{module}/{models}/view|create|edit|show + inc/table|form
 *   one line in routes/admin_crud.php and one menu item in resources/menus/erp_crud_menu.php
 *
 *   php artisan erp:make-crud currencies --module=Setting
 *   php artisan permission:sync      (then give the new pages to roles)
 */
class ErpMakeCrud extends GeneratorCommand
{
    protected $signature = 'erp:make-crud
        {name : Table name, e.g. currencies}
        {--module=Setting : Module folder, e.g. Setting, Commercial, Lc}
        {--route= : Route name without the admin. prefix (default: model name in lower case)}
        {--label= : Sidebar label (default: plural title of the table)}
        {--no-menu : Do not add a sidebar item}
        {--force : Overwrite files that already exist}';

    protected $description = 'Generate admin CRUD (controller, request, model, views, route, menu) for one table in the project style';

    /** Columns tried, in order, to label a row of a related table in a dropdown. */
    protected const LABEL_COLUMNS = ['code', 'name', 'title', 'company_name', 'emp_id'];

    /** Number columns whose name says they can go below zero; every other number gets min:0. */
    protected const SIGNED_HINTS = ['balance', 'diff', 'variance', 'adjust', 'gain', 'loss', 'offset'];

    protected string $module;

    protected array $meta = [];

    protected array $foreignKeys = [];

    protected array $uniqueIndexes = [];

    protected ?array $modelMap = null;

    protected array $columnCache = [];

    public function handle()
    {
        $this->table = $this->getNameInput();

        if (! $this->tableExists()) {
            $this->error("`{$this->table}` table does not exist. Run the migrations first.");

            return self::FAILURE;
        }

        $this->name = Str::studly(Str::singular($this->table));
        $this->module = Str::studly($this->option('module')) === 'Hr' ? 'HR' : ucfirst($this->option('module'));
        $this->options = [
            'stack' => 'bootstrap',
            'route' => $this->option('route') ?: Str::lower($this->name),
        ];

        $this->modelNamespace = 'App\\Models\\' . $this->module;
        $this->controllerNamespace = 'App\\Http\\Controllers\\Admin\\' . $this->module;
        $this->requestNamespace = 'App\\Http\\Requests\\Admin\\' . $this->module;

        $this->readTable();

        $this->info("Generating CRUD for `{$this->table}` ({$this->module}\\{$this->name}) ...");

        $this->buildController()->buildModel()->buildViews();
        $this->writeRouteLine();

        if (! $this->option('no-menu')) {
            $this->writeMenuItem();
        }

        $this->info('Done. Next: php artisan permission:sync, then give the new pages to roles.');

        return self::SUCCESS;
    }

    /* ------------------------------------------------------------------ */
    /*  Reading the table                                                   */
    /* ------------------------------------------------------------------ */

    protected function readTable(): void
    {
        foreach (Schema::getForeignKeys($this->table) as $fk) {
            if (count($fk['columns']) === 1) {
                $foreignTable = Str::afterLast($fk['foreign_table'], '.');
                $this->foreignKeys[$fk['columns'][0]] = $foreignTable;
            }
        }

        // A polymorphic id that, for now, only ever points at one table (certificates.holder_id -> users).
        foreach (config("crud.fk_overrides.{$this->table}", []) as $column => $foreignTable) {
            $this->foreignKeys[$column] = $foreignTable;
        }

        foreach (Schema::getIndexes($this->table) as $index) {
            if ($index['unique'] && ! $index['primary']) {
                // A table whose model clears a deleted duplicate before saving (crud.unique_clears_deleted) lets a
                // deleted row be made again, so its index is checked against live rows only.
                $this->uniqueIndexes[] = in_array($this->table, config('crud.unique_clears_deleted', []), true)
                    ? $index['columns'] + ['soft' => true] : $index['columns'];
            }
        }
        // Keys the table has no index for but the business still treats as one (BOM version within a style).
        foreach (config("crud.unique_rules.{$this->table}", []) as $columns) {
            // No index stands behind it, so a deleted row must not block a new one.
            $this->uniqueIndexes[] = $columns + ['soft' => true];
        }

        foreach ($this->getColumns() as $column) {
            $this->meta[$column['name'] ?? ''] = $this->describeColumn($column);
        }

        // Business rules kept in config/crud.php, on top of what the table itself says.
        foreach ($this->meta as $name => &$m) {
            $required = config('crud.required_columns', []);
            if (in_array($name, $required) || in_array("{$this->table}.{$name}", $required)) {
                $m['nullable'] = false;
            }
            // Not null in the table but filled by the model when the form leaves it blank (a cost taken from the purchase).
            if (in_array("{$this->table}.{$name}", config('crud.optional_columns', []))) {
                $m['nullable'] = true;
            }
            if (in_array("{$this->table}.{$name}", config('crud.form_exclude', []))) {
                $m['hidden'] = true;
            }
            if ($computed = config("crud.computed.{$this->table}.{$name}")) {
                $m['hidden'] = true;
                $m['computed'] = $computed;
            }
            if ($folder = config("crud.images.{$this->table}.{$name}")) {
                $m['kind'] = 'image';
                $m['folder'] = $folder;
                $m['max'] = null;
            }
            if ($options = config("crud.column_options.{$this->table}.{$name}")) {
                $m['kind'] = 'enum';
                $m['options'] = $options;
                $m['max'] = null;
            }
        }
        unset($m);
    }

    /** The column that a date column must not be before, if it ends a range (ends_on after starts_on). */
    protected function rangeStart(string $column): ?string
    {
        foreach (config('crud.date_ranges', []) as [$start, $end]) {
            if ($end === $column && $this->hasColumn($start)) {
                return $start;
            }
        }

        return null;
    }

    /** Which rows of the related table a column may point at (buyer_id -> users of type buyer). */
    protected function fkFilters(string $column): array
    {
        return config("crud.fk_filters.{$this->table}.{$column}") ?? config("crud.fk_filters.any.{$column}") ?? [];
    }

    protected function exportList(array $values): string
    {
        return '[' . implode(', ', array_map(fn ($v) => var_export($v, true), $values)) . ']';
    }

    /** Read another table the same way (used for the related lists on a show page). */
    /** Columns of the table being read now; the parent class caches only the first table it saw. */
    protected function getColumns(): ?array
    {
        return $this->columnCache[$this->table] ??= Schema::getColumns($this->table);
    }

    protected function metaFor(string $table): array
    {
        $saved = [$this->table, $this->meta, $this->foreignKeys, $this->uniqueIndexes];
        $this->table = $table;
        $this->meta = $this->foreignKeys = $this->uniqueIndexes = [];
        $this->readTable();
        $columns = $this->formColumns();
        $hasStatus = $this->hasColumn('status');
        [$this->table, $this->meta, $this->foreignKeys, $this->uniqueIndexes] = $saved;

        return [$columns, $hasStatus];
    }

    protected function exportOptions(array $options): string
    {
        return '[' . implode(', ', array_map(fn ($k, $v) => var_export((string) $k, true) . ' => ' . var_export((string) $v, true), array_keys($options), $options)) . ']';
    }

    protected function describeColumn(array $column): array
    {
        $name = $column['name'];
        $typeName = strtolower($column['type_name']);
        $type = strtolower($column['type']);
        $default = $column['default'];
        if (is_string($default)) {
            $default = trim($default, "'");
            if (strtoupper($default) === 'NULL') {
                $default = null;
            }
        }

        $meta = [
            'name' => $name,
            // config crud.titles names a column that reads badly from its name (scope_id: "Applies To").
            'title' => config("crud.titles.{$this->table}.{$name}")
                ?? $this->nice(Str::title(str_replace('_', ' ', Str::endsWith($name, '_id') ? Str::beforeLast($name, '_id') : $name))),
            'nullable' => (bool) $column['nullable'],
            'default' => $default,
            'kind' => 'text',
            'max' => null,
            'step' => null,
            'unsigned' => str_contains($type, 'unsigned') || ! Str::contains($name, self::SIGNED_HINTS),
            'fixed' => $typeName === 'char',
            'options' => [],
        ];

        if (isset($this->foreignKeys[$name])) {
            $meta['kind'] = 'fk';
            $meta['foreign_table'] = $this->foreignKeys[$name];
            $meta['relation'] = Str::camel(Str::beforeLast($name, '_id'));
            $meta['label_columns'] = $this->labelColumns($meta['foreign_table']);

            return $meta;
        }

        if ($typeName === 'enum' && preg_match_all("/'([^']*)'/", $column['type'], $m)) {
            $meta['kind'] = 'enum';
            $meta['options'] = collect($m[1])->mapWithKeys(fn ($v) => [$v => Str::headline($v)])->all();
        } elseif ($typeName === 'bool' || $type === 'tinyint(1)' || str_starts_with($name, 'is_') || str_starts_with($name, 'has_')) {
            $meta['kind'] = 'bool';
        } elseif (in_array($typeName, ['tinyint', 'smallint', 'mediumint', 'int', 'integer', 'bigint'])) {
            $meta['kind'] = 'integer';
        } elseif (in_array($typeName, ['decimal', 'double', 'float', 'numeric', 'real'])) {
            $meta['kind'] = 'decimal';
            $scale = preg_match('/\(\d+,\s*(\d+)\)/', $type, $m) ? (int) $m[1] : 2;
            $meta['step'] = $scale > 0 ? '0.' . str_repeat('0', $scale - 1) . '1' : '1';
            $meta['scale'] = $scale;
        } elseif ($typeName === 'date') {
            $meta['kind'] = 'date';
        } elseif (in_array($typeName, ['datetime', 'timestamp'])) {
            $meta['kind'] = 'datetime';
        } elseif (in_array($typeName, ['text', 'mediumtext', 'longtext', 'tinytext', 'json'])) {
            $meta['kind'] = 'textarea';
        } else {
            $meta['kind'] = str_contains($name, 'email') ? 'email' : 'text';
            $meta['max'] = preg_match('/\((\d+)\)/', $type, $m) ? (int) $m[1] : null;
        }

        return $meta;
    }

    protected function labelColumns(string $table): array
    {
        if ($own = config("crud.label_columns.{$table}")) {
            return $own;
        }

        $columns = Schema::getColumnListing($table);
        $found = array_values(array_intersect(self::LABEL_COLUMNS, $columns));

        // A code and a name read best together ("USD - US Dollar"); otherwise the first one found.
        if (in_array('code', $found) && in_array('name', $found)) {
            return ['code', 'name'];
        }

        return $found ? [$found[0]] : ['id'];
    }

    /** Columns that appear on the form. */
    protected function formColumns(): array
    {
        return array_values(array_filter($this->meta, fn ($m) => ! in_array($m['name'], $this->unwantedColumns) && empty($m['hidden'])));
    }

    protected function hasColumn(string $column): bool
    {
        return isset($this->meta[$column]);
    }

    /** table => model class, for every Eloquent model under app/Models. */
    protected function modelForTable(string $table): ?string
    {
        if ($this->modelMap === null) {
            $this->modelMap = [];
            foreach (File::allFiles(app_path('Models')) as $file) {
                $class = 'App\\Models\\' . str_replace(['/', '.php'], ['\\', ''], $file->getRelativePathname());
                try {
                    if (class_exists($class) && is_subclass_of($class, Model::class) && ! (new \ReflectionClass($class))->isAbstract()) {
                        $this->modelMap[(new $class)->getTable()] ??= $class;
                    }
                } catch (\Throwable) {
                    // A model that cannot be loaded on its own is simply not offered.
                }
            }
        }

        if ($table === $this->table) {
            return $this->modelNamespace . '\\' . $this->name;
        }

        return $this->modelMap[$table] ?? null;
    }

    /* ------------------------------------------------------------------ */
    /*  Replacements                                                        */
    /* ------------------------------------------------------------------ */

    protected function replacements(): array
    {
        $plural = Str::plural($this->name);

        return array_merge($this->buildReplacements(), [
            '{{module}}' => $this->module,
            '{{table}}' => $this->table,
            '{{route}}' => $this->options['route'],
            '{{routeParam}}' => $this->options['route'],
            '{{viewPath}}' => 'admin.' . Str::lower($this->module) . '.' . Str::lower($plural),
            '{{varPlural}}' => Str::lower($plural),
            '{{varSingular}}' => Str::lower($this->name),
            '{{modelTitle}}' => $this->nice(Str::headline($this->name)),
            '{{modelTitlePlural}}' => $this->nice(Str::headline($plural)),
        ]);
    }

    /** Short words written the way people read them (Uom -> UOM, Name Bn -> Name (Bangla)). */
    protected function nice(string $text): string
    {
        foreach (config('crud.words', []) as $word => $nice) {
            $text = preg_replace('/\\b' . preg_quote($word, '/') . '\\b/', $nice, $text);
        }

        return $text;
    }

    protected function fill(string $stub, array $extra = []): string
    {
        $replace = array_merge($this->replacements(), $extra);

        return str_replace(array_keys($replace), array_values($replace), $this->getStub($stub));
    }

    protected function put(string $path, string $content): void
    {
        if ($this->files->exists($path) && ! $this->option('force')) {
            $this->warn('  skipped (exists, use --force): ' . Str::after($path, base_path() . '/'));

            return;
        }

        $this->write($path, $content);
        $this->line('  wrote ' . Str::after($path, base_path() . '/'));
    }

    /* ------------------------------------------------------------------ */
    /*  Controller and request                                              */
    /* ------------------------------------------------------------------ */

    protected function buildController(): static
    {
        $with = ['entryuser:id,name'];
        $lookups = [];
        $search = [];
        $export = ["            'SL' => null,"];

        foreach ($this->formColumns() as $m) {
            if ($m['kind'] === 'fk') {
                if ($this->modelForTable($m['foreign_table'])) {
                    $with[] = $m['relation'];
                    $export[] = "            '{$m['title']}' => '{$m['relation']}.{$m['label_columns'][0]}',";
                } else {
                    $export[] = "            '{$m['title']}' => '{$m['name']}',";
                }
                $lookups[] = $this->lookupCode($m);
                continue;
            }
            if (in_array($m['kind'], ['text', 'email'])) {
                $search[] = "'{$m['name']}'";
            }
            if ($m['kind'] === 'image') {
                continue;
            }
            $export[] = "            '{$m['title']}' => '{$m['name']}',";
        }

        if (! $this->hasColumn('entry_id')) {
            $with = array_values(array_diff($with, ['entryuser:id,name']));
        } else {
            $export[] = "            'Entry User' => 'entryuser.name',";
        }
        if ($this->hasColumn('status')) {
            $export[] = "            'Status' => 'status',";
        }

        $order = $this->hasColumn('created_at') ? '->latest()' : "->orderByDesc('id')";

        $content = $this->fill('controller', [
            '{{with}}' => $with ? "->with(['" . implode("', '", $with) . "'])\n            " : '',
            '{{order}}' => $order,
            '{{searchColumns}}' => implode(', ', $search),
            '{{exportColumns}}' => implode("\n", $export),
            '{{lookups}}' => $lookups ? implode("\n", $lookups) : '',
            '{{storeExtra}}' => $this->withComputed($this->auditArray(['entry_id' => "auth('admin')->id()", 'status' => "'Active'"])),
            '{{updateExtra}}' => $this->withComputed($this->auditArray(['edit_id' => "auth('admin')->id()"])),
            '{{showRelated}}' => $this->relatedCode(),
            '{{imageProps}}' => ($images = $this->imageColumns())
                ? "\n    use \\App\\Traits\\ErpImages;\n\n    /** Picture columns and their folders under public/. */\n    protected array \$imageColumns = " . $this->exportOptions($images) . ";\n"
                : '',
            '{{storeData}}' => $this->imageColumns() ? '$this->withImages($request, $request->validated())' : '$request->validated()',
            '{{updateData}}' => $this->imageColumns() ? '$this->withImages($request, $request->validated(), $' . Str::lower($this->name) . ')' : '$request->validated()',
            '{{deleteAudit}}' => $this->hasColumn('deleted_id')
                ? "\$" . Str::lower($this->name) . "->update(['deleted_id' => auth('admin')->id()]);\n            "
                : '',
        ]);
        $this->put($this->_getControllerPath($this->name), $content);

        $rules = [];
        foreach ($this->formColumns() as $m) {
            $rules[] = "            '{$m['name']}' => [" . implode(', ', $this->rulesFor($m)) . '],';
        }
        if ($this->hasColumn('status')) {
            $rules[] = "            'status' => ['sometimes', 'required', Rule::in(['Active', 'Inactive'])],";
        }

        $this->put($this->_getRequestPath($this->name), $this->fill('request', [
            '{{rules}}' => implode("\n", $rules),
            '{{attributes}}' => collect($this->formColumns())->map(fn ($m) => '            ' . var_export($m['name'], true) . ' => ' . var_export($m['title'], true) . ',')->implode("\n"),
        ]));

        return $this;
    }

    /** column => folder for picture columns. */
    protected function imageColumns(): array
    {
        return collect($this->formColumns())->where('kind', 'image')->mapWithKeys(fn ($m) => [$m['name'] => $m['folder']])->all();
    }

    /** Values worked out on save, never typed (base_amount = amount x exchange_rate). */
    protected function withComputed(string $array): string
    {
        $parts = [];
        foreach ($this->meta as $m) {
            if (! empty($m['computed'])) {
                // Product of the listed fields (amount = consumption x unit price; BDT = price x qty x rate).
                $factors = collect($m['computed'])->map(fn ($f, $i) => "(float) \$request->input('{$f}', " . ($i === 0 ? 0 : 1) . ')')->implode(' * ');
                $parts[] = "'{$m['name']}' => round({$factors}, " . ($m['scale'] ?? 2) . ')';
            }
        }
        if (! $parts) {
            return $array;
        }

        return rtrim($array, ']') . ($array === '[]' ? '' : ', ') . implode(', ', $parts) . ']';
    }

    /** Rows of the child tables named in config crud.children, for the show page. */
    protected function relatedCode(): string
    {
        $lines = [];
        foreach (config("crud.children.{$this->table}", []) as $child => $fk) {
            $class = $this->modelForTable($child);
            if (! $class) {
                $this->warn("  child table {$child} has no model yet; generate it first.");
                continue;
            }
            $lines[] = "            '{$child}' => \\{$class}::query()->where('{$fk}', \${$this->varSingularName()}->id)->latest('id')->get(),";
        }

        return $lines ? "\n        \$related = [\n" . implode("\n", $lines) . "\n        ];\n" : "\n        \$related = [];\n";
    }

    /** One list per child table under the show card, each with its own Add button. */
    protected function relatedSections(): string
    {
        $var = '$' . $this->varSingularName();
        $out = [];
        foreach (config("crud.children.{$this->table}", []) as $child => $fk) {
            [$columns, $hasStatus] = $this->metaFor($child);
            $route = Str::lower(Str::studly(Str::singular($child)));
            $cols = [];
            foreach ($this->listColumns($child, $columns) as $c) {
                if ($c['name'] === $fk || $c['kind'] === 'image') {
                    continue;
                }
                [$own, $this->table] = [$this->table, $child];
                $expr = trim(Str::between($this->displayExpr($c, '$r'), '{{', '}}'));
                $this->table = $own;
                $cols[] = "                '{$c['title']}' => fn (\$r) => {$expr},";
            }
            if ($hasStatus) {
                $cols[] = "                'Status' => fn (\$r) => \$r->status,";
            }
            $title = $this->nice(Str::headline(Str::plural(Str::studly(Str::singular($child)))));
            $out[] = "        @include('admin.partials.erp-related', [\n"
                . "            'title' => '{$title}',\n"
                . "            'route' => '{$route}',\n"
                . "            'rows' => \$related['{$child}'] ?? collect(),\n"
                . "            'addQuery' => ['{$fk}' => {$var}->id],\n"
                // A parent may lock each child list on its own (childLocked), or all of them (children_locked).
                . "            'locked' => (bool) (method_exists({$var}, 'childLocked') ? {$var}->childLocked('{$child}') : {$var}->children_locked),\n"
                // A parent may also stop new rows in one list while keeping the saved ones editable (childAddable).
                . "            'addable' => ! method_exists({$var}, 'childAddable') || {$var}->childAddable('{$child}'),\n"
                . "            'columns' => [\n" . implode("\n", $cols) . "\n            ],\n"
                . '        ])';
        }

        return $out ? "\n" . implode("\n", $out) : '';
    }

    /**
     * The columns a list shows. A wide table (a style has fourteen) names its few in
     * config/crud.php list_columns, in the order wanted; the rest stay on the show page.
     */
    protected function listColumns(string $table, array $columns): array
    {
        $wanted = config("crud.list_columns.{$table}");
        if (! $wanted) {
            return $columns;
        }
        $byName = collect($columns)->keyBy('name');
        // A column the system fills (a PO's step, its total) is off the form but may still be
        // worth a list column, when list_columns names it.
        $all = $table === $this->table ? $this->meta : $this->allMetaFor($table);

        return collect($wanted)
            ->map(fn ($c) => $byName[$c] ?? (isset($all[$c]) && ! in_array($c, $this->unwantedColumns) ? $all[$c] : null))
            ->filter()->values()->all();
    }

    /** Every column of a table, form or not, described as for the current table. */
    protected function allMetaFor(string $table): array
    {
        $saved = [$this->table, $this->meta, $this->foreignKeys, $this->uniqueIndexes];
        $this->table = $table;
        $this->meta = $this->foreignKeys = $this->uniqueIndexes = [];
        $this->readTable();
        $meta = $this->meta;
        [$this->table, $this->meta, $this->foreignKeys, $this->uniqueIndexes] = $saved;

        return $meta;
    }

    protected function varSingularName(): string
    {
        return Str::lower($this->name);
    }

    protected function auditArray(array $pairs): string
    {
        $parts = [];
        foreach ($pairs as $column => $value) {
            if ($this->hasColumn($column)) {
                $parts[] = "'$column' => $value";
            }
        }

        return '[' . implode(', ', $parts) . ']';
    }

    protected function lookupCode(array $m): string
    {
        $t = $m['foreign_table'];
        $cols = $m['label_columns'];
        $foreign = Schema::getColumnListing($t);
        $select = "['id', '" . implode("', '", $cols) . "']";
        $label = count($cols) > 1
            ? "collect([\$r->" . implode(", \$r->", $cols) . "])->filter()->implode(' - ')"
            : "\$r->{$cols[0]}";

        $code = "            '{$m['relation']}Options' => DB::table('{$t}')";
        if (in_array('deleted_at', $foreign)) {
            $code .= "\n                ->whereNull('deleted_at')";
        }
        foreach ($this->fkFilters($m['name']) as $column => $values) {
            $code .= "\n                ->whereIn('{$column}', " . $this->exportList($values) . ')';
        }
        if (in_array('status', $foreign)) {
            // Active rows, plus the one already saved so an edit never loses its value.
            $active = var_export(config("crud.active_values.{$t}", 'Active'), true);
            $code .= "\n                ->where(fn (\$q) => \$q->where('status', {$active})->orWhere('id', \$item?->{$m['name']}))";
        }
        if ($sql = config("crud.label_sql.{$t}")) {
            // A label built from another table (a BOM reads as "ST-1001 - H&M - v2").
            $code .= "\n                ->orderBy('id')->get(['id', DB::raw(" . var_export("({$sql}) as label", true) . ')])'
                . "\n                ->mapWithKeys(fn (\$r) => [\$r->id => \$r->label]),";

            return $code;
        }
        $code .= "\n                ->orderBy('{$cols[0]}')->get({$select})"
            . "\n                ->mapWithKeys(fn (\$r) => [\$r->id => {$label}]),";

        return $code;
    }

    protected function rulesFor(array $m): array
    {
        $rules = [];
        $rules[] = ($m['nullable'] && $m['kind'] !== 'bool') ? "'nullable'" : "'required'";

        if ($m['kind'] === 'image') {
            // The pixel limit stops a small file that unpacks into a huge picture.
            return ["'nullable'", "'image'", "'mimes:jpg,jpeg,png,webp'", "'max:4096'", "'dimensions:max_width=6000,max_height=6000'"];
        }

        switch ($m['kind']) {
            case 'fk':
                $rules[] = "'integer'";
                $filters = $this->fkFilters($m['name']);
                // The chosen row must belong to what else is on the form (a brand of the chosen buyer).
                $match = config("crud.fk_match.{$this->table}.{$m['name']}", []);
                $rules[] = ($filters || $match)
                    ? "Rule::exists('{$m['foreign_table']}', 'id')"
                        . collect($filters)->map(fn ($v, $c) => "->whereIn('{$c}', " . $this->exportList($v) . ')')->implode('')
                        . collect($match)->map(fn ($field, $c) => "->where('{$c}', \$this->input('{$field}'))")->implode('')
                    : "'exists:{$m['foreign_table']},id'";
                if ($m['foreign_table'] === $this->table) {
                    // A row cannot be its own parent.
                    $rules[] = 'Rule::notIn(array_filter([$id]))';
                }
                break;
            case 'bool':
                $rules[] = "'boolean'";
                break;
            case 'integer':
            case 'decimal':
                $rules[] = $m['kind'] === 'integer' ? "'integer'" : "'numeric'";
                // Limits from config/crud.php first (a version starts at 1, a wastage % is at most 100).
                $min = config("crud.min_values.{$this->table}.{$m['name']}") ?? ($m['unsigned'] ? 0 : null);
                if ($min !== null) {
                    $rules[] = "'min:{$min}'";
                }
                if (($max = config("crud.max_values.{$this->table}.{$m['name']}")) !== null) {
                    $rules[] = "'max:{$max}'";
                }
                break;
            case 'date':
            case 'datetime':
                $rules[] = "'date'";
                if ($start = $this->rangeStart($m['name'])) {
                    $rules[] = "...(\$this->filled('{$start}') ? ['after_or_equal:{$start}'] : [])";
                }
                break;
            case 'enum':
                $rules[] = 'Rule::in(array_keys(' . $this->exportOptions($m['options']) . '))';
                break;
            case 'email':
                $rules[] = "'email'";
                // no break
            case 'text':
            case 'textarea':
                $rules[] = "'string'";
                if ($m['max']) {
                    $rules[] = ($m['fixed'] ?? false) ? "'size:{$m['max']}'" : "'max:{$m['max']}'";
                }
                break;
        }

        if ($pattern = config("crud.patterns.{$this->table}.{$m['name']}")) {
            $rules[] = var_export('regex:' . $pattern, true);
        }

        foreach ($this->uniqueIndexes as $columns) {
            // On a two-column key the message belongs on the column the user types last
            // (style_no within a buyer, color within a style), so the rule goes there.
            $soft = ! empty($columns['soft']) && isset($this->meta['deleted_at']);
            $columns = array_values(array_filter($columns, 'is_int', ARRAY_FILTER_USE_KEY));
            if (end($columns) !== $m['name']) {
                continue;
            }
            $rule = "Rule::unique('{$this->table}', '{$m['name']}')";
            foreach (array_slice($columns, 0, -1) as $other) {
                $rule .= "->where('{$other}', \$this->input('{$other}'))";
            }
            if ($soft) {
                $rule .= "->whereNull('deleted_at')";
            }
            $rules[] = $rule . '->ignore($id)';
        }

        // Rules a column type cannot say: config crud.extra_rules, table.column => [rule ...].
        // A rule starting "php:" is written as code (a rule that reads another field).
        foreach (config("crud.extra_rules.{$this->table}.{$m['name']}", []) as $extra) {
            $rules[] = str_starts_with($extra, 'php:') ? trim(substr($extra, 4)) : var_export($extra, true);
        }

        return $rules;
    }

    /* ------------------------------------------------------------------ */
    /*  Model                                                               */
    /* ------------------------------------------------------------------ */

    protected function buildModel(): static
    {
        $relations = '';
        $casts = [];

        foreach ($this->meta as $m) {
            if ($m['kind'] === 'fk' && ($class = $this->modelForTable($m['foreign_table']))) {
                $relations .= "\n    public function {$m['relation']}()\n    {\n        return \$this->belongsTo(\\{$class}::class, '{$m['name']}');\n    }\n";
            }
            $cast = match ($m['kind']) {
                'bool' => 'boolean',
                'date' => 'date',
                'datetime' => in_array($m['name'], ['created_at', 'updated_at', 'deleted_at']) ? null : 'datetime',
                'decimal' => 'decimal:' . ($m['scale'] ?? 2),
                default => null,
            };
            if ($cast) {
                $casts[] = "        '{$m['name']}' => '{$cast}',";
            }
        }

        foreach (['entry_id' => 'entryuser', 'edit_id' => 'edituser', 'deleted_id' => 'deleteuser'] as $column => $relation) {
            if ($this->hasColumn($column)) {
                $relations .= "\n    public function {$relation}()\n    {\n        return \$this->belongsTo(\\App\\Models\\Admin::class, '{$column}');\n    }\n";
            }
        }

        $soft = $this->hasColumn('deleted_at');

        $this->put($this->_getModelPath($this->name), $this->fill('model', [
            '{{softDeletesNamespace}}' => $soft ? "use Illuminate\\Database\\Eloquent\\SoftDeletes;\n" : '',
            '{{softDeletes}}' => ($soft ? ', SoftDeletes' : '') . collect(config("crud.model_traits.{$this->table}", []))->map(fn ($t) => ', \\' . ltrim($t, '\\'))->implode(''),
            '{{casts}}' => $casts ? "\n    protected \$casts = [\n" . implode("\n", $casts) . "\n    ];\n" : '',
            '{{scopeActive}}' => $this->hasColumn('status')
                ? "\n    public function scopeActive(\$query)\n    {\n        return \$query->where('status', 'Active');\n    }\n"
                : '',
            '{{relations}}' => $relations,
        ]));

        return $this;
    }

    /* ------------------------------------------------------------------ */
    /*  Views                                                               */
    /* ------------------------------------------------------------------ */

    protected function buildViews(): static
    {
        $var = '$item';
        $head = $body = $show = $form = [];

        foreach ($this->listColumns($this->table, $this->formColumns()) as $m) {
            $num = in_array($m['kind'], ['integer', 'decimal']) && ! config("crud.display.{$this->table}.{$m['name']}") ? ' class="text-end"' : '';
            $head[] = "            <th{$num}>@lang('{$m['title']}')</th>";
            $body[] = "                <td{$num}>{$this->displayExpr($m, $var)}</td>";
        }

        foreach ($this->formColumns() as $m) {
            $show[] = "                    <div class=\"" . ($m['kind'] === 'textarea' ? 'col-12' : 'col-12 col-md-4') . "\">\n                        <dt>@lang('{$m['title']}')</dt>\n                        <dd>" . $this->displayExpr($m, '$' . Str::lower($this->name), true) . "</dd>\n                    </div>";
            $form[] = $this->formField($m);
        }

        if ($this->hasColumn('status')) {
            $form[] = $this->fill('views/bootstrap/fields/status');
        }

        $extra = [
            '{{tableHeader}}' => implode("\n", $head),
            '{{tableBody}}' => implode("\n", $body),
            '{{showRows}}' => implode("\n", $show),
            '{{formFields}}' => implode("\n\n", $form),
            '{{entryHead}}' => $this->hasColumn('entry_id') ? "\n            <th>@lang('Entry By')</th>" : '',
            '{{entryCell}}' => $this->hasColumn('entry_id') ? "\n                <td>{{ optional(\$item->entryuser)->name }}</td>" : '',
            '{{statusHead}}' => $this->hasColumn('status') ? "\n            <th>@lang('Status')</th>" : '',
            '{{statusCell}}' => $this->hasColumn('status')
                ? "\n                <td><span class=\"btn btn-{{ statusButton(\$item->status) }} btn-sm\">{{ \$item->status }}</span></td>"
                : '',
            '{{relatedSections}}' => collect(config("crud.show_partials.{$this->table}", []))
                ->map(fn ($v) => "\n        @include('{$v}', ['item' => \$" . Str::lower($this->name) . '])')->implode('')
                . $this->relatedSections(),
            '{{formFiles}}' => $this->imageColumns() ? "\n             :files=\"true\"" : '',
            '{{searchPlaceholder}}' => implode(', ', array_map(fn ($m) => $m['title'], array_filter($this->formColumns(), fn ($m) => in_array($m['kind'], ['text', 'email'])))) ?: 'Search',
        ];

        $dir = resource_path('views/' . str_replace('.', '/', $this->replacements()['{{viewPath}}']));
        foreach (['view', 'create', 'edit', 'show', 'inc/table', 'inc/form'] as $view) {
            $stub = 'views/bootstrap/' . str_replace('inc/', '', $view);
            $this->put("{$dir}/{$view}.blade.php", $this->fill($stub, $extra));
        }

        return $this;
    }

    protected function displayExpr(array $m, string $var, bool $full = false): string
    {
        // config crud.display: how a column reads where its raw value means nothing ({var}->scope_label).
        if ($expr = config("crud.display.{$this->table}.{$m['name']}")) {
            return '{{ ' . str_replace('{var}', $var, $expr) . ' }}';
        }
        $col = "{$var}->{$m['name']}";

        return match ($m['kind']) {
            'fk' => $this->modelForTable($m['foreign_table'])
                ? (count($m['label_columns']) > 1
                    ? "{{ collect([optional({$var}->{$m['relation']})->" . implode(", optional({$var}->{$m['relation']})->", $m['label_columns']) . "])->filter()->implode(' - ') }}"
                    : "{{ optional({$var}->{$m['relation']})->{$m['label_columns'][0]} }}")
                : "{{ {$col} }}",
            'bool' => "{{ {$col} ? __('Yes') : __('No') }}",
            'image' => "@if ({$col})<img src=\"{{ asset('{$m['folder']}/' . {$col}) }}\" alt=\"\" class=\"img-thumbnail " . ($full ? 'erp-thumb-lg' : 'erp-thumb') . "\">@else - @endif",
            'enum' => '{{ ' . $this->exportOptions($m['options']) . "[{$col}] ?? {$col} }}",
            'decimal' => "{{ \\App\\Lib\\ErpFormat::number({$col}, " . ($m['scale'] ?? 2) . ', ' . min(2, $m['scale'] ?? 2) . ') }}',
            'date' => "{{ optional({$col})->format('d M Y') }}",
            'datetime' => "{{ optional({$col})->format('d M Y h:i A') }}",
            'textarea' => $full ? "{!! nl2br(e({$col})) !!}" : "{{ \\Illuminate\\Support\\Str::limit({$col}, 80) }}",
            default => "{{ {$col} }}",
        };
    }

    protected function formField(array $m): string
    {
        $required = ($m['kind'] === 'bool' || ! $m['nullable']);
        $default = $m['default'] !== null ? var_export((string) $m['default'], true) : 'null';
        if ($m['kind'] === 'enum' && count($m['options']) === 1) {
            // Only one choice so far (a polymorphic type that points at one table): pick it.
            $default = var_export((string) array_key_first($m['options']), true);
        }

        $value = match ($m['kind']) {
            'date' => "old('{$m['name']}', optional(\$item?->{$m['name']})->format('Y-m-d'))",
            'datetime' => "old('{$m['name']}', optional(\$item?->{$m['name']})->format('Y-m-d\\TH:i'))",
            'bool' => "(string) (int) old('{$m['name']}', \$item ? (int) \$item->{$m['name']} : " . ($m['default'] !== null ? (int) $m['default'] : 0) . ')',
            // A related record can be preselected from the address: /create?user_id=5.
            'fk' => "old('{$m['name']}', \$item?->{$m['name']} ?? request()->query('{$m['name']}'))",
            // A choice or a number can be suggested from the address too (/create?head=commission&amount=120).
            default => "old('{$m['name']}', \$item?->{$m['name']} ?? request()->query('{$m['name']}', {$default}))",
        };

        $attrs = [];
        if ($required) {
            $attrs[] = 'required';
        }
        if ($m['max']) {
            $attrs[] = "maxlength=\"{$m['max']}\"";
        }
        if ($m['step']) {
            $attrs[] = "step=\"{$m['step']}\"";
        }
        if (in_array($m['kind'], ['integer', 'decimal'])) {
            $min = config("crud.min_values.{$this->table}.{$m['name']}") ?? ($m['unsigned'] ? 0 : null);
            if ($min !== null) {
                $attrs[] = "min=\"{$min}\"";
            }
            if (($max = config("crud.max_values.{$this->table}.{$m['name']}")) !== null) {
                $attrs[] = "max=\"{$max}\"";
            }
        }

        // A field the generic inputs cannot draw (one dropdown over two tables) has its own partial.
        if ($partial = config("crud.custom_fields.{$this->table}.{$m['name']}")) {
            return "    @include('{$partial}', ['item' => \$item ?? null])";
        }

        $stub = match ($m['kind']) {
            'fk' => 'select-fk',
            'enum' => 'select-enum',
            'bool' => 'select-bool',
            'textarea' => 'textarea',
            'image' => 'image',
            default => 'input',
        };

        $inputType = match ($m['kind']) {
            'integer', 'decimal' => 'number',
            'date' => 'date',
            'datetime' => 'datetime-local',
            'email' => 'email',
            default => 'text',
        };

        return $this->fill("views/bootstrap/fields/{$stub}", [
            '{{column}}' => $m['name'],
            '{{title}}' => $m['title'],
            '{{required}}' => $required ? ' required' : '',
            '{{width}}' => $m['kind'] === 'textarea' ? 'col-12' : 'col-12 col-md-4',
            '{{inputType}}' => $inputType,
            '{{attrs}}' => $attrs ? ' ' . implode(' ', $attrs) : '',
            '{{value}}' => $value,
            '{{relation}}' => $m['relation'] ?? '',
            '{{folder}}' => $m['folder'] ?? '',
            '{{enumOptions}}' => $this->exportOptions($m['options']),
            '{{emptyOption}}' => $required ? '' : "\n            <option value=\"\">@lang('-- None --')</option>",
        ]);
    }

    /* ------------------------------------------------------------------ */
    /*  Route and menu                                                      */
    /* ------------------------------------------------------------------ */

    protected function writeRouteLine(): void
    {
        $path = base_path('routes/admin_crud.php');
        $line = "Route::resource('{$this->options['route']}', \\{$this->controllerNamespace}\\{$this->name}Controller::class);";
        $content = File::get($path);

        if (str_contains($content, "Route::resource('{$this->options['route']}',")) {
            $this->line("  route admin.{$this->options['route']}.* already in routes/admin_crud.php");

            return;
        }

        File::put($path, rtrim($content) . "\n" . $line . "\n");
        $this->line("  route added: admin.{$this->options['route']}.*");
    }

    protected function writeMenuItem(): void
    {
        $path = resource_path('menus/erp_crud_menu.php');
        $menu = include $path;
        $route = "admin.{$this->options['route']}.index";

        foreach ($menu as $module) {
            foreach ($module['items'] ?? [] as $item) {
                if ($item['route'] === $route) {
                    $this->line('  menu item already there');

                    return;
                }
            }
        }

        $menu[$this->module] ??= [
            'label' => config("crud.module_labels.{$this->module}", Str::headline($this->module)),
            'icon' => config("crud.module_icons.{$this->module}", 'bi bi-grid'),
            'items' => [],
        ];
        $menu[$this->module]['items'][] = [
            'route' => $route,
            'label' => $this->option('label') ?: $this->nice(Str::title(Str::snake(Str::plural($this->name), ' '))),
            'icon' => 'bi bi-circle',
        ];

        $header = Str::before(File::get($path), 'return ');
        File::put($path, $header . 'return ' . $this->exportArray($menu) . ";\n");
        $this->line("  menu item added under {$this->module}");
    }

    protected function exportArray(array $data, int $depth = 0): string
    {
        $pad = str_repeat('    ', $depth + 1);
        $list = array_is_list($data);
        $lines = [];
        foreach ($data as $key => $value) {
            $prefix = $list ? '' : var_export($key, true) . ' => ';
            $lines[] = $pad . $prefix . (is_array($value) ? $this->exportArray($value, $depth + 1) : var_export($value, true)) . ',';
        }

        return $lines ? "[\n" . implode("\n", $lines) . "\n" . str_repeat('    ', $depth) . ']' : '[]';
    }
}
