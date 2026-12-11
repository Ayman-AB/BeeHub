<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Evenement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvenementTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_view_events_overlapping_the_requested_period(): void
    {
        $employee = $this->createUser(Role::EMPLOYE);
        Evenement::create([
            'titre' => 'Événement sur plusieurs jours',
            'type' => 'EVENEMENT',
            'date_debut' => '2026-03-30',
            'date_fin' => '2026-04-02',
        ]);
        Evenement::create([
            'titre' => 'Événement terminé',
            'type' => 'EVENEMENT',
            'date_debut' => '2026-03-28',
            'date_fin' => '2026-03-31',
        ]);

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/evenements?from=2026-04-01&to=2026-04-30')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.titre', 'Événement sur plusieurs jours');
    }

    public function test_admin_can_create_an_event_but_invalid_date_ranges_are_rejected(): void
    {
        $admin = $this->createUser(Role::ADMIN);
        $this->actingAs($admin, 'sanctum');

        $this->postJson('/api/evenements', [
            'titre' => 'Jour de fête',
            'type' => 'JOUR_FERIE',
            'date_debut' => '2026-05-01',
            'date_fin' => '2026-05-01',
        ])
            ->assertCreated()
            ->assertJsonPath('type', 'JOUR_FERIE');

        $this->postJson('/api/evenements', [
            'titre' => 'Dates inversées',
            'type' => 'EVENEMENT',
            'date_debut' => '2026-05-10',
            'date_fin' => '2026-05-09',
        ])->assertUnprocessable()->assertJsonValidationErrors(['date_fin']);
    }

    public function test_employees_cannot_manage_events_and_suppliers_cannot_view_them(): void
    {
        $event = Evenement::create([
            'titre' => 'Réunion',
            'type' => 'EVENEMENT',
            'date_debut' => '2026-06-10',
            'date_fin' => '2026-06-10',
        ]);

        $this->actingAs($this->createUser(Role::EMPLOYE), 'sanctum')
            ->deleteJson("/api/evenements/{$event->id}")
            ->assertForbidden();

        $this->actingAs($this->createUser(Role::FOURNISSEUR), 'sanctum')
            ->getJson('/api/evenements')
            ->assertForbidden();
    }

    private function createUser(Role $role): User
    {
        return User::create([
            'nom' => 'Test',
            'prenom' => $role->value,
            'email' => strtolower($role->value).'@example.test',
            'password' => 'password123',
            'role' => $role,
            'actif' => true,
        ]);
    }
}
