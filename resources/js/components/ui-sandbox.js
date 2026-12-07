// Dev-only sandbox for the local /_ui style guide (never used in any
// product page): runs lib/http.js against the simulated error endpoints
// and prints the resulting HttpError so the contract in MASTER
// section 9 can be verified by hand.
//
// CSP build: markup only reads properties / uses ternaries — the result
// object is always fully shaped so no optional chaining is needed.
import { http } from '../lib/http.js';

const EMPTY_RESULT = { kind: null, status: null, message: null, code: null, retryAfter: null };

export default (Alpine) => Alpine.data('uiSandbox', () => ({
    busy: false,
    filled: false,
    result: { ...EMPTY_RESULT },

    async simulate(event) {
        const button = event.target.closest('[data-sim]');
        const scenario = button?.dataset.sim;

        if (scenario === undefined || scenario === null || this.busy) {
            return;
        }

        this.busy = true;
        this.filled = false;
        this.result = { ...EMPTY_RESULT };

        try {
            if (scenario === 'offline') {
                // Fake a dead connection for the duration of one request:
                // shadow navigator.onLine with an own property, then
                // remove it to restore the real value.
                Object.defineProperty(navigator, 'onLine', { get: () => false, configurable: true });

                try {
                    await http.post('/_ui/simulate/422', { json: { demo: true } });
                } catch (error) {
                    this.capture(error);
                } finally {
                    delete navigator.onLine;
                }
            } else {
                const body = await http.post(`/_ui/simulate/${scenario}`, { json: { demo: true } });

                this.result = {
                    kind: 'ok',
                    status: 200,
                    message: JSON.stringify(body),
                    code: null,
                    retryAfter: null,
                };
                this.filled = true;
            }
        } catch (error) {
            this.capture(error);
        } finally {
            this.busy = false;
        }
    },

    capture(error) {
        this.result = {
            kind: error.kind ?? 'unknown',
            status: error.status ?? 0,
            message: error.message ?? '',
            code: error.code ?? null,
            retryAfter: error.retryAfter ?? null,
        };
        this.filled = true;
    },
}));
