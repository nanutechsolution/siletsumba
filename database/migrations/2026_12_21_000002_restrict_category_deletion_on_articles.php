<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if ($this->hasRestrictForeignKey()) {
            return;
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->dropForeign(['category_id']);
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        if (! $this->hasRestrictForeignKey()) {
            Schema::table('articles', function (Blueprint $table) {
                $table->dropForeign(['category_id']);
                $table->foreign('category_id')->references('id')->on('categories')->cascadeOnDelete();
            });
        }
    }

    /**
     * Cek apakah FK category_id sudah memakai RESTRICT/NO ACTION.
     */
    private function hasRestrictForeignKey(): bool
    {
        try {
            $foreignKeys = Schema::getForeignKeys('articles');
        } catch (\Throwable $e) {
            return false;
        }

        foreach ($foreignKeys as $foreignKey) {
            $columns = $foreignKey['columns'] ?? [];
            if ($columns !== ['category_id']) {
                continue;
            }

            $rule = strtoupper((string) ($foreignKey['on_delete'] ?? ''));

            return in_array($rule, ['RESTRICT', 'NO ACTION'], true);
        }

        return false;
    }
};
