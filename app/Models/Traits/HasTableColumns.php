<?php

namespace App\Models\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Exposes the model's table columns for the generic "show" detail table
 * (resources/views/components/backend/section-show-table.blade.php).
 *
 * Lives in a trait so non-BaseModel models (e.g. the authenticatable Student /
 * Trainer / Center models) can render the same detail table. Columns listed in
 * the model's $hidden (password, remember_token, …) are excluded.
 */
trait HasTableColumns
{
    /**
     * Get the list of all the columns of the model's table, excluding any
     * attributes hidden on the model.
     *
     * @return array<int, object> Column definition objects (each has ->name and ->type)
     */
    public function getTableColumns(): array
    {
        $table_name = DB::getTablePrefix().$this->getTable();

        $columns = match (config('database.default')) {
            'sqlite' => DB::select("PRAGMA table_info({$table_name});"),
            'mysql', 'mariadb' => array_map(function ($column) {
                return [
                    'name' => $column->Field,
                    'type' => $column->Type,
                    'notnull' => $column->Null,
                    'key' => $column->Key,
                    'default' => $column->Default,
                    'extra' => $column->Extra,
                ];
            }, DB::select('SHOW COLUMNS FROM '.$table_name)),
            'pgsql' => DB::select("SELECT column_name AS \"name\", data_type AS \"type\" FROM information_schema.columns WHERE table_name = '{$table_name}';"),
            default => [],
        };

        $columns = json_decode(json_encode($columns)) ?: [];

        $hidden = $this->getHidden();

        return array_values(array_filter(
            $columns,
            fn ($column) => ! in_array($column->name ?? null, $hidden, true)
        ));
    }
}
