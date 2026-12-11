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
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.date_fin.0', 'La date de fin doit être égale ou postérieure à la date de début.');
    }

    public function test_employee_sees_an_event_created_with_its_description(): void
    {
        $admin = $this->createUser(Role::ADMIN);
        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/evenements', [
                'titre' => 'Réunion d’équipe',
                'description' => 'Présentation des priorités du trimestre.',
                'type' => 'EVENEMENT',
                'date_debut' => '2026-07-14',
                'date_fin' => '2026-07-14',
            ])
            ->assertCreated();

        $employee = $this->createUser(Role::EMPLOYE);
        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/evenements?from=2026-07-01&to=2026-07-31')
            ->assertOk()
            ->assertJsonPath('data.0.id', $created->json('id'))
            ->assertJsonPath('data.0.description', 'Présentation des priorités du trimestre.');
    }

    public function test_employee_sees_an_event_update_on_the_next_calendar_request(): void
    {
        $event = Evenement::create([
            'titre' => 'Ancien titre',
            'description' => 'Ancienne description',
            'type' => 'EVENEMENT',
            'date_debut' => '2026-08-05',
            'date_fin' => '2026-08-05',
        ]);

        $this->actingAs($this->createUser(Role::ADMIN), 'sanctum')
            ->putJson("/api/evenements/{$event->id}", [
                'titre' => 'Titre modifié',
                'description' => 'Description mise à jour',
            ])
            ->assertOk();

        $this->actingAs($this->createUser(Role::EMPLOYE), 'sanctum')
            ->getJson('/api/evenements?from=2026-08-01&to=2026-08-31')
            ->assertOk()
            ->assertJsonPath('data.0.titre', 'Titre modifié')
            ->assertJsonPath('data.0.description', 'Description mise à jour');
    }

    public function test_empty_title_and_invalid_date_format_return_clear_french_errors(): void
    {
        $admin = $this->createUser(Role::ADMIN);
        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/evenements', [
                'titre' => '',
                'type' => 'EVENEMENT',
                'date_debut' => '2026-09-10',
                'date_fin' => '2026-09-10',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.titre.0', 'Le titre est obligatoire.');

        $this->postJson('/api/evenements', [
            'titre' => 'Date invalide',
            'type' => 'EVENEMENT',
            'date_debut' => '2026-02-30',
            'date_fin' => '2026-03-01',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.date_debut.0', 'La date de début doit respecter le format AAAA-MM-JJ.');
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
