<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\EmployeeFaceEmbedding;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FaceEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.vision.url', 'http://vision.test');
        config()->set('services.vision.key', 'secret-key');
    }

    public function test_halaman_pendaftaran_wajah_dapat_diakses(): void
    {
        [$user, $employee] = $this->employee();
        $user->forceFill(['role' => 'hr'])->save();

        $this->actingAs($user)
            ->get(route('admin.employees.face.create', $employee))
            ->assertOk()
            ->assertSee($employee->full_name);
    }

    public function test_pendaftaran_wajah_menyimpan_embedding_aktif(): void
    {
        [$user, $employee] = $this->employee();
        $user->forceFill(['role' => 'hr'])->save();

        Http::fake([
            'vision.test/*' => Http::response([
                'embedding' => [0.1, 0.2, 0.3],
                'dimensions' => 3,
                'model_version' => 'buffalo_l',
                'quality_score' => 0.91,
            ]),
        ]);

        $response = $this->actingAs($user)->post(
            route('admin.employees.face.store', $employee),
            ['photo' => UploadedFile::fake()->image('face.jpg')],
        );

        $response->assertRedirect(route('admin.employees.index'));
        $response->assertSessionHasNoErrors();

        $embedding = $employee->faceEmbeddings()->firstOrFail();

        $this->assertTrue($embedding->is_active);
        $this->assertSame([0.1, 0.2, 0.3], $embedding->embedding);
        $this->assertSame('buffalo_l', $embedding->model_version);
    }

    public function test_pendaftaran_ulang_menonaktifkan_embedding_lama(): void
    {
        [$user, $employee] = $this->employee();
        $user->forceFill(['role' => 'hr'])->save();

        $old = EmployeeFaceEmbedding::query()->create([
            'employee_id' => $employee->id,
            'embedding' => [0.9, 0.9, 0.9],
            'is_active' => true,
        ]);

        Http::fake([
            'vision.test/*' => Http::response([
                'embedding' => [0.1, 0.2, 0.3],
                'dimensions' => 3,
                'model_version' => 'buffalo_l',
            ]),
        ]);

        $this->actingAs($user)->post(
            route('admin.employees.face.store', $employee),
            ['photo' => UploadedFile::fake()->image('face.jpg')],
        )->assertSessionHasNoErrors();

        $this->assertFalse($old->refresh()->is_active);
        $this->assertSame(1, $employee->faceEmbeddings()->where('is_active', true)->count());
    }

    public function test_error_vision_api_ditampilkan_sebagai_validasi(): void
    {
        [$user, $employee] = $this->employee();
        $user->forceFill(['role' => 'hr'])->save();

        Http::fake([
            'vision.test/*' => Http::response(['detail' => 'model unavailable'], 503),
        ]);

        $this->actingAs($user)->post(
            route('admin.employees.face.store', $employee),
            ['photo' => UploadedFile::fake()->image('face.jpg')],
        )->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('employee_face_embeddings', 0);
    }

    /**
     * @return array{0: User, 1: Employee}
     */
    private function employee(): array
    {
        $user = User::factory()->create();

        $employee = Employee::query()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-0002',
            'full_name' => 'Siti Aminah',
            'department' => 'HR',
            'status' => 'active',
        ]);

        return [$user, $employee];
    }
}
