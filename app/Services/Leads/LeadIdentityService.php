<?php

namespace App\Services\Leads;

use App\Models\Lead;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeadIdentityService
{
    /**
     * Buscar un contacto existente o crear uno nuevo.
     *
     * Reglas:
     * - Coincidencia inequívoca por teléfono o email: reutilizar.
     * - Sin coincidencias: crear.
     * - Coincidencias con contactos diferentes: rechazar.
     * - Teléfonos compartidos: nunca elegir arbitrariamente.
     */
    public function findOrCreate(array $contact): Lead
    {
        return DB::transaction(function () use ($contact) {

            $name = trim((string) ($contact['name'] ?? ''));
            $phone = $this->normalizePhone($contact['phone'] ?? null);
            $email = $this->normalizeEmail($contact['email'] ?? null);

            if ($phone === null && $email === null) {
                throw ValidationException::withMessages([
                    'contact' => 'Debe proporcionar un teléfono o correo electrónico.',
                ]);
            }

            $phoneMatches = $phone
                ? Lead::where('phone', $phone)->lockForUpdate()->get()
                : collect();

            $emailMatches = $email
                ? Lead::whereRaw('LOWER(email) = ?', [$email])
                    ->lockForUpdate()
                    ->get()
                : collect();

            $matches = $phoneMatches
                ->concat($emailMatches)
                ->unique('id')
                ->values();

            if ($matches->count() > 1) {
                throw ValidationException::withMessages([
                    'contact' => 'El teléfono y el correo corresponden a contactos diferentes. Se requiere revisión.',
                ]);
            }

            if ($matches->count() === 1) {
                $lead = $matches->first();

                $updates = [];

                if ($name !== '' && empty($lead->name)) {
                    $updates['name'] = $name;
                }

                if ($email !== null && empty($lead->email)) {
                    $updates['email'] = $email;
                }

                if ($phone !== null && empty($lead->phone)) {
                    $updates['phone'] = $phone;
                }

                if (!empty($updates)) {
                    $lead->update($updates);
                }

                return $lead->fresh();
            }

            return Lead::create([
                'name' => $name !== '' ? $name : null,
                'phone' => $phone,
                'email' => $email,
                'lead_type' => 'curious',
            ]);
        }, 3);
    }

    private function normalizePhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 9) {
            $digits = '51' . $digits;
        }

        if (strlen($digits) < 10 || strlen($digits) > 15) {
            throw ValidationException::withMessages([
                'contact.phone' => 'El teléfono no tiene un formato válido.',
            ]);
        }

        return '+' . $digits;
    }

    private function normalizeEmail(?string $email): ?string
    {
        if ($email === null || trim($email) === '') {
            return null;
        }

        return mb_strtolower(trim($email));
    }
}
