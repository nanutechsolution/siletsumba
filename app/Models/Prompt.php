<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;

class Prompt extends Model
{
    use LogsActivity {
        LogsActivity::buildChanges as protected buildLoggedChanges;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('prompt')
            ->logOnly(['name', 'button_text', 'description', 'prompt_template', 'color'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Ringkas template prompt agar log tidak membengkak.
     */
    protected function buildChanges(string $processingEvent): array
    {
        $changes = $this->buildLoggedChanges($processingEvent);

        foreach (['attributes', 'old'] as $bucket) {
            if (isset($changes[$bucket]['prompt_template']) && is_string($changes[$bucket]['prompt_template'])) {
                $changes[$bucket]['prompt_template'] = Str::limit(
                    trim($changes[$bucket]['prompt_template']),
                    120
                );
            }
        }

        return $changes;
    }

    protected $fillable = ['name', 'button_text', 'prompt_template', 'description', 'color'];
}
