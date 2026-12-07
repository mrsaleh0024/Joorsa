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
            ],
            'copy' => [
                'done' => __('ui.copy.done'),
                'failed' => __('ui.copy.failed'),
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
