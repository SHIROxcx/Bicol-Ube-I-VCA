<?php

namespace App\Services\Sheets;

use App\Models\SheetModel;

interface SheetImporter
{
    /** The sheet tab this importer reads. */
    public function range(): string;

    /** Validation rules keyed by column header. Columns with a "required" rule must exist in the tab. */
    public function rules(): array;

    /** Model attributes for a valid row. Report further problems with $row->fail() or $row->warn(). */
    public function map(SheetRow $row): array;

    /** The column holding the record ID (the same name in the database). */
    public function uniqueKey(): string;

    /** @return class-string<SheetModel> */
    public function model(): string;
}
