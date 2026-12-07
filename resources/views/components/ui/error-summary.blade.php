{{--
    Populated by ui-form.js when a submit fails with 3 or more field
    errors: a count line plus a link to every invalid field
    (docs/01-DESIGN-SYSTEM section 7, step 6). Kept in the DOM and
    hidden so aria-live announcements work on first failure.
--}}
<div data-error-summary hidden aria-live="polite" class="rounded-card border border-danger-line bg-danger-soft p-4">
    <p data-summary-title class="text-body font-bold text-danger"></p>
    <ul data-summary-list class="mt-2 list-inside list-disc space-y-1 text-small"></ul>
</div>
