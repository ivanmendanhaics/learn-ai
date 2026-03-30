<?php

namespace Tests\Feature\Patients;

use App\Livewire\Patients\CreatePatientForm;
use App\Livewire\Patients\EditPatientForm;
use App\Livewire\Patients\PatientsList;
use App\Models\PatientModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PatientManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_access_patients_view_screen(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('patients.index'));

        $response->assertOk();
        $response->assertSeeLivewire(PatientsList::class);
        $response->assertDontSeeLivewire(CreatePatientForm::class);
    }

    public function test_authenticated_user_can_access_patients_management_screen(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('patients.manage'));

        $response->assertOk();
        $response->assertSeeLivewire(CreatePatientForm::class);
        $response->assertDontSeeLivewire(PatientsList::class);
    }

    public function test_authenticated_user_can_access_patient_edit_screen(): void
    {
        $this->actingAs(User::factory()->create());

        $patient = PatientModel::query()->create([
            'name' => 'Paciente Editavel',
            'cpf' => '11111111111',
            'sus_card' => '1234567890',
        ]);

        $response = $this->get(route('patients.edit', ['patient' => $patient->id]));

        $response->assertOk();
        $response->assertSeeLivewire(EditPatientForm::class);
    }

    public function test_user_can_create_patient_with_masked_cpf_input(): void
    {
        $this->actingAs(User::factory()->create());

        Livewire::test(CreatePatientForm::class)
            ->set('name', 'Maria de Souza')
            ->set('cpf', '123.456.789-00')
            ->set('susCard', '123456789012345')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('patients', [
            'name' => 'Maria de Souza',
            'cpf' => '12345678900',
            'sus_card' => '123456789012345',
        ]);
    }

    public function test_user_can_open_edit_screen_and_delete_patient_from_list_component(): void
    {
        $this->actingAs(User::factory()->create());

        $patient = PatientModel::query()->create([
            'name' => 'Paciente Antigo',
            'cpf' => '11122233344',
            'sus_card' => '998877665544',
        ]);

        Livewire::test(PatientsList::class)
            ->call('editPatient', $patient->id)
            ->assertRedirect(route('patients.edit', ['patient' => $patient->id]))
            ->call('confirmDelete', $patient->id)
            ->call('deletePatient');

        $this->assertDatabaseMissing('patients', [
            'id' => $patient->id,
        ]);
    }

    public function test_user_can_update_patient_from_edit_form(): void
    {
        $this->actingAs(User::factory()->create());

        $patient = PatientModel::query()->create([
            'name' => 'Paciente Visualizacao',
            'cpf' => '22233344455',
            'sus_card' => '1234567890',
        ]);

        Livewire::test(EditPatientForm::class, ['patientId' => $patient->id])
            ->set('name', 'Paciente Atualizado')
            ->set('cpf', '999.888.777-66')
            ->set('susCard', null)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'name' => 'Paciente Atualizado',
            'cpf' => '99988877766',
            'sus_card' => null,
        ]);
    }

    public function test_list_component_is_paginated(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (range(1, 11) as $index) {
            PatientModel::query()->create([
                'name' => 'Paciente '.$index,
                'cpf' => str_pad((string) $index, 11, '0', STR_PAD_LEFT),
                'sus_card' => null,
            ]);
        }

        Livewire::test(PatientsList::class)
            ->assertSee('?page=2', false);

        $response = $this->get(route('patients.index'));

        $response->assertOk();
        $response->assertSee('Novo Paciente');
        $response->assertSee('?page=2', false);
    }

    public function test_manage_screen_has_back_button_label_only_voltar(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('patients.manage'));

        $response->assertOk();
        $response->assertSee('Voltar');
        $response->assertDontSee('Voltar para Visualizacao');
    }

    public function test_manage_screen_does_not_render_patients_list_component(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('patients.manage'));

        $response->assertOk();
        $response->assertDontSeeLivewire(PatientsList::class);
    }

    public function test_create_form_uses_two_column_layout_classes(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('patients.manage'));

        $response->assertOk();
        $response->assertSee('grid grid-cols-1 gap-2 md:grid-cols-2', false);
        $response->assertSee('md:col-span-2', false);
    }

    public function test_index_container_has_max_width_7xl(): void
    {
        $this->actingAs(User::factory()->create());

        $response = $this->get(route('patients.index'));

        $response->assertOk();
        $response->assertSee('mx-auto max-w-7xl', false);
    }

    public function test_delete_action_requires_confirmation_before_deleting(): void
    {
        $this->actingAs(User::factory()->create());

        $patient = PatientModel::query()->create([
            'name' => 'Paciente Confirmacao',
            'cpf' => '55566677788',
            'sus_card' => null,
        ]);

        Livewire::test(PatientsList::class)
            ->call('deletePatient');

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
        ]);

        Livewire::test(PatientsList::class)
            ->call('confirmDelete', $patient->id)
            ->call('deletePatient');

        $this->assertDatabaseMissing('patients', [
            'id' => $patient->id,
        ]);
    }
}
