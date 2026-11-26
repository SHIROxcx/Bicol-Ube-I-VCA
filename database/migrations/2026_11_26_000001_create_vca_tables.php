<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->synced('sections', 'section_id', function (Blueprint $t) {
            $t->string('number');
            $t->string('title');
            $t->string('lead_office')->nullable();
            $t->string('status', 30);
            $t->unsignedTinyInteger('percent');
            $t->text('google_doc_url')->nullable();
            $t->text('note')->nullable();
        });

        $this->synced('actors', 'record_id', function (Blueprint $t) {
            $t->string('type', 20)->index();
            $t->string('organization');
            $t->string('contact_person')->nullable();
            $t->string('province', 30)->index();
            $t->string('municipality')->nullable();
            $t->string('barangay')->nullable();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->string('variety')->nullable();
            $t->string('volume_text')->nullable();
            $t->decimal('area_ha', 14, 4)->nullable();
            $t->string('area_ha_raw')->nullable();
            $t->decimal('est_volume_mt', 14, 3)->nullable();
            $t->string('est_volume_mt_raw')->nullable();
            $t->string('evidence_stage', 30)->index();
            $t->text('note')->nullable();
            $t->string('source')->nullable();
            $t->boolean('is_priority')->default(false);
        });

        $this->synced('constraints', 'code', function (Blueprint $t) {
            $t->string('segment');
            $t->text('statement');
            $t->text('opportunity')->nullable();
            $t->unsignedTinyInteger('market');
            $t->unsignedTinyInteger('income');
            $t->unsignedTinyInteger('resilience');
            $t->unsignedTinyInteger('feasibility');
            $t->string('tier', 20);
            $t->string('lead_office')->nullable();
        });

        $this->synced('goals', 'goal_id', function (Blueprint $t) {
            $t->string('pillar');
            $t->string('indicator');
            $t->string('baseline')->nullable();
            $t->decimal('baseline_value', 16, 4)->nullable();
            $t->string('target')->nullable();
            $t->decimal('target_value', 16, 4)->nullable();
            $t->string('unit')->nullable();
            $t->string('lead_office')->nullable();
            $t->unsignedSmallInteger('target_year')->nullable();
        });

        $this->synced('settings', 'key', function (Blueprint $t) {
            $t->text('value')->nullable();
        });

        $this->synced('product_forms', 'form_id', function (Blueprint $t) {
            $t->string('tier', 20);
            $t->string('icon', 16)->nullable();
            $t->string('title');
            $t->json('parent_form_ids')->nullable();
            $t->string('connector_label')->nullable();
            $t->text('description')->nullable();
        });

        // "references" is a reserved SQL word, hence the table name.
        $this->synced('source_references', 'ref_id', function (Blueprint $t) {
            $t->string('category');
            $t->string('title');
            $t->text('url')->nullable();
            $t->text('description')->nullable();
        });

        $this->synced('twg_events', 'event_id', function (Blueprint $t) {
            $t->date('start_date');
            $t->date('end_date');
            $t->string('date_raw')->nullable();
            $t->string('title');
            $t->string('lead_office')->nullable();
            $t->string('status')->nullable();
            $t->text('details')->nullable();
        });

        $this->synced('crop_windows', 'entry_id', function (Blueprint $t) {
            $t->string('cluster');
            $t->string('record_id', 20)->nullable()->index();
            $t->string('variety')->nullable();
            $t->date('planting_start')->nullable();
            $t->date('planting_end')->nullable();
            $t->string('planting_raw')->nullable();
            $t->date('harvest_start')->nullable();
            $t->date('harvest_end')->nullable();
            $t->string('harvest_raw')->nullable();
            $t->decimal('est_volume_mt', 14, 3)->nullable();
            $t->string('est_volume_raw')->nullable();
            $t->string('status')->nullable();
        });

        $this->synced('cost_scenarios', null, function (Blueprint $t) {
            $t->string('scenario_id', 60)->nullable()->unique(); // null when saved in the app
            $t->string('origin', 10)->default('sheet');
            $t->string('name');
            foreach (['setts', 'stakes', 'inputs', 'labor', 'postharvest', 'gross_yield_kg', 'loss_pct', 'farmgate_price', 'cons_added', 'cons_price', 'proc_added', 'proc_price'] as $column) {
                $t->decimal($column, 16, 4);
            }
            $t->boolean('stress')->default(false);
            $t->foreignId('office_id')->nullable()->constrained();
            $t->foreignId('created_by')->nullable()->constrained('users');
        });

        $this->synced('channels', 'channel', function (Blueprint $t) {
            $t->string('name');
            $t->string('route_description')->nullable();
            $t->string('status')->nullable();
            $t->text('note')->nullable();
        });

        $this->synced('province_baselines', 'province', function (Blueprint $t) {
            $t->decimal('rsbsa_ha', 14, 4)->nullable();
            $t->unsignedInteger('rsbsa_farmers')->nullable();
            $t->string('rsbsa_as_of')->nullable();
            $t->decimal('psa_area_ha', 14, 4)->nullable();
            $t->decimal('psa_volume_mt', 14, 3)->nullable();
            $t->unsignedSmallInteger('psa_year')->nullable();
            $t->string('field_status')->nullable();
        });

        $this->synced('flows', 'flow_id', function (Blueprint $t) {
            $t->string('channel', 10)->index();
            foreach (['origin', 'destination'] as $end) {
                $t->string("{$end}_record_id", 20)->nullable();
                $t->string("{$end}_place")->nullable();
                $t->decimal("{$end}_lat", 10, 7)->nullable();
                $t->decimal("{$end}_lng", 10, 7)->nullable();
            }
            $t->decimal('volume_mt_per_month', 14, 3)->nullable();
            $t->string('volume_raw')->nullable();
            $t->text('note')->nullable();
        });

        // App-owned tables below: sync never writes to them.
        Schema::create('kii_verifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('actor_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('office_id')->constrained();
            $t->string('remarks', 500)->nullable();
            $t->timestamp('verified_at');
            $t->timestamp('revoked_at')->nullable();
            $t->foreignId('revoked_by')->nullable()->constrained('users');
        });

        Schema::create('scoring_sessions', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->foreignId('office_id')->constrained();
            $t->foreignId('created_by')->constrained('users');
            $t->timestamps();
        });

        Schema::create('constraint_scores', function (Blueprint $t) {
            $t->id();
            $t->foreignId('scoring_session_id')->constrained()->cascadeOnDelete();
            $t->foreignId('constraint_id')->constrained('constraints')->cascadeOnDelete();
            $t->unsignedTinyInteger('market');
            $t->unsignedTinyInteger('income');
            $t->unsignedTinyInteger('resilience');
            $t->unsignedTinyInteger('feasibility');
            $t->foreignId('scored_by')->constrained('users');
            $t->timestamps();
            $t->unique(['scoring_session_id', 'constraint_id']);
        });

        Schema::create('map_layers', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('hazard_type', 40);
            $t->string('source');
            $t->string('license_note');
            $t->foreignId('uploaded_by')->constrained('users');
            $t->timestamps();
            $t->softDeletes();
        });

        // Planar geometry, SRID 0, x = longitude and y = latitude (GeoJSON order).
        // shortcut: no spatial index, add one (needs a fixed SRID) if layers grow to thousands of polygons.
        Schema::create('map_layer_features', function (Blueprint $t) {
            $t->id();
            $t->foreignId('map_layer_id')->constrained()->cascadeOnDelete();
            $t->json('properties')->nullable();
            $t->geometry('geom');
        });

        Schema::create('admin_boundaries', function (Blueprint $t) {
            $t->id();
            $t->string('psgc_code', 20)->unique();
            $t->string('level', 20)->index();
            $t->string('name');
            $t->string('province_name')->nullable();
            $t->geometry('geom');
        });

        Schema::create('sync_runs', function (Blueprint $t) {
            $t->id();
            $t->string('triggered_via', 20);
            $t->foreignId('triggered_by')->nullable()->constrained('users');
            $t->string('status', 20);
            $t->timestamp('started_at')->index();
            $t->timestamp('finished_at')->nullable();
            foreach (['rows_read', 'rows_upserted', 'rows_changed', 'rows_failed', 'rows_deleted'] as $column) {
                $t->unsignedInteger($column)->default(0);
            }
            $t->text('message')->nullable();
        });

        Schema::create('sync_errors', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sync_run_id')->constrained()->cascadeOnDelete();
            $t->string('tab', 40);
            $t->unsignedInteger('sheet_row')->nullable();
            $t->string('column_name', 60)->nullable();
            $t->text('value')->nullable();
            $t->string('message', 500);
            $t->string('severity', 10);
        });
    }

    public function down(): void
    {
        foreach (['sync_errors', 'sync_runs', 'admin_boundaries', 'map_layer_features', 'map_layers', 'constraint_scores', 'scoring_sessions', 'kii_verifications', 'flows', 'province_baselines', 'channels', 'cost_scenarios', 'crop_windows', 'twg_events', 'source_references', 'product_forms', 'settings', 'goals', 'constraints', 'actors', 'sections'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** A table filled from a sheet tab: sheet ID, sheet row, sync time, soft delete. */
    private function synced(string $table, ?string $key, Closure $columns): void
    {
        Schema::create($table, function (Blueprint $t) use ($key, $columns) {
            $t->id();
            if ($key) {
                $t->string($key, 60)->unique();
            }
            $columns($t);
            $t->unsignedInteger('source_row')->nullable();
            $t->timestamp('synced_at')->nullable();
            $t->timestamps();
            $t->softDeletes();
        });
    }
};
