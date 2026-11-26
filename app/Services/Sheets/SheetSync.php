<?php

namespace App\Services\Sheets;

use App\Models\SyncRun;
use App\Models\User;
use App\Services\Sheets\Importers as I;
use App\Support\Audit;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;
use Throwable;

class SheetSync
{
    /** Order matters: Masterlist comes before the tabs that point at its record IDs. */
    public const IMPORTERS = [
        I\MasterlistImporter::class, I\SectionImporter::class, I\ConstraintImporter::class,
        I\GoalImporter::class, I\VisionImporter::class, I\ProductFormImporter::class,
        I\ReferenceImporter::class, I\TwgCalendarImporter::class, I\CropCalendarImporter::class,
        I\CostScenarioImporter::class, I\FlowImporter::class, I\ChannelImporter::class,
        I\ProvinceBaselineImporter::class,
    ];

    public function __construct(private SheetReader $reader) {}

    /**
     * Syncs every tab (or only the named ones). Returns null if another sync is running.
     *
     * @param  string  $via  schedule, manual, webhook or cli
     */
    public function run(string $via, ?User $user = null, ?array $only = null): ?SyncRun
    {
        $lock = Cache::lock('sheet-sync', 600);
        if (! $lock->get()) {
            return null;
        }

        try {
            $run = SyncRun::create(['triggered_via' => $via, 'triggered_by' => $user?->id, 'status' => 'running', 'started_at' => now()]);
            $totals = ['rows_read' => 0, 'rows_upserted' => 0, 'rows_changed' => 0, 'rows_failed' => 0, 'rows_deleted' => 0];
            $skipped = [];

            foreach (self::IMPORTERS as $class) {
                $importer = new $class;
                if ($only !== null && ! in_array($importer->range(), $only, true)) {
                    continue;
                }

                try {
                    $totals = $this->syncTab($importer, $run, $totals);
                } catch (Throwable $e) {
                    // Our own messages are safe to show; anything else goes to the log only.
                    $expected = $e instanceof RuntimeException && ! $e instanceof QueryException;
                    if (! $expected) {
                        report($e);
                    }
                    $message = $expected ? $e->getMessage() : 'Unexpected error while syncing this tab; see the application log.';
                    $run->errors()->create(['tab' => $importer->range(), 'message' => mb_substr($message, 0, 500), 'severity' => 'error']);
                    $skipped[] = $importer->range();
                }
            }

            $run->update([
                ...$totals,
                'status' => $skipped ? 'failed' : ($totals['rows_failed'] ? 'partial' : 'success'),
                'message' => $skipped ? 'Skipped without deleting anything: '.implode(', ', $skipped) : null,
                'finished_at' => now(),
            ]);

            // A run every 5 minutes would flood the audit log, so quiet scheduled runs stay in sync_runs only.
            if ($via !== 'schedule' || $totals['rows_changed'] || $totals['rows_deleted']) {
                Audit::log('sync', "Sheet sync ({$via}) finished: {$run->status}", $run, $totals, $user);
            }

            return $run;
        } finally {
            $lock->release();
        }
    }

    private function syncTab(SheetImporter $importer, SyncRun $run, array $totals): array
    {
        $rows = $this->reader->rows($importer->range());
        if (! $rows) {
            throw new RuntimeException('The tab is empty (no header row).');
        }

        $headers = array_map(fn ($header) => strtolower(trim((string) $header)), array_shift($rows));
        $required = array_keys(array_filter($importer->rules(), fn (array $rules) => in_array('required', $rules, true)));
        if ($missing = array_diff($required, $headers)) {
            throw new RuntimeException('Missing column(s): '.implode(', ', $missing).'.');
        }

        // Keyed by the sheet row number: the header is row 1.
        $data = [];
        foreach ($rows as $index => $cells) {
            $values = [];
            foreach ($headers as $column => $header) {
                if ($header !== '') {
                    $cell = $cells[$column] ?? '';
                    $values[$header] = is_string($cell) ? trim($cell) : $cell;
                }
            }
            if (array_filter($values, fn ($v) => $v !== '' && $v !== null)) {
                $data[$index + 2] = $values;
            }
        }

        $keyColumn = $importer->uniqueKey();
        $model = $importer->model();
        $keys = array_values(array_filter(array_map(fn (array $v) => (string) ($v[$keyColumn] ?? ''), $data), fn ($k) => $k !== ''));

        if (! $keys && $model::whereNotNull($keyColumn)->exists()) {
            throw new RuntimeException('The tab has no data rows but the database does, so nothing was changed.');
        }

        $upperKeys = array_map('mb_strtoupper', $keys);
        $occurrences = array_count_values($upperKeys);

        return DB::transaction(function () use ($importer, $run, $totals, $data, $keys, $upperKeys, $occurrences, $keyColumn, $model) {
            foreach ($data as $number => $values) {
                $row = new SheetRow($values, $number, $upperKeys);
                $key = (string) ($values[$keyColumn] ?? '');

                if ($key !== '' && ($count = $occurrences[mb_strtoupper($key)]) > 1) {
                    $row->fail($keyColumn, "Duplicate ID {$key}: it appears {$count} times in this tab.");
                }

                $importer->prepare($row);
                foreach (Validator::make($row->values, $importer->rules())->errors()->toArray() as $column => $messages) {
                    $row->fail($column, $messages[0]);
                }

                $attributes = $row->failed() ? [] : $importer->map($row);

                if (! $row->failed()) {
                    try {
                        $totals['rows_changed'] += $this->save($model, [$keyColumn => (string) $row->values[$keyColumn]], $attributes, $number);
                        $totals['rows_upserted']++;
                    } catch (QueryException $e) {
                        report($e);
                        $row->fail($keyColumn, 'The database rejected this row; see the application log.');
                    }
                }

                foreach ($row->issues as $issue) {
                    $run->errors()->create(['tab' => $importer->range(), 'sheet_row' => $number, ...$issue]);
                }
                $totals['rows_read']++;
                $totals['rows_failed'] += (int) $row->failed();
            }

            // Rows gone from the sheet are soft-deleted. A row that is merely invalid still counts as present.
            $gone = $model::whereNotNull($keyColumn)->whereNotIn($keyColumn, $keys)->get()->each->delete();
            $totals['rows_deleted'] += $gone->count();

            return $totals;
        });
    }

    /** Upserts one record, restoring it if it had been removed. Returns 1 if anything changed. */
    private function save(string $model, array $key, array $attributes, int $number): int
    {
        $record = $model::withTrashed()->firstOrNew($key);
        $record->fill([...$attributes, ...$key]);
        $record->deleted_at = null;
        $changed = ! $record->exists || $record->isDirty();

        $record->source_row = $number;
        $record->synced_at = now();
        $record->save();

        return (int) $changed;
    }
}
