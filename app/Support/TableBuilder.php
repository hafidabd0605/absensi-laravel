<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rule;

/**
 * Hanya mendeskripsikan TAMPILAN tabel (kolom, filter, sort, aksi).
 * Query dan whitelist ada di service.
 */
class TableBuilder
{
    public ?string $title = null;
    public string $baseUrl;
    public string $key;
    public string $emptyText = 'Belum ada data.';

    public array $columns = [];
    public array $filters = [];
    public array $toolbar = [];
    public array $rowActions = [];
    public ?array $search = null;
    public ?array $bulk = null;
    public ?array $import = null;
    public array $extras = [];

    public ?string $defaultSort = null;
    public string $defaultDir = 'desc';

    public function __construct(string $baseUrl, string $key = 'id')
    {
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->key = $key;
    }

    public static function make(string $baseUrl, string $key = 'id'): static
    {
        return new static($baseUrl, $key);
    }

    public function title(string $title): static
    {
        $this->title = $title;
        return $this;
    }

    public function empty(string $text): static
    {
        $this->emptyText = $text;
        return $this;
    }

    // ---------- kolom ----------

    /** $opt: map (value => label), format (Closure $row), class, sortable (bool) */
    public function column(string $field, string $label, array $opt = []): static
    {
        $this->columns[] = ['field' => $field, 'label' => $label] + $opt + ['sortable' => false];
        return $this;
    }

    /** Tambah banyak kolom dari array [field => label] */
    public function columns(array $fields, array $options = [], array $except = [], array $sortable = []): static
    {
        foreach ($fields as $field => $label) {
            if (in_array($field, $except, true)) {
                continue;
            }

            $opt = ['sortable' => in_array($field, $sortable, true)];
            if (isset($options[$field])) {
                $opt['map'] = $options[$field];
            }

            $this->column($field, $label, $opt);
        }

        return $this;
    }

    /** Override cara render satu kolom yang sudah ada */
    public function format(string $field, Closure $fn): static
    {
        foreach ($this->columns as $i => $col) {
            if ($col['field'] === $field) {
                $this->columns[$i]['format'] = $fn;
            }
        }
        return $this;
    }

    // ---------- search & filter (deskripsi UI saja) ----------

    public function search(string $placeholder = 'Cari data...', string $name = 'q'): static
    {
        $this->search = compact('placeholder', 'name');
        return $this;
    }

    /** $type: select|text|date. $opt: options (untuk select), placeholder */
    public function filter(string $name, string $label, string $type = 'select', array $opt = []): static
    {
        $this->filters[] = ['name' => $name, 'label' => $label, 'type' => $type] + $opt;
        return $this;
    }

    public function defaultSort(string $field, string $dir = 'desc'): static
    {
        $this->defaultSort = $field;
        $this->defaultDir = $dir;
        return $this;
    }

    // ---------- toolbar & aksi ----------

    public function toolbar(string $label, string $url, string $class = 'btn-primary'): static
    {
        $this->toolbar[] = compact('label', 'url', 'class');
        return $this;
    }

    public function rowAction(string $label, Closure $url, array $opt = []): static
    {
        $this->rowActions[] = ['label' => $label, 'url' => $url] + $opt + [
            'method'  => 'get',
            'class'   => 'btn-outline-primary',
            'confirm' => null,
            'when'    => null,
        ];
        return $this;
    }

    public function editAction(): static
    {
        return $this->rowAction('Edit', fn($row) => "{$this->baseUrl}/{$this->rowKey($row)}/edit");
    }

    public function deleteAction(string $confirm = 'Hapus data ini?'): static
    {
        return $this->rowAction('Hapus', fn($row) => "{$this->baseUrl}/{$this->rowKey($row)}", [
            'method'  => 'delete',
            'class'   => 'btn-outline-danger',
            'confirm' => $confirm,
        ]);
    }

    public function bulkAction(string $label, string $url, array $opt = []): static
    {
        $this->bulk = [
            'label'      => $label,
            'url'        => $url,
            'name'       => $opt['name'] ?? 'ids',
            'confirm'    => $opt['confirm'] ?? null,
            'class'      => $opt['class'] ?? 'btn-outline-danger',
            'labelField' => $opt['labelField'] ?? null, // untuk aria-label checkbox
        ];
        return $this;
    }

    public function import(string $help = '', ?string $templateUrl = null, ?string $actionUrl = null): static
    {
        $this->import = [
            'help'     => $help,
            'template' => $templateUrl ?? "{$this->baseUrl}/template",
            'action'   => $actionUrl ?? "{$this->baseUrl}/import",
        ];
        return $this;
    }

    /** Include partial blade tambahan di bawah tabel */
    public function extra(string $view, array $data = []): static
    {
        $this->extras[] = compact('view', 'data');
        return $this;
    }

    // ---------- helper untuk view ----------

    public function rowKey($row): mixed
    {
        return data_get($row, $this->key);
    }

    public function cell($row, array $col): string
    {
        if (isset($col['format'])) {
            return (string) ($col['format'])($row);
        }

        $value = data_get($row, $col['field']);

        if (isset($col['map'])) {
            return (string) ($col['map'][$value ?? ''] ?? $value);
        }

        return (string) $value;
    }

    public function sortableFields(): array
    {
        return array_column(array_filter($this->columns, fn($c) => $c['sortable']), 'field');
    }

    public function currentSort(): ?string
    {
        $sort = request('sort');
        return in_array($sort, $this->sortableFields(), true) ? $sort : $this->defaultSort;
    }

    public function currentDir(): string
    {
        if (!in_array(request('sort'), $this->sortableFields(), true)) {
            return $this->defaultDir;
        }
        return request('dir') === 'asc' ? 'asc' : 'desc';
    }

    public function sortUrl(string $field): string
    {
        $next = ($this->currentSort() === $field && $this->currentDir() === 'asc') ? 'desc' : 'asc';

        // page => null: kembali ke halaman 1 saat urutan berubah
        return request()->fullUrlWithQuery(['sort' => $field, 'dir' => $next, 'page' => null]);
    }

    public function sortIcon(string $field): string
    {
        if ($this->currentSort() !== $field) {
            return '↕';
        }
        return $this->currentDir() === 'asc' ? '↑' : '↓';
    }

    // ---------- helper untuk controller ----------

    /** Rules validasi: hanya input yang dikenal tabel ini */
    public function rules(): array
    {
        $rules = [
            'sort' => ['nullable', Rule::in($this->sortableFields())],
            'dir'  => ['nullable', Rule::in(['asc', 'desc'])],
        ];

        if ($this->search) {
            $rules[$this->search['name']] = ['nullable', 'string', 'max:255'];
        }

        foreach ($this->filters as $f) {
            $rules[$f['name']] = $f['type'] === 'date'
                ? ['nullable', 'date']
                : ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }
}
