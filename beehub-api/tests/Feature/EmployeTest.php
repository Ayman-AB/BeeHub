<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Employe;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_employee_who_can_log_in(): void
    {
        $this->actingAs($this->createUser(Role::ADMIN, 'admin@example.test'), 'sanctum')
            ->postJson('/api/employes', $this->employeePayload('employee@example.test'))
            ->assertCreated()
            ->assertJsonPath('email', 'employee@example.test');

        $this->postJson('/api/auth/login', [
            'email' => 'employee@example.test',
            'password' => 'employee-password',
        ])
            ->assertOk()
            ->assertJsonPath('role', Role::EMPLOYE->value);
    }

    public function test_duplicate_email_and_empty_required_fields_return_french_errors(): void
    {
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');
        $this->createUser(Role::EMPLOYE, 'taken@example.test');
        $this->actingAs($admin, 'sanctum');

        $this->postJson('/api/employes', $this->employeePayload('taken@example.test'))
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'Cette adresse e-mail est déjà utilisée.');

        $missingFields = $this->employeePayload('new@example.test');
        $missingFields['nom'] = '';
        $missingFields['telephone'] = null;
        $missingFields['date_embauche'] = null;

        $this->postJson('/api/employes', $missingFields)
            ->assertUnprocessable()
            ->assertJsonPath('errors.nom.0', 'Le nom est obligatoire.')
            ->assertJsonPath('errors.telephone.0', 'Le téléphone est obligatoire.')
            ->assertJsonPath('errors.date_embauche.0', 'La date d’embauche est obligatoire.');
    }

    public function test_employee_updates_appear_in_the_list(): void
    {
        $employee = $this->createEmployee('employee@example.test');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');
        $this->actingAs($admin, 'sanctum')
            ->putJson("/api/employes/{$employee->id}", ['poste' => 'Responsable'])
            ->assertOk();

        $this->getJson('/api/employes')
            ->assertOk()
            ->assertJsonPath('data.0.poste', 'Responsable');
    }

    public function test_deleted_employee_can_no_longer_log_in(): void
    {
        $employee = $this->createEmployee('employee@example.test');
        $admin = $this->createUser(Role::ADMIN, 'admin@example.test');

        $this->actingAs($admin, 'sanctum')
            ->deleteJson("/api/employes/{$employee->id}")
            ->assertNoContent();

        $this->postJson('/api/auth/login', [
            'email' => 'employee@example.test',
            'password' => 'employee-password',
        ])
            ->assertUnauthorized()
            ->assertExactJson(['message' => 'Identifiants invalides']);
    }

    private function createUser(Role $role, string $email): User
    {
        return User::create([
            'nom' => 'Test',
            'prenom' => $role->value,
            'email' => $email,
            'password' => $role === Role::EMPLOYE ? 'employee-password' : 'admin-password',
            'role' => $role,
            'actif' => true,
        ]);
    }

    private function createEmployee(string $email): Employe
    {
        return $this->createUser(Role::EMPLOYE, $email)->employe()->create([
            'matricule' => 'EMP-001',
            'poste' => 'Assistant',
            'telephone' => '0600000000',
            'date_embauche' => '2026-01-15',
        ]);
    }

    private function employeePayload(string $email): array
    {
        return [
            'nom' => 'Dupont',
            'prenom' => 'Alice',
            'email' => $email,
            'password' => 'employee-password',
            'matricule' => 'EMP-001',
            'poste' => 'Assistant',
            'telephone' => '0600000000',
            'date_embauche' => '2026-01-15',
        ];
    }
}
