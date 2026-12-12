<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Enums\StatutDemandeConge;
use App\Models\DemandeConge;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemandeCongeTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_submits_a_required_request_saved_as_pending(): void
    {
        $employee = $this->createEmployee('employee@example.test');

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/demandes-conge', [
                'date_debut' => '2026-12-20',
                'date_fin' => '2026-12-24',
                'motif' => 'Congé annuel',
            ])
            ->assertCreated()
            ->assertJsonPath('statut', StatutDemandeConge::EN_ATTENTE->value)
            ->assertJsonPath('motif', 'Congé annuel')
            ->assertJsonPath('employe.id', $employee->employe->id);
    }

    public function test_end_date_before_start_date_is_rejected_with_422(): void
    {
        $employee = $this->createEmployee('employee@example.test');

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/demandes-conge', [
                'date_debut' => '2026-12-24',
                'date_fin' => '2026-12-20',
                'motif' => 'Congé annuel',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_fin']);
    }

    public function test_required_fields_are_rejected_when_missing(): void
    {
        $employee = $this->createEmployee('employee@example.test');

        $this->actingAs($employee, 'sanctum')
            ->postJson('/api/demandes-conge', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date_debut', 'date_fin', 'motif']);
    }

    public function test_employee_only_sees_own_requests_and_admin_sees_all_requests(): void
    {
        $employeeA = $this->createEmployee('employee-a@example.test');
        $employeeB = $this->createEmployee('employee-b@example.test');
        $requestA = $employeeA->employe->demandesConge()->create([
            'date_debut' => '2026-12-20',
            'date_fin' => '2026-12-21',
            'motif' => 'Demande A',
            'statut' => StatutDemandeConge::EN_ATTENTE,
        ]);
        $employeeB->employe->demandesConge()->create([
            'date_debut' => '2026-12-22',
            'date_fin' => '2026-12-23',
            'motif' => 'Demande B',
            'statut' => StatutDemandeConge::EN_ATTENTE,
        ]);

        $this->actingAs($employeeA, 'sanctum')
            ->getJson('/api/demandes-conge')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $requestA->id);

        $this->actingAs($this->createUser(Role::ADMIN, 'admin@example.test'), 'sanctum')
            ->getJson('/api/demandes-conge')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    public function test_admin_can_accept_or_refuse_a_pending_request_and_employee_sees_decision(): void
    {
        $employee = $this->createEmployee('employee@example.test');
        $acceptRequest = $this->createRequest($employee, 'Demande à accepter');
        $refuseRequest = $this->createRequest($employee, 'Demande à refuser');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $this->actingAs($admin, 'sanctum')
            ->patchJson("/api/demandes-conge/{$acceptRequest->id}", ['statut' => 'ACCEPTEE'])
            ->assertOk()
            ->assertJsonPath('statut', 'ACCEPTEE');

        $this->patchJson("/api/demandes-conge/{$refuseRequest->id}", ['statut' => 'REFUSEE'])
            ->assertOk()
            ->assertJsonPath('statut', 'REFUSEE');

        $this->actingAs($employee, 'sanctum')
            ->getJson('/api/demandes-conge')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.statut', 'REFUSEE')
            ->assertJsonPath('data.1.statut', 'ACCEPTEE');
    }

    public function test_only_admin_can_decide_and_final_decisions_cannot_be_changed(): void
    {
        $employee = $this->createEmployee('employee@example.test');
        $request = $this->createRequest($employee, 'Demande');

        $this->actingAs($employee, 'sanctum')
            ->patchJson("/api/demandes-conge/{$request->id}", ['statut' => 'ACCEPTEE'])
            ->assertForbidden();

        $this->actingAs($this->createUser(Role::ADMIN, 'admin@example.test'), 'sanctum')
            ->patchJson("/api/demandes-conge/{$request->id}", ['statut' => 'ACCEPTEE'])
            ->assertOk();

        $this->patchJson("/api/demandes-conge/{$request->id}", ['statut' => 'REFUSEE'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Cette demande a déjà été traitée.');
    }

    public function test_decision_must_be_accepted_or_refused(): void
    {
        $employee = $this->createEmployee('employee@example.test');
        $request = $this->createRequest($employee, 'Demande');

        $this->actingAs($this->createUser(Role::ADMIN, 'admin@example.test'), 'sanctum')
            ->patchJson("/api/demandes-conge/{$request->id}", ['statut' => 'EN_ATTENTE'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['statut']);
    }

    private function createEmployee(string $email): User
    {
        $user = $this->createUser(Role::EMPLOYE, $email);
        $user->employe()->create([
            'matricule' => strtoupper(substr(md5($email), 0, 10)),
            'poste' => 'Employé',
            'telephone' => '0600000000',
            'date_embauche' => '2026-01-15',
        ]);

        return $user->fresh('employe');
    }

    private function createUser(Role $role, string $email): User
    {
        return User::create([
            'nom' => 'Test',
            'prenom' => $role->value,
            'email' => $email,
            'password' => 'password123',
            'role' => $role,
            'actif' => true,
        ]);
    }

    private function createRequest(User $employee, string $motif): DemandeConge
    {
        return $employee->employe->demandesConge()->create([
            'date_debut' => '2026-12-20',
            'date_fin' => '2026-12-21',
            'motif' => $motif,
            'statut' => StatutDemandeConge::EN_ATTENTE,
        ]);
    }
}
