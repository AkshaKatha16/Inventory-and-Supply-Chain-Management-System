<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\SupplierDocument;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SupplierDocumentsTest extends TestCase
{
    use RefreshDatabase;

    private function makeSupplier(string $company): array
    {
        $user = User::factory()->create(['role' => UserRole::Supplier]);
        $supplier = Supplier::query()->create([
            'user_id' => $user->id,
            'company_name' => $company,
            'contact_name' => $user->name,
            'email' => $user->email,
        ]);

        return [$user, $supplier];
    }

    private function makeOrder(Supplier $supplier, string $number): PurchaseOrder
    {
        $warehouse = Warehouse::query()->firstOrCreate(
            ['code' => 'WH-T-01'],
            ['name' => 'Test Warehouse', 'address' => 'x', 'city' => 'Dhaka', 'capacity' => 100]
        );

        return PurchaseOrder::query()->create([
            'po_number' => $number,
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'created_by' => User::factory()->create(['role' => UserRole::WarehouseManager])->id,
            'status' => PurchaseOrder::STATUS_ISSUED,
            'ordered_at' => now(),
            'expected_at' => now()->addDays(3),
        ]);
    }

    public function test_supplier_can_upload_and_download_own_document(): void
    {
        Storage::fake('local');
        [$user, $supplier] = $this->makeSupplier('Supplier Alpha');
        $order = $this->makeOrder($supplier, 'PO-1000');

        $this->actingAs($user)
            ->post(route('supplier.documents.store'), [
                'document_type' => 'invoice',
                'purchase_order_id' => $order->id,
                'document' => UploadedFile::fake()->create('invoice-1000.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('supplier.documents'));

        $document = SupplierDocument::query()->firstOrFail();
        $this->assertSame($supplier->id, $document->supplier_id);
        $this->assertSame($order->id, $document->purchase_order_id);
        Storage::disk('local')->assertExists($document->file_path);

        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'supplier_document.uploaded']);

        $this->actingAs($user)
            ->get(route('supplier.documents'))
            ->assertOk()
            ->assertSee('invoice-1000.pdf')
            ->assertSee('PO-1000');

        $this->actingAs($user)
            ->get(route('supplier.documents.download', $document))
            ->assertOk()
            ->assertDownload('invoice-1000.pdf');

        $this->assertDatabaseHas('activity_logs', ['user_id' => $user->id, 'action' => 'supplier_document.downloaded']);
    }

    public function test_supplier_cannot_access_other_suppliers_documents_or_orders(): void
    {
        Storage::fake('local');
        [$userA, $supplierA] = $this->makeSupplier('Supplier Alpha');
        [$userB, $supplierB] = $this->makeSupplier('Supplier Beta');
        $orderB = $this->makeOrder($supplierB, 'PO-2000');

        $path = UploadedFile::fake()->create('beta-secret.pdf', 10, 'application/pdf')->store('supplier-documents/'.$supplierB->id, 'local');
        $documentB = SupplierDocument::query()->create([
            'supplier_id' => $supplierB->id,
            'uploaded_by' => $userB->id,
            'document_type' => 'compliance',
            'original_name' => 'beta-secret.pdf',
            'file_path' => $path,
        ]);

        $this->actingAs($userA)
            ->get(route('supplier.documents'))
            ->assertOk()
            ->assertDontSee('beta-secret.pdf');

        $this->actingAs($userA)
            ->get(route('supplier.documents.download', $documentB))
            ->assertForbidden();

        $this->actingAs($userA)
            ->post(route('supplier.documents.store'), [
                'document_type' => 'invoice',
                'purchase_order_id' => $orderB->id,
                'document' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'),
            ])
            ->assertForbidden();
    }

    public function test_upload_validates_type_and_file(): void
    {
        Storage::fake('local');
        [$user] = $this->makeSupplier('Supplier Alpha');

        $this->actingAs($user)
            ->post(route('supplier.documents.store'), [
                'document_type' => 'nonsense',
                'document' => UploadedFile::fake()->create('script.exe', 10),
            ])
            ->assertSessionHasErrors(['document_type', 'document']);

        $staff = User::factory()->create(['role' => UserRole::WarehouseStaff]);
        $this->actingAs($staff)->get(route('supplier.documents'))->assertForbidden();
    }
}
