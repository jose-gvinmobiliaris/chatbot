<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLeadCaptureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Contacto
            'contact' => ['required', 'array'],
            'contact.name' => ['required', 'string', 'max:255'],
            'contact.phone' => [
                'nullable',
                'string',
                'max:30',
                'required_without:contact.email',
            ],
            'contact.email' => [
                'nullable',
                'email',
                'max:255',
                'required_without:contact.phone',
            ],
            'contact.document_type' => ['nullable', 'string', 'max:30'],
            'contact.document_number' => ['nullable', 'string', 'max:30'],

            // Formulario
            'submission' => ['required', 'array'],
            'submission.source' => ['required', 'string', 'max:100'],
            'submission.form_id' => ['nullable', 'string', 'max:100'],
            'submission.intent' => ['required', 'string', 'max:100'],
            'submission.project_code' => ['nullable', 'string', 'max:100'],
            'submission.property_type' => ['nullable', 'string', 'max:100'],

            // Datos dinámicos
            'submission.answers' => ['nullable', 'array'],
            'submission.answers.district' => ['nullable', 'string', 'max:100'],
            'submission.answers.location' => ['nullable', 'string', 'max:150'],
            'submission.answers.preferred_call_time' => ['nullable', 'string', 'max:100'],
            'submission.answers.message' => ['nullable', 'string', 'max:5000'],

            // Roles
            'submission.roles' => ['nullable', 'array'],
            'submission.roles.*' => [
                'required',
                'string',
                'distinct',
                'max:50',
                Rule::exists('lead_roles', 'code')
                    ->where(fn ($query) => $query->where('is_active', true)),
            ],

            // Procedencia
            'submission.landing_page' => ['nullable', 'string', 'max:2000'],
            'submission.utm' => ['nullable', 'array'],

            // Consentimientos
            'consent' => ['required', 'array'],
            'consent.privacy_policy' => ['required', 'accepted'],
            'consent.terms_and_conditions' => ['required', 'accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'contact.phone.required_without' =>
                'Debes proporcionar un teléfono o correo electrónico.',

            'contact.email.required_without' =>
                'Debes proporcionar un correo electrónico o teléfono.',

            'consent.privacy_policy.accepted' =>
                'Debes aceptar la política de privacidad.',

            'consent.terms_and_conditions.accepted' =>
                'Debes aceptar los términos y condiciones.',

            'submission.roles.*.distinct' =>
                'No puedes repetir un rol.',

            'submission.roles.*.exists' =>
                'Uno de los roles seleccionados no existe o está inactivo.',
        ];
    }
}
