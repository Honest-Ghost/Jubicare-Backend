<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Scope isolation, idempotent mutations, CSV rules, national id exposure, uploads (onboarding §5). */
class DomainRulesTest extends TestCase
{
    public function test_doctor_cannot_see_another_doctors_case(): void
    {
        $caseId = DB::table('appointments')->where('doctor_id', $this->staffId('doctor1'))->value('id');

        $this->actAs('doctor1');
        $this->getJson("/api/v1/cases/{$caseId}")->assertOk()->assertJsonPath('data.id', (string) $caseId);

        $this->actAs('doctor2');
        $this->getJson("/api/v1/cases/{$caseId}")->assertStatus(404)->assertJsonPath('error.code', 'NOT_FOUND');
    }

    public function test_counsellor_cannot_see_a_patient_outside_their_scope(): void
    {
        $this->actAs('counsellor1');
        $patientId = $this->getJson('/api/v1/patients?pageSize=1')->assertOk()->json('data.0.id');
        $this->getJson("/api/v1/patients/{$patientId}")->assertOk();

        $this->actAs('counsellor2');
        $this->getJson("/api/v1/patients/{$patientId}")->assertStatus(404);
        $ids = collect($this->getJson('/api/v1/patients?pageSize=100')->json('data'))->pluck('id');
        $this->assertNotContains($patientId, $ids);
    }

    public function test_case_submit_is_idempotent(): void
    {
        $caseId = DB::table('appointments')->where('doctor_id', $this->staffId('doctor1'))->where('case_status', 'PENDING')->value('id');
        $body = [
            'vitals' => ['bpLow' => 80, 'bpHigh' => 120],
            'diseaseIds' => ['1'],
            'prescription' => [['medicineId' => '1', 'quantity' => 2]],
            'doctorRemarks' => 'Rest and fluids',
        ];

        $this->actAs('doctor1');
        $this->postJson("/api/v1/cases/{$caseId}/submit", $body)->assertOk()
            ->assertJsonPath('data.caseStatus', 'ATTENDED');
        $this->postJson("/api/v1/cases/{$caseId}/submit", $body)->assertStatus(409)->assertJsonPath('error.code', 'INVALID_STATE');

        $this->assertSame(1, DB::table('prescription_items')->where('appointment_id', $caseId)->count());
        $this->assertSame('PENDING', DB::table('appointments')->where('id', $caseId)->value('delivery_status'));
    }

    public function test_doctor_cannot_submit_a_case_assigned_to_someone_else(): void
    {
        $caseId = DB::table('appointments')->where('doctor_id', $this->staffId('doctor2'))->where('case_status', 'PENDING')->value('id');

        $this->actAs('doctor1');
        $this->postJson("/api/v1/cases/{$caseId}/submit", [
            'diseaseIds' => ['1'], 'prescription' => [], 'noMedicineConfirmed' => true,
        ])->assertStatus(404);
    }

    public function test_delivery_is_idempotent_and_decrements_stock_once(): void
    {
        $pharmacist = $this->staffId('pharmacist1');
        $this->actAs('pharmacist1');
        $caseId = $this->getJson('/api/v1/dispensing?status=PENDING&pageSize=1')->assertOk()->json('data.0.caseId');
        $lines = DB::table('prescription_items')->where('appointment_id', $caseId)->get();
        $this->assertNotEmpty($lines);
        $stock = fn () => DB::table('medicine_stock')->where('pharmacist_id', $pharmacist)->pluck('quantity', 'medicine_id');
        $before = $stock();

        $this->postJson("/api/v1/dispensing/{$caseId}/deliver")->assertOk()->assertJsonPath('data.deliveryStatus', 'DELIVERED');
        $after = $stock();
        $this->postJson("/api/v1/dispensing/{$caseId}/deliver")->assertStatus(409)->assertJsonPath('error.code', 'INVALID_STATE');

        foreach ($lines as $line) {
            $expected = max(0, (int) ($before[$line->medicine_id] ?? 0) - (int) $line->quantity);
            $this->assertSame($expected, (int) ($after[$line->medicine_id] ?? 0));
        }
        $this->assertEquals($after, $stock(), 'second delivery must not touch stock');
    }

    public function test_medicine_request_flow_writes_history_and_is_one_step(): void
    {
        $this->actAs('pharmacist1');
        $id = $this->postJson('/api/v1/medicine-requests', ['items' => [['medicineId' => '1', 'dosageForm' => 'TAB', 'dosageMg' => 500, 'quantity' => 5]]])
            ->assertOk()->assertJsonPath('data.status', 'REQUESTED')->json('data.id');
        $this->postJson("/api/v1/medicine-requests/{$id}/transition", ['to' => 'DELIVERED'])->assertStatus(409);
        $this->postJson("/api/v1/medicine-requests/{$id}/transition", ['to' => 'DISPATCHED'])->assertStatus(403);

        $this->actAs('admin');
        $this->postJson("/api/v1/medicine-requests/{$id}/transition", ['to' => 'DISPATCHED'])->assertOk();
        $this->postJson("/api/v1/medicine-requests/{$id}/transition", ['to' => 'DISPATCHED'])->assertStatus(409);

        $this->actAs('pharmacist1');
        $res = $this->postJson("/api/v1/medicine-requests/{$id}/transition", ['to' => 'DELIVERED'])->assertOk();
        $this->assertCount(3, $res->json('data.history'));

        $this->actAs('pharmacist2');
        $this->getJson("/api/v1/medicine-requests/{$id}")->assertStatus(404);

        $this->actAs('admin');
        $list = $this->getJson('/api/v1/medicine-requests')->assertOk();
        $this->assertSame(['requested', 'dispatched', 'delivered'], array_keys($list->json('meta.counts')));
    }

    public function test_csv_export_has_bom_header_and_formula_escaping(): void
    {
        $this->actAs('admin');
        $this->postJson('/api/v1/master/diseases', ['name' => '=HYPERLINK("http://evil")'])->assertOk();

        $res = $this->get('/api/v1/master/diseases?format=csv&pageSize=1')->assertOk();
        $csv = $res->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringStartsWith('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('attachment; filename=diseases-', $res->headers->get('Content-Disposition'));
        $lines = explode("\r\n", substr($csv, 3));
        $this->assertSame('ID,Name,Block Name,District Name,State Name', $lines[0]);
        $this->assertStringContainsString('"\'=HYPERLINK(""http://evil"")"', $csv);
        $this->assertGreaterThan(2, count($lines), 'CSV ignores pagination and returns the full list');
    }

    public function test_csv_exports_respond_on_every_listed_endpoint(): void
    {
        $this->actAs('admin');
        foreach (['patients', 'reports/patients', 'staff/doctors', 'master/villages', 'activities', 'pregnant-women', 'medicine-requests'] as $path) {
            $res = $this->get("/api/v1/{$path}?format=csv")->assertOk();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $res->streamedContent(), $path);
        }
    }

    public function test_national_id_is_only_exposed_by_the_patient_report(): void
    {
        $this->actAs('admin');
        $withId = DB::table('patients')->whereNotNull('national_id_enc')->value('id');
        $this->assertNotNull($withId, 'seed has encrypted national ids');

        foreach (['/api/v1/patients?pageSize=100', "/api/v1/patients/{$withId}", "/api/v1/patients/{$withId}/opd-card"] as $url) {
            $this->assertStringNotContainsString('nationalId', $this->getJson($url)->assertOk()->getContent(), $url);
        }
        $report = collect($this->getJson('/api/v1/reports/patients?pageSize=100')->assertOk()->json('data'));
        $this->assertTrue($report->contains(fn ($r) => preg_match('/^\d{12}$/', (string) ($r['nationalId'] ?? ''))));
    }

    public function test_unknown_body_fields_are_rejected(): void
    {
        $this->actAs('pharmacist1');
        $this->putJson('/api/v1/stock/1', ['quantity' => 5, 'pharmacistId' => '99'])
            ->assertStatus(422)->assertJsonPath('error.details.0.field', 'pharmacistId');
    }

    public function test_list_meta_and_page_size_cap(): void
    {
        $this->actAs('admin');
        $this->getJson('/api/v1/patients?pageSize=2&page=2')->assertOk()
            ->assertJsonPath('meta.page', 2)->assertJsonPath('meta.pageSize', 2)->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/patients?pageSize=101')->assertStatus(422);
    }

    public function test_upload_accepts_real_images_only_and_files_are_partner_checked(): void
    {
        Storage::fake('local');
        $this->actAs('counsellor1');

        $png = UploadedFile::fake()->image('photo.png', 40, 40);
        $id = $this->post('/api/v1/uploads', ['kind' => 'ACTIVITY_PHOTO', 'file' => $png], ['Accept' => 'application/json'])
            ->assertOk()->json('data.id');

        $fake = UploadedFile::fake()->createWithContent('x.png', '<?php echo 1;');
        $this->post('/api/v1/uploads', ['kind' => 'ACTIVITY_PHOTO', 'file' => $fake], ['Accept' => 'application/json'])
            ->assertStatus(422);

        $file = $this->get("/api/v1/files/{$id}")->assertOk();
        $this->assertSame('image/png', $file->headers->get('Content-Type'));
        $this->assertSame('inline', $file->headers->get('Content-Disposition'));
        $this->assertSame('nosniff', $file->headers->get('X-Content-Type-Options'));

        DB::table('attachments')->where('id', $id)->update(['partner_id' => DB::table('partners')->insertGetId([
            'name' => 'Other', 'short_name' => 'O', 'legal_name' => 'Other',
        ])]);
        $this->get("/api/v1/files/{$id}")->assertStatus(404);
    }
}
