<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Employee;
use App\Models\License;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MilestoneTwoFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_license_can_be_created_with_valid_data(): void
    {
        $vendor = Vendor::factory()->create();

        $response = $this->post(route('licenses.store'), [
            'vendor_id' => $vendor->id,
            'software_name' => 'PhpStorm Pro',
            'license_key' => 'PHPS-2026-0001',
            'license_type' => 'Subscription',
            'category' => 'Development',
            'total_seats' => 5,
            'cost_per_seat' => 99.50,
            'currency' => 'USD',
            'billing_cycle' => 'annually',
            'purchase_date' => '2026-11-01',
            'expiration_date' => '2027-11-01',
            'status' => 'active',
            'notes' => 'Engineering team subscription.',
        ]);

        $license = License::where('software_name', 'PhpStorm Pro')->first();

        $response->assertRedirect(route('licenses.show', $license));
        $this->assertModelExists($license);
        $this->assertSame(5, $license->total_seats);
    }

    public function test_license_seats_cannot_be_reduced_below_active_assignments(): void
    {
        $license = License::factory()->create(['total_seats' => 2]);
        Assignment::factory()->count(2)->create([
            'license_id' => $license->id,
            'status' => 'active',
        ]);

        $response = $this->from(route('licenses.edit', $license))->put(route('licenses.update', $license), [
            'vendor_id' => $license->vendor_id,
            'software_name' => $license->software_name,
            'license_key' => $license->license_key,
            'license_type' => $license->license_type,
            'category' => $license->category,
            'total_seats' => 1,
            'cost_per_seat' => $license->cost_per_seat,
            'currency' => $license->currency,
            'billing_cycle' => $license->billing_cycle,
            'purchase_date' => $license->purchase_date->format('Y-m-d'),
            'expiration_date' => $license->expiration_date?->format('Y-m-d'),
            'status' => $license->status,
            'notes' => $license->notes,
        ]);

        $response->assertRedirect(route('licenses.edit', $license));
        $response->assertSessionHasErrors('total_seats');
        $this->assertSame(2, $license->fresh()->total_seats);
    }

    public function test_assignment_requires_device_information(): void
    {
        $license = License::factory()->create(['total_seats' => 1]);
        $employee = Employee::factory()->create();

        $response = $this->post(route('assignments.store'), [
            'license_id' => $license->id,
            'employee_id' => $employee->id,
            'assigned_date' => '2026-11-24',
            'device_info' => '',
            'notes' => '',
        ]);

        $response->assertSessionHasErrors('device_info');
        $this->assertDatabaseMissing('assignments', [
            'license_id' => $license->id,
            'employee_id' => $employee->id,
        ]);
    }

    public function test_assignment_cannot_exceed_license_seat_capacity(): void
    {
        $license = License::factory()->create(['total_seats' => 1]);
        Assignment::factory()->create([
            'license_id' => $license->id,
            'status' => 'active',
        ]);
        $employee = Employee::factory()->create();

        $response = $this->from(route('assignments.create'))->post(route('assignments.store'), [
            'license_id' => $license->id,
            'employee_id' => $employee->id,
            'assigned_date' => '2026-11-24',
            'device_info' => 'MacBook Pro 14',
            'notes' => '',
        ]);

        $response->assertRedirect(route('assignments.create'));
        $response->assertSessionHasErrors('license_id');
        $this->assertDatabaseCount('assignments', 1);
    }

    public function test_vendor_can_be_created_and_deleted(): void
    {
        $response = $this->post(route('vendors.store'), [
            'name' => 'Canonical',
            'website' => 'https://canonical.com',
            'contact_name' => 'Enterprise Sales',
            'contact_email' => 'sales@canonical.com',
            'contact_phone' => '+1 555 0100',
            'support_url' => 'https://ubuntu.com/support',
            'notes' => 'Ubuntu commercial support.',
        ]);

        $vendor = Vendor::where('name', 'Canonical')->first();

        $response->assertRedirect(route('vendors.show', $vendor));
        $this->assertModelExists($vendor);

        $deleteResponse = $this->delete(route('vendors.destroy', $vendor));

        $deleteResponse->assertRedirect(route('vendors.index'));
        $this->assertModelMissing($vendor);
    }
}
