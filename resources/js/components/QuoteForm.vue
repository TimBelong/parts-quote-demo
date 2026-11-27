<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api } from '../api';
import { useCalculation } from '../useCalculation';
import QuoteSummary from './QuoteSummary.vue';

const parts = ref([]);
const loadError = ref('');
let nextKey = 0;
const newRow = () => ({ key: nextKey++, part_id: '', quantity: 1 });
const form = reactive({ vessel_name: '', delivery_type: 'standard', items: [newRow()] });

const saving = ref(false);
const saveError = ref('');
const fieldErrors = ref({});

// null означает, что форма ещё не готова к расчёту.
const payload = computed(() => {
    const ready = form.items.every(
        (row) => row.part_id && Number.isInteger(row.quantity) && row.quantity >= 1 && row.quantity <= 999,
    );

    return ready
        ? {
              delivery_type: form.delivery_type,
              items: form.items.map(({ part_id, quantity }) => ({ part_id, quantity })),
          }
        : null;
});

const { result, error: calcError, loading } = useCalculation(payload);

const takenElsewhere = (partId, row) => form.items.some((other) => other !== row && other.part_id === partId);

async function save() {
    saving.value = true;
    saveError.value = '';
    fieldErrors.value = {};

    try {
        const quote = await api('/quotes', {
            method: 'POST',
            data: { ...payload.value, vessel_name: form.vessel_name },
        });
        window.location.assign(`/q/${quote.code}`);
    } catch (e) {
        saveError.value = e.message;
        fieldErrors.value = e.errors ?? {};
        saving.value = false;
    }
}

onMounted(async () => {
    try {
        parts.value = await api('/parts');
    } catch (e) {
        loadError.value = e.message;
    }
});
</script>

<template>
    <h1>Заявка на судовые запчасти</h1>
    <p v-if="loadError" class="error" role="alert">{{ loadError }}</p>

    <form @submit.prevent="save">
        <label>
            Название судна
            <input v-model.trim="form.vessel_name" required maxlength="120" />
            <span v-if="fieldErrors.vessel_name" class="error">{{ fieldErrors.vessel_name[0] }}</span>
        </label>

        <fieldset>
            <legend>Запчасти</legend>
            <div v-for="(row, index) in form.items" :key="row.key" class="row">
                <select v-model="row.part_id" required aria-label="Запчасть">
                    <option value="" disabled>Выберите запчасть</option>
                    <option v-for="part in parts" :key="part.id" :value="part.id" :disabled="takenElsewhere(part.id, row)">
                        {{ part.name }}
                    </option>
                </select>
                <input v-model.number="row.quantity" type="number" min="1" max="999" required aria-label="Количество" />
                <button
                    type="button"
                    class="secondary"
                    :disabled="form.items.length === 1"
                    aria-label="Удалить позицию"
                    @click="form.items.splice(index, 1)"
                >
                    ✕
                </button>
            </div>
            <button
                type="button"
                class="secondary"
                :disabled="form.items.length >= Math.min(parts.length, 20)"
                @click="form.items.push(newRow())"
            >
                Добавить позицию
            </button>
        </fieldset>

        <label>
            Доставка
            <select v-model="form.delivery_type">
                <option value="standard">Обычная</option>
                <option value="express">Срочная</option>
            </select>
        </label>

        <section aria-live="polite">
            <p v-if="loading">Считаем…</p>
            <p v-else-if="calcError" class="error">{{ calcError }}</p>
            <QuoteSummary v-else-if="result" :quote="result" />
            <p v-else class="muted">Выберите запчасть, чтобы увидеть стоимость.</p>
        </section>

        <p v-if="saveError" class="error" role="alert">{{ saveError }}</p>
        <button type="submit" :disabled="!result || saving">Создать черновик и ссылку</button>
    </form>
</template>
