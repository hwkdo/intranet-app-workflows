<?php

declare(strict_types=1);

namespace Hwkdo\IntranetAppWorkflows\Support;

use App\Models\Standort;
use Hwkdo\IntranetAppWorkflows\Models\WorkflowFlow;
use Illuminate\Support\Collection;

/**
 * Angaben des Vorgesetzten für die folgenden IT-Schritte.
 *
 * @phpstan-type BriefLine array{label: string, value: string}
 */
final class SupervisorBrief
{
    /**
     * @return list<BriefLine>
     */
    public function lines(WorkflowFlow $flow): array
    {
        $flow->loadMissing('type');
        $typeKey = (string) ($flow->type?->key ?? '');
        if (! in_array($typeKey, ['ma_neu', 'ma_umsetzung'], true)) {
            return [];
        }

        /** @var array<string, mixed> $payload */
        $payload = $flow->payload ?? [];
        $users = $this->usersById($payload);
        $lines = [];

        $this->add($lines, 'Raum', $this->text($payload['raum'] ?? null));
        $this->add($lines, 'Standort', $this->standortLabel($payload['standort'] ?? null));
        $this->add($lines, 'Telefon', $this->text($payload['telefon'] ?? null));
        $this->add($lines, 'Fax', $this->text($payload['fax'] ?? null));

        $hardware = (string) ($payload['hardware'] ?? '');
        $this->add($lines, 'Hardware', $this->hardwareChoice($hardware));
        if ($hardware === '1') {
            $this->add($lines, 'Neue Hardware', $this->text($payload['hardware_neu_benoetigt'] ?? null));
        }
        if ($hardware === '2') {
            $this->add($lines, 'Hardware übernehmen von', $this->person($payload['hardware_uebernehmen_von'] ?? null, $users));
        }

        if ($typeKey === 'ma_umsetzung') {
            $this->addYesNo($lines, 'Unterstützung IT', $payload['unterstuetzung_it_benoetigt'] ?? null);
            if ($this->isYes($payload['unterstuetzung_it_benoetigt'] ?? null)) {
                $this->add($lines, 'Nachricht an IT', $this->text($payload['unterstuetzung_it_text'] ?? null));
            }

            $this->addYesNo($lines, 'Unterstützung Hausmeister', $payload['unterstuetzung_hausmeister_benoetigt'] ?? null);
            if ($this->isYes($payload['unterstuetzung_hausmeister_benoetigt'] ?? null)) {
                $this->add($lines, 'Nachricht an Hausmeister', $this->text($payload['unterstuetzung_hausmeister_text'] ?? null));
            }
        }

        $this->addYesNo($lines, 'BuE-Rechte', $payload['bue_rechte_benoetigt'] ?? null);
        if ($this->isYes($payload['bue_rechte_benoetigt'] ?? null)) {
            $this->add($lines, 'BuE analog zu', $this->person($payload['bue_rechte_analog_zu'] ?? null, $users));
        }

        $this->add($lines, 'Laufwerke analog zu', $this->person($payload['laufwerke_analog_zu'] ?? null, $users));
        $this->addYesNo($lines, 'Farbdruck', $payload['farbdruck_benoetigt'] ?? null);
        $this->addYesNo($lines, 'CMS-Account', $payload['cms_benoetigt'] ?? null);

        if ($typeKey === 'ma_umsetzung') {
            $this->addYesNo($lines, 'Anrufübernahmegruppe', $payload['anrufuebernahme_benoetigt'] ?? null);
            if ($this->isYes($payload['anrufuebernahme_benoetigt'] ?? null)) {
                $this->add($lines, 'Anrufübernahme analog zu', $this->person($payload['anrufuebernahme_analog_zu'] ?? null, $users));
            }
        }

        $this->add($lines, 'Bemerkungen', $this->text($payload['bemerkungen'] ?? null));

        return $lines;
    }

    /**
     * Kontext direkt am zugehörigen Check, z. B. der Hardware-Freitext.
     *
     * @return BriefLine|null
     */
    public function noteForCheck(WorkflowFlow $flow, string $checkKey): ?array
    {
        if (! in_array($checkKey, ['hardware_benoetigt_check', 'bue_check'], true)) {
            return null;
        }

        /** @var array<string, mixed> $payload */
        $payload = $flow->payload ?? [];
        $users = $this->usersById($payload);

        return match ($checkKey) {
            'hardware_benoetigt_check' => $this->hardwareNote($payload, $users),
            'bue_check' => $this->bueNote($payload, $users),
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int|string, mixed>  $users
     * @return BriefLine|null
     */
    private function hardwareNote(array $payload, Collection $users): ?array
    {
        $hardware = (string) ($payload['hardware'] ?? '');

        if ($hardware === '1') {
            $details = $this->text($payload['hardware_neu_benoetigt'] ?? null);

            return [
                'label' => 'Neue Hardware benötigt',
                'value' => $details ?? 'Keine Details angegeben.',
            ];
        }

        if ($hardware === '2') {
            $person = $this->person($payload['hardware_uebernehmen_von'] ?? null, $users);

            return [
                'label' => 'Hardware übernehmen',
                'value' => $person !== null ? 'Von '.$person : 'Person nicht angegeben.',
            ];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  Collection<int|string, mixed>  $users
     * @return BriefLine|null
     */
    private function bueNote(array $payload, Collection $users): ?array
    {
        if (! $this->isYes($payload['bue_rechte_benoetigt'] ?? null)) {
            return null;
        }

        $person = $this->person($payload['bue_rechte_analog_zu'] ?? null, $users);

        return [
            'label' => 'BuE analog zu',
            'value' => $person ?? 'Person nicht angegeben.',
        ];
    }

    /**
     * @param  list<BriefLine>  $lines
     */
    private function add(array &$lines, string $label, ?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }

        $lines[] = [
            'label' => $label,
            'value' => $value,
        ];
    }

    /**
     * @param  list<BriefLine>  $lines
     */
    private function addYesNo(array &$lines, string $label, mixed $value): void
    {
        if ($this->isYes($value)) {
            $this->add($lines, $label, 'Ja');

            return;
        }

        if ($this->isNo($value)) {
            $this->add($lines, $label, 'Nein');
        }
    }

    private function hardwareChoice(string $hardware): ?string
    {
        return match ($hardware) {
            '1' => 'Neue Hardware benötigt',
            '2' => 'Hardware übernehmen',
            '3' => 'Bereits vorhanden',
            default => null,
        };
    }

    private function standortLabel(mixed $standortId): ?string
    {
        if ($standortId === null || $standortId === '') {
            return null;
        }

        if (class_exists(Standort::class)) {
            $standort = Standort::query()->find($standortId);
            $name = trim((string) ($standort?->name ?? ''));
            if ($name !== '') {
                return $name;
            }
        }

        return (string) $standortId;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return Collection<int|string, mixed>
     */
    private function usersById(array $payload): Collection
    {
        $ids = [];
        foreach (['hardware_uebernehmen_von', 'bue_rechte_analog_zu', 'laufwerke_analog_zu', 'anrufuebernahme_analog_zu'] as $key) {
            $value = $payload[$key] ?? null;
            if (is_numeric($value)) {
                $ids[] = (int) $value;
            }
        }

        if ($ids === []) {
            return collect();
        }

        return WorkflowModels::userQuery()
            ->whereIn('id', array_values(array_unique($ids)))
            ->get()
            ->keyBy('id');
    }

    /**
     * @param  Collection<int|string, mixed>  $users
     */
    private function person(mixed $id, Collection $users): ?string
    {
        if (! is_numeric($id)) {
            return null;
        }

        $user = $users->get((int) $id) ?? $users->get((string) $id);
        if ($user === null) {
            return 'User #'.$id;
        }

        $name = trim((string) ($user->vorname ?? '').' '.(string) ($user->nachname ?? ''));

        return $name !== '' ? $name : 'User #'.$id;
    }

    private function text(mixed $value): ?string
    {
        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }

    private function isYes(mixed $value): bool
    {
        return in_array($value, [true, 1, '1'], true);
    }

    private function isNo(mixed $value): bool
    {
        return in_array($value, [false, 0, '0'], true);
    }
}
