<?php

namespace Tests\Feature\Imports;

use App\Models\FeeHead;
use App\Models\ImportBatch;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportCenterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            AcademicStructureSeeder::class,
        ]);
    }

    public function test_dry_run_marks_invalid_fee_head_rows(): void
    {
        $it = User::factory()->role('it')->create();

        $csv = "code,name_en,name_hi\n";
        $csv .= "TUITION,Tuition Fee,शुल्क\n";
        $csv .= ",Missing,नाम\n";

        $file = UploadedFile::fake()->createWithContent('fee_heads.csv', $csv);

        $this->actingAs($it)
            ->post(route('imports.store'), [
                'module' => 'fee_heads',
                'file' => $file,
            ])
            ->assertRedirect();

        $batch = ImportBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(ImportBatch::STATUS_DRY_RUN, $batch->status);
        $this->assertSame(1, $batch->valid_rows);
        $this->assertSame(1, $batch->invalid_rows);
    }

    public function test_commit_creates_fee_head_from_csv(): void
    {
        $it = User::factory()->role('it')->create();

        $csv = "code,name_en,name_hi\n";
        $csv .= "TRANSPORT,Transport Fee,परिवहन शुल्क\n";

        $file = UploadedFile::fake()->createWithContent('fee_heads.csv', $csv);

        $this->actingAs($it)->post(route('imports.store'), [
            'module' => 'fee_heads',
            'file' => $file,
        ]);

        $batch = ImportBatch::query()->latest('id')->firstOrFail();

        $this->actingAs($it)
            ->post(route('imports.commit', $batch))
            ->assertRedirect();

        $this->assertDatabaseHas('fee_heads', [
            'code' => 'TRANSPORT',
            'name_en' => 'Transport Fee',
        ]);

        $this->assertSame(ImportBatch::STATUS_COMMITTED, $batch->fresh()->status);
        $this->assertSame(1, FeeHead::query()->where('code', 'TRANSPORT')->count());
    }

    public function test_unauthorized_user_cannot_access_import_center(): void
    {
        $teacher = User::factory()->role('teacher')->create();

        $this->actingAs($teacher)
            ->get(route('imports.index'))
            ->assertForbidden();
    }
}
