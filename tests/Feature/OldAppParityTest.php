<?php

namespace Tests\Feature;

use App\Support\Dates;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Features ported from the client's previous mobile app: check-in, requisition fields, counters, terms. */
class OldAppParityTest extends TestCase
{
    private function selfie(): string
    {
        $png = UploadedFile::fake()->image('selfie.png', 40, 40);

        return $this->post('/api/v1/uploads', ['kind' => 'ATTENDANCE_PHOTO', 'file' => $png], ['Accept' => 'application/json'])
            ->assertOk()->json('data.id');
    }

    public function test_check_in_once_per_day_with_selfie_and_history(): void
    {
        Storage::fake('local');
        $this->actAs('pharmacist1');

        $this->getJson('/api/v1/checkins')->assertOk()
            ->assertJsonPath('meta.checkedInToday', false)->assertJsonPath('meta.today', Dates::today());

        $this->postJson('/api/v1/checkins', [])->assertStatus(422);
        $this->postJson('/api/v1/checkins', ['photoId' => $this->selfie(), 'latitude' => 18.7, 'longitude' => null])->assertStatus(422);

        $res = $this->postJson('/api/v1/checkins', ['photoId' => $this->selfie(), 'latitude' => 18.735, 'longitude' => 73.675])
            ->assertCreated()->assertJsonPath('data.date', Dates::today())->assertJsonPath('data.latitude', 18.735);
        $this->assertNotNull($res->json('data.photo.url'));

        $this->postJson('/api/v1/checkins', ['photoId' => $this->selfie()])->assertStatus(409)->assertJsonPath('error.code', 'CONFLICT');

        $this->getJson('/api/v1/checkins')->assertOk()->assertJsonPath('meta.checkedInToday', true)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $res->json('data.id'));

        // History is personal: another user sees none of it.
        $this->actAs('doctor1');
        $this->getJson('/api/v1/checkins')->assertOk()->assertJsonCount(0, 'data')->assertJsonPath('meta.checkedInToday', false);
    }

    public function test_check_in_rejects_a_photo_uploaded_by_someone_else(): void
    {
        Storage::fake('local');
        $this->actAs('counsellor1');
        $other = $this->selfie();

        $this->actAs('doctor1');
        $this->postJson('/api/v1/checkins', ['photoId' => $other])->assertStatus(422)
            ->assertJsonPath('error.details.0.field', 'photoId');
    }

    public function test_requisition_lines_carry_dosage_and_allow_an_unlisted_medicine(): void
    {
        $this->actAs('pharmacist1');

        $res = $this->postJson('/api/v1/medicine-requests', ['items' => [
            ['medicineId' => '1', 'dosageForm' => 'TAB', 'dosageMg' => 500, 'quantity' => 10],
            ['medicineName' => 'Zinc Sulphate', 'dosageForm' => 'SYRUP', 'dosageMg' => 20.5, 'quantity' => 4],
        ]])->assertOk();

        $res->assertJsonPath('data.items.0.medicineId', '1')->assertJsonPath('data.items.0.dosageForm', 'TAB')
            ->assertJsonPath('data.items.0.dosageMg', 500)
            ->assertJsonPath('data.items.1.medicineId', null)->assertJsonPath('data.items.1.medicineName', 'Zinc Sulphate')
            ->assertJsonPath('data.items.1.dosageMg', 20.5);
        $this->assertSame(2, $res->json('data.itemCount'));
    }

    public function test_requisition_validation(): void
    {
        $this->actAs('pharmacist1');
        $line = ['dosageForm' => 'TAB', 'dosageMg' => 500, 'quantity' => 10];

        // Neither or both of medicineId / medicineName.
        $this->postJson('/api/v1/medicine-requests', ['items' => [$line]])->assertStatus(422);
        $this->postJson('/api/v1/medicine-requests', ['items' => [$line + ['medicineId' => '1', 'medicineName' => 'X Y']]])->assertStatus(422);
        // Dosage form must be a known value, dosage is required.
        $this->postJson('/api/v1/medicine-requests', ['items' => [['medicineId' => '1', 'dosageForm' => 'PILL', 'dosageMg' => 1, 'quantity' => 1]]])->assertStatus(422);
        $this->postJson('/api/v1/medicine-requests', ['items' => [['medicineId' => '1', 'dosageForm' => 'TAB', 'quantity' => 1]]])->assertStatus(422);
        // The same medicine + form + strength twice is a duplicate; another strength is not.
        $this->postJson('/api/v1/medicine-requests', ['items' => [$line + ['medicineId' => '1'], $line + ['medicineId' => '1']]])
            ->assertStatus(422)->assertJsonPath('error.details.0.field', 'items');
        $this->postJson('/api/v1/medicine-requests', ['items' => [$line + ['medicineId' => '1'], ['medicineId' => '1', 'dosageForm' => 'TAB', 'dosageMg' => 250, 'quantity' => 2]]])
            ->assertOk();
        $this->postJson('/api/v1/medicine-requests', ['items' => [$line + ['medicineName' => 'Zinc'], $line + ['medicineName' => ' zinc ']]])
            ->assertStatus(422);
    }

    public function test_home_counters_for_each_role(): void
    {
        $this->actAs('pharmacist1');
        $p = $this->getJson('/api/v1/home/summary')->assertOk()->json('data');
        $this->assertSame('PHARMACIST', $p['role']);
        foreach (['pendingDelivery', 'delivered', 'dispensedToday', 'dispensedPast7Days'] as $k) {
            $this->assertIsInt($p[$k], $k);
        }
        $this->assertLessThanOrEqual($p['dispensedPast7Days'], $p['dispensedToday']);

        $this->actAs('doctor1');
        $d = $this->getJson('/api/v1/home/summary')->assertOk()->json('data');
        $this->assertIsInt($d['completedToday']);
        $this->assertLessThanOrEqual($d['completedPast7Days'], $d['completedToday']);

        $this->actAs('counsellor1');
        $c = $this->getJson('/api/v1/home/summary')->assertOk()->json('data');
        $this->assertIsInt($c['registeredToday']);
        $this->assertIsInt($c['completedToday']);
        $this->assertLessThanOrEqual($c['registeredPast7Days'], $c['registeredToday']);
    }

    public function test_a_delivery_today_moves_the_pharmacist_counters(): void
    {
        $this->actAs('pharmacist1');
        $before = $this->getJson('/api/v1/home/summary')->json('data');
        $caseId = $this->getJson('/api/v1/dispensing?status=PENDING')->assertOk()->json('data.0.caseId');
        $this->assertNotNull($caseId, 'seed has a pending delivery in pharmacist1 scope');

        $this->postJson("/api/v1/dispensing/{$caseId}/deliver")->assertOk();

        $after = $this->getJson('/api/v1/home/summary')->json('data');
        $this->assertSame($before['dispensedToday'] + 1, $after['dispensedToday']);
        $this->assertSame($before['dispensedPast7Days'] + 1, $after['dispensedPast7Days']);
        $this->assertSame($before['pendingDelivery'] - 1, $after['pendingDelivery']);
    }

    public function test_dispensing_rows_include_the_diagnosis(): void
    {
        $this->actAs('pharmacist1');
        $row = $this->getJson('/api/v1/dispensing?status=PENDING')->assertOk()->json('data.0');
        $this->assertArrayHasKey('diagnosis', $row);
    }

    public function test_terms_acceptance_is_recorded_once_and_shown_in_me(): void
    {
        $user = $this->actAs('counsellor1');
        DB::table('users')->where('id', $user->id)->update(['terms_accepted_at' => null]);
        $user->refresh();

        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.termsAcceptedAt', null);

        $first = $this->postJson('/api/v1/auth/terms')->assertOk()->json('data.termsAcceptedAt');
        $this->assertNotNull($first);
        $user->refresh();
        $this->assertSame($first, $this->postJson('/api/v1/auth/terms')->assertOk()->json('data.termsAcceptedAt'));
        $this->getJson('/api/v1/auth/me')->assertOk()->assertJsonPath('data.user.termsAcceptedAt', $first);
    }

    public function test_booking_stores_advance_details_and_marks_pregnancy(): void
    {
        $this->actAs('counsellor1');
        $villageId = (string) DB::table('staff_village_access')->where('staff_id', $this->staffId('counsellor1'))->value('village_id')
            ?: (string) DB::table('villages')->value('id');
        $blockId = (string) DB::table('villages')->where('id', $villageId)->value('block_id');
        $body = fn (array $patient, ?array $pregnancy) => [
            'patient' => $patient + ['name' => 'Asha Test', 'ageYears' => 26, 'contactNo' => '9876501234',
                'blockId' => $blockId, 'villageId' => $villageId],
            'appointmentDate' => Dates::today(), 'feeType' => 'FREE', 'pregnancy' => $pregnancy,
        ];

        $res = $this->postJson('/api/v1/appointments', $body(['gender' => 'FEMALE', 'heightCm' => 155.5, 'weightKg' => 52,
            'bloodGroup' => 'B+', 'category' => 'OBC', 'isPwd' => false, 'pinCode' => '410507', 'address' => ' Near temple ',
            'nationalId' => '123456789012'], ['trimester' => 'SECOND']))->assertOk();
        $pid = (int) $res->json('data.patientId');
        $p = DB::table('patients')->find($pid);
        $this->assertSame('B+', $p->blood_group);
        $this->assertSame('410507', $p->pin_code);
        $this->assertSame('Near temple', $p->address);
        $this->assertSame('9012', $p->national_id_last4);
        $this->assertSame('SECOND', DB::table('pregnant_records')->where('patient_id', $pid)->value('trimester'));

        // Male patient cannot be marked pregnant; pregnancy needs a trimester; bad PIN rejected.
        $this->postJson('/api/v1/appointments', $body(['gender' => 'MALE', 'contactNo' => '9876501235'], ['trimester' => 'FIRST']))
            ->assertStatus(422)->assertJsonPath('error.details.0.field', 'pregnancy');
        $this->postJson('/api/v1/appointments', $body(['gender' => 'FEMALE'], ['lmpDate' => null]))->assertStatus(422);
        $this->postJson('/api/v1/appointments', $body(['gender' => 'FEMALE', 'pinCode' => '12'], null))->assertStatus(422);
    }

    public function test_camp_activity_has_venue_and_a_chosen_date(): void
    {
        Storage::fake('local');
        $this->actAs('counsellor1');
        $villageId = (string) DB::table('staff_village_access')->where('staff_id', $this->staffId('counsellor1'))->value('village_id')
            ?: (string) DB::table('villages')->value('id');
        $photo = $this->post('/api/v1/uploads', ['kind' => 'ACTIVITY_PHOTO', 'file' => UploadedFile::fake()->image('c.png', 30, 30)],
            ['Accept' => 'application/json'])->json('data.id');
        $day = Dates::addDays(Dates::today(), -2);
        $base = ['type' => 'HEALTH_EDUCATION', 'villageId' => $villageId, 'topic' => 'Anaemia camp', 'totalMale' => 4,
            'totalFemale' => 9, 'photoIds' => [$photo], 'status' => 'DRAFT'];

        $res = $this->postJson('/api/v1/activities', $base + ['venue' => 'School hall', 'activityDate' => $day])->assertOk();
        $res->assertJsonPath('data.venue', 'School hall')->assertJsonPath('data.activityDate', $day);

        $this->patchJson('/api/v1/activities/'.$res->json('data.id'), ['venue' => 'Gram panchayat'])->assertOk()
            ->assertJsonPath('data.venue', 'Gram panchayat');
        $this->postJson('/api/v1/activities', $base + ['activityDate' => Dates::addDays(Dates::today(), 1)])->assertStatus(422);
    }
}
