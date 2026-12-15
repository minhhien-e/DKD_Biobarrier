<?php

final class LeadSubmissionService
{
    public function __construct(private LeadSubmissionRepositoryInterface $leads)
    {
    }

    public function submitNewsletter(array $input): void
    {
        $rawType = $this->optionalText($input['type'] ?? null);
        $type = $rawType !== null ? mb_substr($rawType, 0, 100, 'UTF-8') : 'newsletter';

        $this->leads->create($this->contactFields($input) + [
            'type' => $type,
            'email' => $this->optionalText($input['email'] ?? null) ?? '',
            'description' => $this->optionalText($input['description'] ?? null) ?? '',
        ]);
    }

    public function submitConsultation(array $input): void
    {
        $contact = $this->contactFields($input);
        $productId = filter_var($input['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $this->leads->create($contact + [
            'type' => 'product_consultation',
            'product_id' => $productId === false ? null : $productId,
        ]);
    }

    private function contactFields(array $input): array
    {
        InputValidator::required($input, [
            'fullname' => Translator::translate('contact.name.label'),
            'phone' => Translator::translate('contact.phone.label'),
        ]);

        return [
            'fullname' => trim((string) $input['fullname']),
            'phone' => trim((string) $input['phone']),
        ];
    }

    private function optionalText(mixed $value): ?string
    {
        return is_scalar($value) ? trim((string) $value) ?: null : null;
    }
}
