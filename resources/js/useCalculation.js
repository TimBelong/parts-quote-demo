import { onScopeDispose, ref, watch } from 'vue';
import { api } from './api';

/**
 * Пересчитывает сумму при изменении формы: с задержкой и отменой устаревшего запроса,
 * чтобы медленный старый ответ не перезаписал новый.
 */
export function useCalculation(payload, delay = 300) {
    const result = ref(null);
    const error = ref('');
    const loading = ref(false);
    let timer;
    let controller;

    function cancel() {
        clearTimeout(timer);
        controller?.abort();
    }

    watch(
        () => JSON.stringify(payload.value),
        () => {
            cancel();
            result.value = null;
            error.value = '';
            loading.value = payload.value !== null;

            if (payload.value === null) return;

            timer = setTimeout(async () => {
                const current = (controller = new AbortController());
                try {
                    result.value = await api('/quotes/calculate', {
                        method: 'POST',
                        data: payload.value,
                        signal: current.signal,
                    });
                } catch (e) {
                    if (current.signal.aborted) return;
                    error.value = e.message;
                }
                if (!current.signal.aborted) loading.value = false;
            }, delay);
        },
        { immediate: true },
    );

    onScopeDispose(cancel);

    return { result, error, loading };
}
