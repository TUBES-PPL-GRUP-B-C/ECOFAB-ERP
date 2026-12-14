<?php

namespace Tests\Unit;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchableTraitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->seed(UserSeeder::class);
    }

    public function test_scope_search_matches_direct_and_related_columns(): void
    {
        $byName = User::search('Budi Santoso', ['name', 'email'])->get();
        $this->assertCount(1, $byName);
        $this->assertSame('admin@ecofab.local', $byName->first()->email);

        $byRoleRelation = User::search('gudang', ['name', 'roles.name'])->get();
        $this->assertTrue($byRoleRelation->contains('email', 'gudang@ecofab.local'));
    }

    public function test_scope_search_preserves_literal_zero_and_ignores_blank_terms(): void
    {
        User::factory()->create([
            'name' => 'Operator Shift 0',
            'email' => 'shift0@ecofab.local',
        ]);

        $zeroMatches = User::search('0', ['name', 'email'])->get();
        $this->assertCount(1, $zeroMatches);
        $this->assertSame('shift0@ecofab.local', $zeroMatches->first()->email);

        $allCount = User::count();
        $this->assertCount($allCount, User::search('   ', ['name', 'email'])->get());
    }

    public function test_scope_filter_applies_exact_non_empty_constraints(): void
    {
        $filtered = User::filter([
            'email' => 'hr@ecofab.local',
            'name' => '',
        ])->get();

        $this->assertCount(1, $filtered);
        $this->assertSame('hr@ecofab.local', $filtered->first()->email);
    }
}
