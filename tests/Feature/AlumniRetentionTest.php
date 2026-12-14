<?php

namespace Tests\Feature;

use App\Enums\BatchStatus;
use App\Enums\EnrollmentStatus;
use App\Enums\GraduationStatus;
use App\Models\Batch;
use App\Models\Enrollment;
use App\Models\Participant;
use App\Models\RetentionPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsCertificateData;
use Tests\TestCase;

class AlumniRetentionTest extends TestCase
{
    use BuildsCertificateData, RefreshDatabase;

    public function test_scheduler_places_alumni_older_than_policy_in_static_archive(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'cold_storage',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $participant = Participant::findOrFail($certificate->enrollment->participant_id);
        $this->assertNotNull($participant->archived_at);
        $this->assertSame('cold', $participant->storage_tier);
    }

    public function test_participant_who_withdrew_is_archived_after_retention(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->update([
            'status_pendaftaran' => EnrollmentStatus::MengundurkanDiri,
            'status_kelulusan' => GraduationStatus::BelumDinilai,
        ]);
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'cold_storage',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $participant = Participant::findOrFail($certificate->enrollment->participant_id);
        $this->assertNotNull($participant->archived_at);
        $this->assertSame('cold', $participant->storage_tier);
    }

    public function test_cancelled_participant_is_archived_after_retention(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->update([
            'status_pendaftaran' => EnrollmentStatus::Dibatalkan,
            'status_kelulusan' => GraduationStatus::BelumDinilai,
        ]);
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'arsipkan',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $this->assertNotNull(Participant::findOrFail($certificate->enrollment->participant_id)->archived_at);
    }

    public function test_participant_who_failed_is_treated_as_usual_and_not_archived(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->update([
            'status_pendaftaran' => EnrollmentStatus::Selesai,
            'status_kelulusan' => GraduationStatus::TidakLulus,
        ]);
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'cold_storage',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $this->assertNull(Participant::findOrFail($certificate->enrollment->participant_id)->archived_at);
    }

    public function test_participant_with_active_enrollment_is_not_archived(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);

        $activeBatch = Batch::create([
            'program_id' => $certificate->enrollment->batch->program_id,
            'kode_batch' => '2026-02',
            'nama' => 'Angkatan Berjalan',
            'tahun' => 2026,
            'status' => BatchStatus::Berjalan,
        ]);

        Enrollment::create([
            'participant_id' => $certificate->enrollment->participant_id,
            'batch_id' => $activeBatch->id,
            'status_pendaftaran' => EnrollmentStatus::Aktif,
            'status_kelulusan' => GraduationStatus::BelumDinilai,
            'tanggal_daftar' => now()->toDateString(),
        ]);

        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'cold_storage',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $this->assertNull(Participant::findOrFail($certificate->enrollment->participant_id)->archived_at);
    }

    public function test_soft_deleted_alumni_can_be_restored_by_an_admin(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'hapus_lembut',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $participant = Participant::withTrashed()->findOrFail($certificate->enrollment->participant_id);
        $this->assertTrue($participant->trashed());

        $this->actingAs(User::factory()->admin()->create())
            ->post("/admin/retention/participants/{$participant->id}/restore")
            ->assertRedirect('/admin/retention');

        $participant->refresh();
        $this->assertFalse($participant->trashed());
        $this->assertNull($participant->archived_at);
        $this->assertSame('hot', $participant->storage_tier);
    }

    public function test_retention_settings_are_admin_only(): void
    {
        $this->get('/admin/retention')->assertRedirect('/login');

        $this->actingAs(User::factory()->create())
            ->get('/admin/retention')
            ->assertForbidden();
    }

    public function test_default_five_year_retention_does_not_archive_at_exactly_five_years(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(5)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'cold_storage',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $this->assertNull(Participant::findOrFail($certificate->enrollment->participant_id)->archived_at);
    }

    public function test_admin_can_create_an_active_policy_and_replaces_the_previous_active_policy(): void
    {
        $admin = User::factory()->admin()->create();
        $defaultPolicy = RetentionPolicy::query()->where('entity_type', 'participants')->firstOrFail();

        $this->actingAs($admin)
            ->post('/admin/retention', [
                'nama' => 'Arsip Dinamis 7 Tahun',
                'retention_years' => 7,
                'action' => 'arsipkan',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/retention');

        $this->assertDatabaseHas('retention_policies', [
            'nama' => 'Arsip Dinamis 7 Tahun',
            'action' => 'arsipkan',
            'retention_years' => 7,
            'is_active' => 1,
            'created_by' => $admin->id,
        ]);
        $this->assertFalse($defaultPolicy->fresh()->is_active);
    }

    public function test_retention_actions_are_recorded_in_audit_log(): void
    {
        $certificate = $this->createCertificateData();
        $certificate->enrollment->batch->update([
            'tanggal_selesai' => now()->subYears(6)->toDateString(),
        ]);
        RetentionPolicy::query()->where('entity_type', 'participants')->update([
            'retention_years' => 5,
            'action' => 'cold_storage',
            'is_active' => true,
        ]);

        $this->artisan('retention:archive-alumni')->assertExitCode(0);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'RETENTION_ARCHIVE',
            'entity_type' => RetentionPolicy::class,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->post('/admin/retention', [
                'nama' => 'Kebijakan Audit',
                'retention_years' => 3,
                'action' => 'arsipkan',
                'is_active' => '1',
            ])
            ->assertRedirect('/admin/retention');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'CREATE_RETENTION_POLICY',
        ]);
    }
}
