<?php

namespace Tests\Feature\Hr;

use App\Domain\Pat\QuotaCalculator;
use App\Livewire\Hr\PeriodEdit;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeriodEditTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_draft_edit_page_explains_fixed_ceiling_rounding(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::DRAFT,
            'mode_pembulatan' => QuotaCalculator::NEAREST,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.periods.edit', $period->id))
            ->assertOk()
            ->assertSee('Selalu dibulatkan ke atas (ceil)')
            ->assertDontSee('Pembulatan terdekat')
            ->assertDontSee('Ke bawah, minimal 1 orang');
    }

    public function test_draft_period_settings_and_criteria_can_be_updated_from_edit_page(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::DRAFT,
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Kualitas Kerja',
            'urutan' => 1,
        ]);
        PeriodCriterion::create([
            'period_id' => $period->id,
            'nama' => 'Disiplin',
            'urutan' => 2,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.periods.edit', $period->id))
            ->assertOk()
            ->assertSee('Selalu dibulatkan ke atas (ceil)');

        Livewire::actingAs($hr)
            ->test(PeriodEdit::class, ['period' => $period->id])
            ->assertSee('Hapus kriteria')
            ->set('deadline', '2026-12-31')
            ->call('removeCriterion', 0)
            ->call('saveSettings')
            ->assertRedirectToRoute('hr.periods');

        $this->assertDatabaseHas('periods', [
            'id' => $period->id,
            'deadline' => '2026-12-31 00:00:00',
            'mode_pembulatan' => QuotaCalculator::CEIL,
        ]);
        $this->assertDatabaseMissing('period_criteria', [
            'period_id' => $period->id,
            'nama' => 'Kualitas Kerja',
        ]);
        $this->assertDatabaseHas('period_criteria', [
            'period_id' => $period->id,
            'nama' => 'Disiplin',
        ]);
    }

    public function test_non_draft_period_cannot_be_edited(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = Period::create([
            'tahun' => 2026,
            'nama' => 'PAT 2026',
            'status' => Period::OPEN,
        ]);

        $this->actingAs($hr)
            ->get(route('hr.periods.edit', $period->id))
            ->assertNotFound();
    }
}
