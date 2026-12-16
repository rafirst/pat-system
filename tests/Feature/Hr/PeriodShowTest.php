<?php

namespace Tests\Feature\Hr;

use App\Domain\Pat\QuotaCalculator;
use App\Livewire\Hr\PeriodShow;
use App\Models\Period;
use App\Models\PeriodCriterion;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PeriodShowTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_period_details_do_not_allow_changing_or_removing_saved_criteria(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = $this->createDraftPeriod();

        Livewire::actingAs($hr)
            ->test(PeriodShow::class, ['period' => $period->id])
            ->assertSee('Kualitas Kerja')
            ->assertSee('Selalu dibulatkan ke atas (ceil)')
            ->assertDontSee('Simpan pengaturan')
            ->assertDontSee('Hapus kriteria');
    }

    public function test_period_details_show_ceiling_rounding_even_for_legacy_mode(): void
    {
        $hr = User::factory()->create([
            'role' => User::ROLE_HR,
            'is_active' => true,
        ]);
        $period = $this->createDraftPeriod();
        $period->update(['mode_pembulatan' => QuotaCalculator::NEAREST]);

        Livewire::actingAs($hr)
            ->test(PeriodShow::class, ['period' => $period->id])
            ->assertSee('Selalu dibulatkan ke atas (ceil)')
            ->assertDontSee('Pembulatan terdekat (0,5 ke atas)');
    }

    public function test_period_details_no_longer_show_period_actions(): void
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

        Livewire::actingAs($hr)
            ->test(PeriodShow::class, ['period' => $period->id])
            ->assertSee('Status:')
            ->assertDontSee('Buka periode')
            ->assertDontSee('Kirim pengingat')
            ->assertDontSee('Tutup periode')
            ->assertDontSee('Lihat hasil')
            ->assertDontSee('Lihat progres penilai')
            ->assertDontSee('Konfirmasi buka periode');
    }

    private function createDraftPeriod(): Period
    {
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

        return $period;
    }
}
