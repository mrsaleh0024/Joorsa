@php
    /*
     | Client dictionary (S02): the only texts JavaScript is allowed to
     | read. Mirrors lang/fa keys — JS never carries its own strings
     | (docs/02-COPY-GUIDE). JSON_HEX_TAG keeps </script> breakouts
     | impossible; the script tag is data, never executed (CSP-safe).
     */
    $dictionary = [
        'validation' => [
            'client' => __('validation.client'),
        ],
        'errors' => __('errors'),
        'ui' => [
            'form' => [
                'continue' => __('ui.form.continue'),
                'retry' => __('ui.form.retry'),
                'error_summary' => __('ui.form.error_summary'),
                'submitting' => __('ui.form.submitting'),
            ],
            'action' => [
                'confirm' => __('ui.action.confirm'),
                'cancel' => __('ui.action.cancel'),
                'stay' => __('ui.action.stay'),
                'leave' => __('ui.action.leave'),
                'close' => __('ui.dialog.close'),
            ],
            'confirm' => [
                'unsaved_title' => __('ui.confirm.unsaved_title'),
                'unsaved_body' => __('ui.confirm.unsaved_body'),
                'delete_invoice_title' => __('ui.confirm.delete_invoice_title'),
                'delete_invoice_body' => __('ui.confirm.delete_invoice_body'),
                'send_title' => __('ui.confirm.send_title'),
                'send_body' => __('ui.confirm.send_body'),
            ],
            'copy' => [
                'done' => __('ui.copy.done'),
                'failed' => __('ui.copy.failed'),
            ],
            'toast' => [
                'saved' => __('ui.toast.saved'),
                'link_copied' => __('ui.toast.link_copied'),
                'offer_expiring' => __('ui.toast.offer_expiring'),
                'not_saved' => __('ui.toast.not_saved'),
                'customer_deleted' => __('ui.toast.customer_deleted'),
                'customer_restored' => __('ui.toast.customer_restored'),
                'undo' => __('ui.toast.undo'),
            ],
            'select' => [
                'placeholder' => __('ui.select.placeholder'),
                'search' => __('ui.select.search'),
                'empty' => __('ui.select.empty'),
                'loading' => __('ui.select.loading'),
                'error' => __('ui.select.error'),
                'retry' => __('ui.select.retry'),
                'dependent_hint' => __('ui.select.dependent_hint'),
                'clear' => __('ui.select.clear'),
                'too_many' => __('ui.select.too_many'),
            ],
            'layout' => [
                'offline' => __('ui.layout.offline'),
                'online_again' => __('ui.layout.online_again'),
            ],
            'uploader' => [
                'choose' => __('ui.uploader.choose'),
                'replace' => __('ui.uploader.replace'),
                'remove' => __('ui.uploader.remove'),
                'processing' => __('ui.uploader.processing'),
                'uploading' => __('ui.uploader.uploading'),
                'decode_failed' => __('ui.uploader.decode_failed'),
                'final_size' => __('ui.uploader.final_size'),
            ],
            'calendar' => [
                'placeholder' => __('ui.calendar.placeholder'),
                'months' => __('ui.calendar.months'),
                'weekdays' => __('ui.calendar.weekdays'),
                'weekdays_short' => __('ui.calendar.weekdays_short'),
                'today' => __('ui.calendar.today'),
                'tomorrow' => __('ui.calendar.tomorrow'),
                'plus7' => __('ui.calendar.plus7'),
                'prev_month' => __('ui.calendar.prev_month'),
                'next_month' => __('ui.calendar.next_month'),
                'choose_month' => __('ui.calendar.choose_month'),
                'choose_year' => __('ui.calendar.choose_year'),
                'clear' => __('ui.calendar.clear'),
            ],
        ],
    ];
@endphp
{{--
    N20 exception (justified): the JSON must be emitted raw because the
    HTML parser does not decode entities inside <script> (raw text
    element). JSON_HEX_TAG escapes < and > as \u003C/\u003E so a
    </script> breakout is impossible; the tag itself is data (type
    application/json) and never executed under CSP.
--}}
<script type="application/json" id="i18n">{!! json_encode($dictionary, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
