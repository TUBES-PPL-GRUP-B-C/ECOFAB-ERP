<?php

namespace Tests\Feature;

use App\Models\EcoPassport;
use App\Models\User;
use App\Models\WorkOrder;
use App\Services\EcoPassportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use SimpleSoftwareIO\QrCode\Generator;
use Tests\TestCase;

class EcoPassportPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->withoutVite();
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guest_and_sales_staff_cannot_list_or_create_passports(): void
    {
        $workOrder = $this->workOrder('completed');
        $payload = ['work_order_id' => $workOrder->id];

        $this->get(route('passport.index'))->assertRedirect(route('login'));
        $this->post(route('passport.store'), $payload)->assertRedirect(route('login'));

        $sales = User::factory()->create()->assignRole('penjualan');
        $this->actingAs($sales)->get(route('passport.index'))->assertForbidden();
        $this->post(route('passport.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('eco_passports', 0);
    }

    public function test_creating_a_passport_requires_both_existing_permissions(): void
    {
        $workOrder = $this->workOrder('completed');
        $passport = app(EcoPassportService::class)->createDraft($workOrder);
        $payload = ['work_order_id' => $workOrder->id];

        $viewer = User::factory()->create()->givePermissionTo('passport.view');
        $this->actingAs($viewer)->get(route('passport.index'))->assertOk()
            ->assertSee($passport->unique_code)
            ->assertDontSee('name="work_order_id"', false);
        $this->post(route('passport.store'), $payload)->assertForbidden();

        $creator = User::factory()->create()->givePermissionTo('passport.create');
        $this->actingAs($creator)->post(route('passport.store'), $payload)->assertForbidden();
        $this->assertDatabaseCount('eco_passports', 1);
    }

    public function test_production_staff_can_create_and_list_a_draft_from_a_completed_work_order(): void
    {
        $completed = $this->workOrder('completed');
        $unfinished = $this->workOrder('in_progress');
        $production = User::factory()->create()->assignRole('produksi');

        $this->actingAs($production)->get(route('passport.index'))->assertOk()
            ->assertSee($completed->wo_number)
            ->assertDontSee($unfinished->wo_number)
            ->assertSee('Belum ada Eco-Passport');

        $this->post(route('passport.store'), [
            'work_order_id' => $completed->id,
            'publication_status' => 'published',
            'unique_code' => 'CLIENT-CODE',
        ])->assertRedirect(route('passport.index'))
            ->assertSessionHas('success');

        $passport = EcoPassport::query()->sole();
        $this->assertSame($completed->id, $passport->work_order_id);
        $this->assertSame('draft', $passport->publication_status);
        $this->assertMatchesRegularExpression('/^ECO-PASS-[0-9A-F-]{36}$/', $passport->unique_code);
        $this->get(route('passport.index'))->assertOk()
            ->assertSee($passport->unique_code)
            ->assertSeeInOrder(['<td', $completed->wo_number, $completed->product_name, 'Draft'], false);
    }

    public function test_an_out_of_range_page_redirects_to_the_last_passport_page(): void
    {
        $viewer = User::factory()->create()->givePermissionTo('passport.view');
        $this->actingAs($viewer);

        $this->get(route('passport.index', ['page' => 99]))
            ->assertRedirect(route('passport.index'));
        $this->get(route('passport.index'))->assertOk()->assertSee('Belum ada Eco-Passport');

        $workOrder = $this->workOrder('completed');
        $service = app(EcoPassportService::class);
        $oldest = $service->createDraft($workOrder);
        for ($index = 0; $index < 10; $index++) {
            $service->createDraft($workOrder);
        }

        $lastPage = route('passport.index', ['page' => 2]);
        $this->get(route('passport.index', ['page' => 99]))->assertRedirect($lastPage);
        $this->get($lastPage)->assertOk()->assertSee($oldest->unique_code);
    }

    public function test_invalid_or_ineligible_work_orders_do_not_create_a_draft(): void
    {
        $unfinished = $this->workOrder('in_progress');
        $cancelled = $this->workOrder('cancelled');
        $production = User::factory()->create()->assignRole('produksi');
        $this->actingAs($production);

        foreach ([null, 'invalid', [$unfinished->id], 999999, $unfinished->id, $cancelled->id] as $id) {
            $this->from(route('passport.index'))->post(route('passport.store'), ['work_order_id' => $id])
                ->assertRedirect(route('passport.index'))
                ->assertSessionHasErrors('work_order_id');
        }

        $this->get(route('passport.index'))->assertOk()
            ->assertSee('Pilih Work Order yang sudah selesai.');
        $this->assertDatabaseCount('eco_passports', 0);
    }

    public function test_production_staff_can_publish_then_withdraw_a_passport(): void
    {
        $workOrder = $this->workOrder('completed');
        $passport = app(EcoPassportService::class)->createDraft($workOrder);
        $publish = route('passport.publish', $passport);
        $withdraw = route('passport.withdraw', $passport);
        $production = User::factory()->create()->assignRole('produksi');

        $this->actingAs($production)->get(route('passport.index'))->assertOk()
            ->assertSee($publish)->assertDontSee($withdraw);
        $this->post($publish, ['publication_status' => 'withdrawn'])->assertRedirect(route('passport.index'));
        $this->assertDatabaseHas('eco_passports', ['id' => $passport->id, 'publication_status' => 'published']);
        $this->get(route('passport.index'))->assertOk()
            ->assertSee('>Terbit</td>', false)->assertSee($withdraw)->assertDontSee($publish);

        $this->post($withdraw)->assertRedirect(route('passport.index'));
        $this->assertDatabaseHas('eco_passports', [
            'id' => $passport->id,
            'work_order_id' => $workOrder->id,
            'unique_code' => $passport->unique_code,
            'publication_status' => 'withdrawn',
        ]);
        $this->get(route('passport.index'))->assertOk()
            ->assertSee('>Ditarik</td>', false)->assertDontSee($publish)->assertDontSee($withdraw);
    }

    public function test_out_of_order_and_repeated_transitions_are_rejected(): void
    {
        $passport = app(EcoPassportService::class)->createDraft($this->workOrder('completed'));
        $publish = route('passport.publish', $passport);
        $withdraw = route('passport.withdraw', $passport);
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->post($withdraw)->assertConflict();
        $this->assertDatabaseHas('eco_passports', ['id' => $passport->id, 'publication_status' => 'draft']);
        $this->post($publish)->assertRedirect(route('passport.index'));
        $this->post($publish)->assertConflict();
        $this->assertDatabaseHas('eco_passports', ['id' => $passport->id, 'publication_status' => 'published']);
        $this->post($withdraw)->assertRedirect(route('passport.index'));
        $this->post($withdraw)->assertConflict();
        $this->post($publish)->assertConflict();
        $this->assertDatabaseHas('eco_passports', ['id' => $passport->id, 'publication_status' => 'withdrawn']);
        $this->post(route('passport.publish', $passport->id + 1))->assertNotFound();
    }

    public function test_both_transitions_require_view_and_publish_permissions(): void
    {
        $workOrder = $this->workOrder('completed');
        $service = app(EcoPassportService::class);
        $draft = $service->createDraft($workOrder);
        $published = $service->createDraft($workOrder);
        $service->publish($published);
        $publish = route('passport.publish', $draft);
        $withdraw = route('passport.withdraw', $published);

        $this->post($publish)->assertRedirect(route('login'));
        $this->post($withdraw)->assertRedirect(route('login'));

        $viewer = User::factory()->create()->givePermissionTo('passport.view', 'passport.create');
        $this->actingAs($viewer)->get(route('passport.index'))->assertOk()
            ->assertDontSee($publish)->assertDontSee($withdraw);
        $this->post($publish)->assertForbidden();
        $this->post($withdraw)->assertForbidden();

        $publisher = User::factory()->create()->givePermissionTo('passport.publish');
        $this->actingAs($publisher)->post($publish)->assertForbidden();
        $this->post($withdraw)->assertForbidden();
        $this->assertDatabaseHas('eco_passports', ['id' => $draft->id, 'publication_status' => 'draft']);
        $this->assertDatabaseHas('eco_passports', ['id' => $published->id, 'publication_status' => 'published']);
    }

    public function test_public_passport_route_still_serves_the_existing_scan_view(): void
    {
        $workOrder = $this->workOrder('completed');
        $passport = app(EcoPassportService::class)->createDraft($workOrder);

        $this->get(route('public.passport.show', ['kode' => $passport->unique_code]))
            ->assertOk()
            ->assertViewIs('public.passport_scan')
            ->assertDontSee($workOrder->product_name);
    }

    public function test_qr_svg_encodes_the_public_scan_route_for_the_stored_code(): void
    {
        $service = app(EcoPassportService::class);
        $passport = $service->createDraft($this->workOrder('completed'));
        $url = route('public.passport.show', ['kode' => $passport->unique_code]);
        $expected = (new Generator())->format('svg')->size(250)->generate($url);

        $svg = $service->generateQrCode($passport->unique_code);

        $this->assertStringContainsString('<svg', $svg);
        $this->assertSame((string) $expected, $svg);
    }

    public function test_staff_can_open_internal_detail_and_download_the_public_scan_qr(): void
    {
        $workOrder = $this->workOrder('completed');
        $service = app(EcoPassportService::class);
        $passport = $service->createDraft($workOrder);
        $detail = route('passport.show', $passport);
        $scan = route('public.passport.show', ['kode' => $passport->unique_code]);

        $this->get($detail)->assertRedirect(route('login'));
        $viewer = User::factory()->create()->givePermissionTo('passport.view');
        $this->actingAs($viewer)->get(route('passport.index'))->assertSee($detail);
        $this->get($detail)->assertOk()
            ->assertSee($workOrder->wo_number)
            ->assertSee($workOrder->product_name)
            ->assertSee($passport->unique_code)
            ->assertSee($scan)
            ->assertSee('data:image/svg+xml;base64,' . base64_encode($service->generateQrCode($passport->unique_code)))
            ->assertSee('download="' . $passport->unique_code . '.svg"', false)
            ->assertDontSee('Edit draft')
            ->assertDontSee('Hapus draft');
        $this->get(route('passport.show', $passport->id + 1))->assertNotFound();
    }

    public function test_staff_can_reassign_a_draft_to_another_completed_work_order_without_changing_its_code(): void
    {
        $original = $this->workOrder('completed');
        $next = $original->replicate();
        $next->wo_number = 'WO-PASSPORT-SECOND';
        $next->save();
        $incomplete = $this->workOrder('pending');
        $passport = app(EcoPassportService::class)->createDraft($original);
        $editor = User::factory()->create()->givePermissionTo('passport.view', 'passport.update');
        $edit = route('passport.edit', $passport);
        $update = route('passport.update', $passport);
        $detail = route('passport.show', $passport);

        $this->actingAs($editor)->get($edit)->assertOk()
            ->assertSee($next->wo_number)->assertDontSee($incomplete->wo_number);
        $this->from($edit)->put($update, ['work_order_id' => $incomplete->id])
            ->assertRedirect($edit)->assertSessionHasErrors('work_order_id');
        $this->assertSame($original->id, $passport->fresh()->work_order_id);
        $this->put($update, ['work_order_id' => [$next->id]])->assertSessionHasErrors('work_order_id');
        $this->get($edit)->assertOk();
        $this->put($update, ['work_order_id' => $next->id, 'unique_code' => 'FORGED', 'publication_status' => 'published'])
            ->assertRedirect($detail)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('eco_passports', [
            'id' => $passport->id,
            'work_order_id' => $next->id,
            'unique_code' => $passport->unique_code,
            'publication_status' => EcoPassport::STATUS_DRAFT,
        ]);
        $this->get($detail)->assertSee($next->wo_number);
    }

    public function test_edit_and_delete_require_their_own_permission_and_internal_view_access(): void
    {
        $workOrder = $this->workOrder('completed');
        $passport = app(EcoPassportService::class)->createDraft($workOrder);
        $edit = route('passport.edit', $passport);
        $update = route('passport.update', $passport);
        $destroy = route('passport.destroy', $passport);
        $payload = ['work_order_id' => $workOrder->id];

        $this->get($edit)->assertRedirect(route('login'));
        $this->put($update, $payload)->assertRedirect(route('login'));
        $this->delete($destroy)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create()->givePermissionTo('passport.update', 'passport.delete'));
        $this->get($edit)->assertForbidden();
        $this->put($update, $payload)->assertForbidden();
        $this->delete($destroy)->assertForbidden();
        $this->actingAs(User::factory()->create()->givePermissionTo('passport.view', 'passport.delete'));
        $this->get($edit)->assertForbidden();
        $this->put($update, $payload)->assertForbidden();
        $this->actingAs(User::factory()->create()->givePermissionTo('passport.view', 'passport.update'));
        $this->delete($destroy)->assertForbidden();
        $this->assertModelExists($passport);
    }

    public function test_staff_can_delete_a_draft_and_cannot_change_published_or_withdrawn_passports(): void
    {
        $workOrder = $this->workOrder('completed');
        $service = app(EcoPassportService::class);
        $draft = $service->createDraft($workOrder);
        $published = $service->createDraft($workOrder);
        $withdrawn = $service->createDraft($workOrder);
        $service->publish($published);
        $service->publish($withdrawn);
        $service->withdraw($withdrawn);
        $this->actingAs(User::factory()->create()->givePermissionTo('passport.view', 'passport.update', 'passport.delete'));

        $this->get(route('passport.show', $draft))->assertSee('Hapus draft');
        $this->delete(route('passport.destroy', $draft))->assertRedirect(route('passport.index'));
        $this->assertModelMissing($draft);
        $this->assertModelExists($workOrder);
        $this->get(route('passport.show', $draft))->assertNotFound();

        foreach ([$published, $withdrawn] as $passport) {
            $this->get(route('passport.show', $passport))->assertOk()
                ->assertDontSee('Edit draft')->assertDontSee('Hapus draft');
            $this->get(route('passport.edit', $passport))->assertConflict();
            $this->put(route('passport.update', $passport), ['work_order_id' => $workOrder->id])->assertConflict();
            $this->delete(route('passport.destroy', $passport))->assertConflict();
            $this->assertModelExists($passport);
        }
    }

    public function test_batch_picker_limits_results_and_can_find_older_completed_work_orders(): void
    {
        $older = $this->workOrder('completed');
        $passport = app(EcoPassportService::class)->createDraft($older);
        $unfinished = $this->workOrder('in_progress');
        $latest = null;
        for ($i = 1; $i <= 26; $i++) {
            $latest = WorkOrder::create([
                'wo_number' => 'WO-NEW-'.$i,
                'product_name' => 'Produk terbaru',
                'target_quantity' => '10.00',
                'status' => 'completed',
            ]);
        }

        $this->actingAs(User::factory()->create()->assignRole('produksi'));
        $this->get(route('passport.index'))->assertOk()
            ->assertViewHas('workOrders', fn ($items) => $items->count() === 25 && ! $items->contains($older));
        $this->get(route('passport.index', ['work_order_search' => $older->product_name]))->assertOk()
            ->assertViewHas('workOrders', fn ($items) => $items->modelKeys() === [$older->id]);
        $this->get(route('passport.index', ['work_order_search' => $unfinished->wo_number]))->assertOk()
            ->assertSee('Tidak ada Work Order selesai yang cocok.');
        $this->get(route('passport.edit', ['passport' => $passport, 'work_order_search' => $latest->wo_number]))->assertOk()
            ->assertViewHas('workOrders', fn ($items) => $items->modelKeys() === [$older->id, $latest->id])
            ->assertSee('value="'.$older->id.'" selected', false);
    }

    private function workOrder(string $status): WorkOrder
    {
        return WorkOrder::create([
            'wo_number' => 'WO-PASSPORT-'.strtoupper($status),
            'product_name' => 'Produk Uji Passport '.$status,
            'target_quantity' => '10.00',
            'status' => $status,
        ]);
    }
}
