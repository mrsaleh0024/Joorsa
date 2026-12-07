{{--
    Self-hosted Vazirmatn FD family: preload links for weights 400 and 700
    plus the generated @font-face rules with hashed URLs. Renders nothing
    when neither the dev server nor a build is present (e.g. fresh clone
    before `npm run build`).
--}}
{{ \Illuminate\Support\Facades\Vite::fonts() }}
