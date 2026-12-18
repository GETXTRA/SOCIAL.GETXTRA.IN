<?php

namespace Tests\Feature;

use App\Models\Concerns\BelongsToWorkspace;
use App\Support\CurrentWorkspace;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TenancyTest extends TestCase
{
    use RefreshDatabase;

    public function test_workspace_scope_isolates_records_and_assigns_workspace(): void
    {
        Schema::create('scoped_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workspace_id');
            $table->string('name');
            $table->timestamps();
        });

        $model = new class extends Model
        {
            use BelongsToWorkspace;

            protected $table = 'scoped_items';

            protected $guarded = [];
        };

        [, $a] = $this->ownerWithWorkspace();
        [, $b] = $this->ownerWithWorkspace();
        $current = app(CurrentWorkspace::class);

        $current->runAs($a, fn () => $model::create(['name' => 'brand A post']));
        $current->runAs($b, fn () => $model::create(['name' => 'brand B post']));

        $this->assertSame(['brand A post'], $current->runAs($a, fn () => $model::pluck('name')->all()));
        $this->assertSame(['brand B post'], $current->runAs($b, fn () => $model::pluck('name')->all()));
        $this->assertSame($a->id, (int) $model::withoutGlobalScopes()->where('name', 'brand A post')->value('workspace_id'));
    }
}
