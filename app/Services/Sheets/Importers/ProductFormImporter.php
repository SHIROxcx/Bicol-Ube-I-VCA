<?php

namespace App\Services\Sheets\Importers;

use App\Models\ProductForm;
use App\Services\Sheets\BaseImporter;
use App\Services\Sheets\SheetRow;
use Illuminate\Validation\Rule;

class ProductFormImporter extends BaseImporter
{
    public function range(): string
    {
        return 'ProductForms';
    }

    public function model(): string
    {
        return ProductForm::class;
    }

    public function uniqueKey(): string
    {
        return 'form_id';
    }

    public function rules(): array
    {
        return [
            'form_id' => ['required', 'max:20', 'regex:/^PF-\d+$/i'],
            'tier' => ['required', Rule::in(array_keys(ProductForm::TIERS))],
            'icon' => ['nullable', 'max:16'],
            'title' => ['required', 'max:255'],
            'parent_form_id' => ['nullable', 'max:255'],
            'connector_label' => ['nullable', 'max:255'],
            'description' => ['nullable', 'max:5000'],
        ];
    }

    public function prepare(SheetRow $row): void
    {
        $row->values['form_id'] = strtoupper((string) $row->values['form_id']);
        if (isset($row->values['tier'])) {
            $row->values['tier'] = strtolower((string) $row->values['tier']);
        }
    }

    public function map(SheetRow $row): array
    {
        $parents = [];
        foreach (preg_split('/[,;]/', (string) $row->text('parent_form_id'), -1, PREG_SPLIT_NO_EMPTY) as $parent) {
            $parent = strtoupper(trim($parent));
            if ($parent === strtoupper($row->text('form_id'))) {
                $row->fail('parent_form_id', 'A product form cannot be its own parent.');
            } elseif (in_array($parent, $row->tabKeys, true)) {
                $parents[] = $parent;
            } elseif ($parent !== '') {
                $row->warn('parent_form_id', "Parent {$parent} is not in this tab; the link was left out.");
            }
        }

        return [
            ...$this->texts($row, ['tier', 'icon', 'title', 'connector_label', 'description']),
            'parent_form_ids' => $parents,
        ];
    }
}
